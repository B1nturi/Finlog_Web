import ExcelJS from "exceljs";
import { prisma } from "../../lib/prisma.ts";
import { AppError, badRequest } from "../../lib/errors.ts";
import { audit } from "../../lib/audit.ts";
import type { Actor } from "../../lib/context.ts";
import { formatDate, parseDate } from "../../lib/dates.ts";
import { toNum } from "../../lib/money.ts";
import { AuditAction, TxnKind } from "../../generated/prisma/enums.ts";
import { logger } from "../../lib/logger.ts";
import { entitlements } from "../billing/entitlements.service.ts";
import { budgetsService } from "../budgets/budgets.service.ts";
import { categoryPaths } from "../categories/categories.service.ts";
import { loadRefs, normalizeTxn, type NormalizedTxn } from "../transactions/transactions.rules.ts";
import { transactionsRepository } from "../transactions/transactions.repository.ts";
import { transactionsService } from "../transactions/transactions.service.ts";
import type { TxnFilter } from "../transactions/transactions.schemas.ts";

export const COLUMNS = [
  { header: "date", key: "date", width: 12 },
  { header: "type", key: "type", width: 10 },
  { header: "account", key: "account", width: 20 },
  { header: "to_account", key: "to_account", width: 20 },
  { header: "category", key: "category", width: 28 },
  { header: "contact", key: "contact", width: 20 },
  { header: "amount", key: "amount", width: 14 },
  { header: "notes", key: "notes", width: 40 },
  { header: "tags", key: "tags", width: 24 },
  { header: "due_date", key: "due_date", width: 12 },
] as const;
type Col = (typeof COLUMNS)[number]["key"];

const MAX_ROWS = 5000;
const norm = (v: unknown) => String(v ?? "").trim().toLowerCase();

/** Accepts new enum names and legacy/common aliases ("Income", "Debt", "Loan", "Repayment" …). */
const KIND_ALIASES: Record<string, TxnKind> = {
  ...Object.fromEntries(Object.values(TxnKind).map((k) => [k.toLowerCase(), k])),
  debt: TxnKind.BORROW,
  borrowed: TxnKind.BORROW,
  loan: TxnKind.LEND,
  lent: TxnKind.LEND,
  repayment: TxnKind.REPAY,
  repaid: TxnKind.REPAY,
  collection: TxnKind.COLLECT,
  collected: TxnKind.COLLECT,
};

const stripHint = (v: string) => v.replace(/\s*\((income|expense)\)\s*$/i, "").trim();

function cellValue(v: ExcelJS.CellValue): string {
  if (v == null) return "";
  if (v instanceof Date) return formatDate(new Date(Date.UTC(v.getUTCFullYear(), v.getUTCMonth(), v.getUTCDate())));
  if (typeof v === "object") {
    if ("result" in v && v.result != null) return cellValue(v.result as ExcelJS.CellValue);
    if ("text" in v) return String(v.text);
    if ("richText" in v) return v.richText.map((r) => r.text).join("");
  }
  return String(v).trim();
}

function toIsoDate(raw: string): string | null {
  if (!raw) return null;
  if (/^\d{4}-\d{2}-\d{2}$/.test(raw)) return raw;
  const m = raw.match(/^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$/); // dd/mm/yyyy
  if (m) return `${m[3]}-${m[2].padStart(2, "0")}-${m[1].padStart(2, "0")}`;
  if (/^\d+(\.\d+)?$/.test(raw)) {
    // Excel serial date
    const d = new Date(Date.UTC(1899, 11, 30) + Math.round(Number(raw)) * 86_400_000);
    return formatDate(d);
  }
  return null;
}

export interface RowError {
  row: number;
  field?: string;
  message: string;
}

