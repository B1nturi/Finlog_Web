import { useState } from "react";
import { Link } from "react-router";
import { useQueryClient } from "@tanstack/react-query";
import { CheckCircle2, Download, FileSpreadsheet, Upload, XCircle } from "lucide-react";
import { toast } from "sonner";
import { api, ApiError, errorMessage } from "@/lib/api";
import { LEDGER_KEYS, keys } from "@/lib/hooks";
import { useAuth } from "@/auth/AuthProvider";
import { Button, Card, EmptyState, PageHeader } from "@/components/ui/ui";
import { Field, Input, Select } from "@/components/ui/form";

interface RowError { row: number; field?: string; message: string }
interface Preview { total: number; validCount: number; errors: RowError[]; errorCount: number; newTags: string[] }

export default function ImportExportPage() {
  const { plan } = useAuth();
  const qc = useQueryClient();
  const [scope, setScope] = useState("all");
  const [range, setRange] = useState({ from: "", to: "" });
  const [file, setFile] = useState<File | null>(null);
  const [preview, setPreview] = useState<Preview | null>(null);
  const [busy, setBusy] = useState<"preview" | "import" | "export" | null>(null);

  if (plan && !plan.hasExportImport) {
    return (
      <>
        <PageHeader title="Import / Export" />
        <Card><EmptyState icon={<FileSpreadsheet className="size-6" />} title="Not included in your plan" action={<Link to="/subscription" className="text-sm font-medium text-brand-600">See plans</Link>} /></Card>
      </>
    );
  }

  const form = () => {
    const fd = new FormData();
    fd.append("file", file!);
    return fd;
  };
  const runPreview = async (f: File) => {
    setFile(f);
    setPreview(null);
    setBusy("preview");
    try {
      const fd = new FormData();
      fd.append("file", f);
      setPreview(await api.upload<Preview>("/io/import/preview", fd));
    } catch (err) {
      toast.error(errorMessage(err));
    } finally {
      setBusy(null);
    }
  };
  const runImport = async () => {
    setBusy("import");
    try {
      const r = await api.upload<{ imported: number }>("/io/import", form());
      toast.success(`${r.imported} transactions imported`);
      LEDGER_KEYS.concat([keys.tags]).forEach((k) => qc.invalidateQueries({ queryKey: k }));
      setFile(null);
      setPreview(null);
    } catch (err) {
      const details = err instanceof ApiError ? (err.details as { errors?: RowError[] } | undefined) : undefined;
      if (details?.errors) setPreview((p) => (p ? { ...p, errors: details.errors!, errorCount: details.errors!.length, validCount: 0 } : p));
      toast.error(errorMessage(err));
    } finally {
      setBusy(null);
    }
  };
  const runExport = async () => {
    setBusy("export");
    try {
      await api.download("/io/export", { scope, ...range }, "finlog-export.xlsx");
    } catch (err) {
      toast.error(errorMessage(err));
    } finally {
      setBusy(null);
    }
  };

  return (
    <>
      <PageHeader title="Import / Export" subtitle="Move data in and out of Finlog with Excel (.xlsx)" />
      <div className="grid gap-6 lg:grid-cols-2">
        <Card title="Export">
          <div className="space-y-4 p-5">
            <Field label="What to export">
              <Select value={scope} onChange={(e) => setScope(e.target.value)}>
                <option value="all">Everything</option>
                <option value="standard">Income, expenses & transfers</option>
                <option value="debt">Debts & loans</option>
              </Select>
            </Field>
            <div className="grid grid-cols-2 gap-4">
              <Field label="From"><Input type="date" value={range.from} onChange={(e) => setRange((r) => ({ ...r, from: e.target.value }))} /></Field>
              <Field label="To"><Input type="date" value={range.to} onChange={(e) => setRange((r) => ({ ...r, to: e.target.value }))} /></Field>
            </div>
            <Button icon={<Download className="size-4" />} onClick={runExport} loading={busy === "export"}>Download .xlsx</Button>
          </div>
        </Card>

        <Card
          title="Import"
          action={
            <button
              className="text-xs font-medium text-brand-600"
              onClick={() => api.download("/io/template", undefined, "finlog-import-template.xlsx").catch((err) => toast.error(errorMessage(err)))}
            >
              Download template
            </button>
          }
        >
          <div className="space-y-4 p-5">
            <p className="text-sm text-slate-600">
              Columns: <code className="text-xs">date, type, account, to_account, category, contact, amount, notes, tags, due_date</code>. Names must match your existing accounts,
              categories (use <code className="text-xs">Parent &gt; Child</code> when ambiguous) and contacts. Exports from the old Finlog also work.
            </p>
            <label className="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 px-4 py-8 text-center hover:border-brand-400 hover:bg-brand-50/30">
              <Upload className="mb-2 size-6 text-slate-400" />
              <span className="text-sm font-medium">{file ? file.name : "Choose an .xlsx file"}</span>
              <span className="text-xs text-slate-500">Up to 5 MB / 5,000 rows</span>
              <input type="file" accept=".xlsx" className="sr-only" onChange={(e) => e.target.files?.[0] && runPreview(e.target.files[0])} />
            </label>

            {busy === "preview" && <p className="text-sm text-slate-500">Checking the file…</p>}
            {preview && (
              <div className="space-y-3">
                <div className="flex items-center gap-3 text-sm">
                  {preview.errorCount === 0 ? <CheckCircle2 className="size-5 text-emerald-500" /> : <XCircle className="size-5 text-rose-500" />}
                  <span>
                    {preview.validCount} of {preview.total} rows valid
                    {preview.errorCount > 0 && <>, <strong className="text-rose-600">{preview.errorCount} with errors</strong></>}
                  </span>
                </div>
                {preview.newTags.length > 0 && <p className="text-xs text-slate-500">New tags will be created: {preview.newTags.map((t) => `#${t}`).join(", ")}</p>}
                {preview.errors.length > 0 && (
                  <ul className="max-h-60 space-y-1 overflow-y-auto rounded-lg bg-rose-50 p-3 text-xs text-rose-700">
                    {preview.errors.map((e, i) => <li key={i}>Row {e.row}{e.field ? ` (${e.field})` : ""}: {e.message}</li>)}
                  </ul>
                )}
                <Button onClick={runImport} loading={busy === "import"} disabled={preview.errorCount > 0 || preview.validCount === 0}>
                  Import {preview.validCount} transactions
                </Button>
                {preview.errorCount > 0 && <p className="text-xs text-slate-500">Fix the errors and upload again — imports are all-or-nothing.</p>}
              </div>
            )}
          </div>
        </Card>
      </div>
    </>
  );
}