async function parseWorkbook(buffer: Buffer): Promise<Array<{ row: number; values: Record<Col, string> }>> {
  const wb = new ExcelJS.Workbook();
  try {
    await wb.xlsx.load(buffer as unknown as ArrayBuffer);
  } catch {
    throw badRequest("Could not read the file — make sure it is a valid .xlsx workbook");
  }
  const sheet = wb.worksheets[0];
  if (!sheet) throw badRequest("The workbook has no sheets");
  const header = (sheet.getRow(1).values as ExcelJS.CellValue[]).map((v) => norm(cellValue(v)).replace(/\s+/g, "_"));
  const index: Partial<Record<Col, number>> = {};
  for (const c of COLUMNS) {
    const i = header.indexOf(c.key);
    if (i > 0) index[c.key] = i;
  }
  // Legacy Laravel export headers
  if (!index.date) index.date = header.indexOf("transaction_date") > 0 ? header.indexOf("transaction_date") : undefined;
  if (!index.type) index.type = header.indexOf("transaction_type") > 0 ? header.indexOf("transaction_type") : undefined;
  for (const required of ["date", "type", "account", "amount"] as const) {
    if (!index[required]) throw badRequest(`Missing required column "${required}". Download the template to see the expected format.`);
  }
  const rows: Array<{ row: number; values: Record<Col, string> }> = [];
  sheet.eachRow({ includeEmpty: false }, (r, rowNumber) => {
    if (rowNumber === 1) return;
    const values = Object.fromEntries(COLUMNS.map((c) => [c.key, index[c.key] ? cellValue(r.getCell(index[c.key]!).value) : ""])) as Record<Col, string>;
    if (Object.values(values).every((v) => v === "")) return;
    rows.push({ row: rowNumber, values });
  });
  if (rows.length === 0) throw badRequest("The workbook has no data rows");
  if (rows.length > MAX_ROWS) throw badRequest(`Import at most ${MAX_ROWS} rows at a time`);
  return rows;
}

async function validateRows(userId: number, buffer: Buffer) {
  const rows = await parseWorkbook(buffer);
  const refs = await loadRefs(userId);
  const live = <T extends { archivedAt: Date | null; name: string }>(m: Map<number, T>) =>
    new Map([...m.values()].filter((x) => !x.archivedAt).map((x) => [norm(x.name), x]));
  const accounts = live(refs.accounts);
  const contacts = live(refs.contacts);
  const tagsByName = new Map([...refs.tags.values()].map((t) => [norm(t.name), t]));
  const liveCats = [...refs.categories.values()].filter((c) => !c.archivedAt);
  const paths = categoryPaths(liveCats);
  const catByPath = new Map(liveCats.map((c) => [`${c.kind}:${norm(paths.get(c.id)!.replace(/\s*›\s*/g, ">"))}`, c]));
  const catsByLeaf = new Map<string, typeof liveCats>();
  for (const c of liveCats) catsByLeaf.set(norm(c.name), [...(catsByLeaf.get(norm(c.name)) ?? []), c]);

  const errors: RowError[] = [];
  const valid: Array<{ row: number; txn: NormalizedTxn; newTags: string[] }> = [];

  for (const { row, values } of rows) {
    const err = (message: string, field?: string) => errors.push({ row, field, message });
    const kind = KIND_ALIASES[norm(values.type)];
    if (!kind) { err(`Unknown type "${values.type}"`, "type"); continue; }
    const isoDate = toIsoDate(values.date);
    let txnDate: Date;
    try {
      if (!isoDate) throw new Error("bad date");
      txnDate = parseDate(isoDate);
    } catch {
      err(`Invalid date "${values.date}" (use YYYY-MM-DD)`, "date");
      continue;
    }
    const account = accounts.get(norm(values.account));
    if (!account) { err(`Account "${values.account}" not found`, "account"); continue; }
    const toAccount = values.to_account ? accounts.get(norm(values.to_account)) : undefined;
    if (values.to_account && !toAccount) { err(`Account "${values.to_account}" not found`, "to_account"); continue; }
    const contact = values.contact ? contacts.get(norm(values.contact)) : undefined;
    if (values.contact && !contact) { err(`Contact "${values.contact}" not found`, "contact"); continue; }

    let categoryId: number | null = null;
    if (values.category && (kind === TxnKind.INCOME || kind === TxnKind.EXPENSE)) {
      const wantedKind = kind === TxnKind.INCOME ? "INCOME" : "EXPENSE";
      const path = norm(stripHint(values.category).replace(/\s*[›>]\s*/g, ">"));
      let cat = catByPath.get(`${wantedKind}:${path}`);
      if (!cat) {
        const leaf = (catsByLeaf.get(norm(path.split(">").pop())) ?? []).filter((c) => c.kind === wantedKind);
        if (leaf.length > 1) { err(`Category "${values.category}" is ambiguous — use the full path, e.g. "Parent > Child"`, "category"); continue; }
        cat = leaf[0];
      }
      if (!cat) { err(`Category "${values.category}" not found`, "category"); continue; }
      categoryId = cat.id;
    }

    const tagNames = values.tags ? values.tags.split(/[,;]/).map((t) => t.trim().replace(/^#+/, "").trim()).filter(Boolean) : [];
    const tagIds = tagNames.map((n) => tagsByName.get(norm(n))?.id).filter((x): x is number => !!x);
    const newTags = tagNames.filter((n) => !tagsByName.has(norm(n)));

    const amount = values.amount.replace(/,/g, "");
    if (!/^\d{1,15}(\.\d{1,4})?$/.test(amount) || Number(amount) <= 0) { err(`Invalid amount "${values.amount}"`, "amount"); continue; }
    let dueDate: Date | null = null;
    if (values.due_date) {
      const isoDue = toIsoDate(values.due_date);
      try {
        if (!isoDue) throw new Error("bad due date");
        dueDate = parseDate(isoDue);
      } catch {
        err(`Invalid due date "${values.due_date}" (use YYYY-MM-DD)`, "due_date");
        continue;
      }
    }

    try {
      const txn = await normalizeTxn(
        {
          kind, amount, txnDate, accountId: account.id, toAccountId: toAccount?.id ?? null,
          categoryId, contactId: contact?.id ?? null, notes: values.notes || null,
          dueDate, loanId: null, tagIds,
        },
        refs,
      );
      valid.push({ row, txn, newTags });
    } catch (e) {
      if (e instanceof AppError) err(e.message);
      else err("Invalid row");
    }
  }
  return { total: rows.length, valid, errors };
}

export const importExportService = {
  async exportWorkbook(userId: number, filter: TxnFilter) {
    await entitlements.assertFeature(userId, "exportImport");
    const [txns, cats] = await Promise.all([
      transactionsService.listAll(userId, filter),
      prisma.category.findMany({ where: { userId }, select: { id: true, parentId: true, name: true } }),
    ]);
    const paths = categoryPaths(cats);
    const wb = new ExcelJS.Workbook();
    wb.creator = "Finlog";
    const ws = wb.addWorksheet("Transactions", { views: [{ state: "frozen", ySplit: 1 }] });
    ws.columns = COLUMNS.map((c) => ({ ...c }));
    ws.getRow(1).font = { bold: true };
    for (const t of txns) {
      ws.addRow({
        date: formatDate(t.txnDate),
        type: t.kind,
        account: t.account.name,
        to_account: t.toAccount?.name ?? "",
        category: t.categoryId ? (paths.get(t.categoryId) ?? "").replace(/ › /g, " > ") : "",
        contact: t.contact?.name ?? "",
        amount: toNum(t.amount),
        notes: t.notes ?? "",
        tags: t.tags.map((x) => x.tag.name).join(", "),
        due_date: t.dueDate ? formatDate(t.dueDate) : "",
      });
    }
    ws.getColumn("amount").numFmt = "#,##0.00";
    return Buffer.from(await wb.xlsx.writeBuffer());
  },

  /** Template with a reference sheet listing the user's accounts, categories and contacts. */
  async template(userId: number) {
    const refs = await loadRefs(userId);
    const wb = new ExcelJS.Workbook();
    const ws = wb.addWorksheet("Transactions", { views: [{ state: "frozen", ySplit: 1 }] });
    ws.columns = COLUMNS.map((c) => ({ ...c }));
    ws.getRow(1).font = { bold: true };
    ws.addRow({ date: formatDate(new Date()), type: "EXPENSE", account: [...refs.accounts.values()][0]?.name ?? "Cash", category: "", amount: 250, notes: "Example row — delete me" });

    const ref = wb.addWorksheet("Reference");
    ref.columns = [
      { header: "Types", key: "t", width: 12 },
      { header: "Accounts", key: "a", width: 24 },
      { header: "Categories (use full path)", key: "c", width: 36 },
      { header: "Contacts", key: "p", width: 24 },
      { header: "Tags", key: "g", width: 18 },
    ];
    ref.getRow(1).font = { bold: true };
    const cats = [...refs.categories.values()].filter((c) => !c.archivedAt);
    const paths = categoryPaths(cats);
    const cols = {
      t: Object.values(TxnKind),
      a: [...refs.accounts.values()].filter((a) => !a.archivedAt).map((a) => a.name),
      c: cats.filter((c) => !c.isGroup).map((c) => `${paths.get(c.id)!.replace(/ › /g, " > ")} (${c.kind.toLowerCase()})`),
      p: [...refs.contacts.values()].filter((c) => !c.archivedAt).map((c) => c.name),
      g: [...refs.tags.values()].map((t) => t.name),
    };
    const height = Math.max(...Object.values(cols).map((v) => v.length));
    for (let i = 0; i < height; i++) ref.addRow({ t: cols.t[i], a: cols.a[i], c: cols.c[i], p: cols.p[i], g: cols.g[i] });
    return Buffer.from(await wb.xlsx.writeBuffer());
  },

  async preview(userId: number, buffer: Buffer) {
    await entitlements.assertFeature(userId, "exportImport");
    const { total, valid, errors } = await validateRows(userId, buffer);
    const newTags = [...new Set(valid.flatMap((v) => v.newTags))];
    return { total, validCount: valid.length, errors: errors.slice(0, 200), errorCount: errors.length, newTags };
  },

  /** All-or-nothing import. Unknown tags are created automatically. */
  async commit(actor: Actor, buffer: Buffer) {
    await entitlements.assertFeature(actor.userId, "exportImport");
    const { valid, errors } = await validateRows(actor.userId, buffer);
    if (errors.length) {
      throw new AppError(422, "IMPORT_INVALID", `${errors.length} row(s) have errors — nothing was imported`, { errors: errors.slice(0, 200) });
    }
    await entitlements.assertCanCreate(actor.userId, "transactions", valid.length);

    const created = await prisma.$transaction(
      async (tx) => {
        const newTagNames = [...new Set(valid.flatMap((v) => v.newTags.map((n) => n.slice(0, 60))))];
        const tagMap = new Map<string, number>();
        for (const name of newTagNames) {
          const tag = await tx.tag.upsert({
            where: { userId_name: { userId: actor.userId, name } },
            create: { userId: actor.userId, name },
            update: {},
          });
          tagMap.set(norm(name), tag.id);
        }
        let count = 0;
        for (const v of valid) {
          const extra = v.newTags.map((n) => tagMap.get(norm(n))!).filter(Boolean);
          await transactionsRepository.create(tx, { ...v.txn.data, userId: actor.userId }, [...new Set([...v.txn.tagIds, ...extra])]);
          count++;
        }
        return count;
      },
      { timeout: 120_000, maxWait: 10_000 },
    );
    await audit(actor, AuditAction.CREATE, "Import", null, { after: { imported: created } });
    await budgetsService
      .checkAlerts(
        actor.userId,
        valid.map((v) => ({ categoryId: v.txn.data.categoryId ?? null, txnDate: v.txn.data.txnDate as Date, kind: v.txn.data.kind })),
      )
      .catch((err) => logger.warn({ err }, "budget alert check failed"));
    return { imported: created };
  },
};
