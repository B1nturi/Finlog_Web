import type { Tx } from "../../lib/prisma.ts";
import { CategoryKind } from "../../generated/prisma/enums.ts";

const BD_STARTER_CATEGORIES: Array<{ name: string; kind: CategoryKind; color: string }> = [
  // Expenses (Bangladesh daily life)
  { name: "Bazar & Groceries", kind: CategoryKind.EXPENSE, color: "#10b981" },
  { name: "Dining & Tea", kind: CategoryKind.EXPENSE, color: "#f59e0b" },
  { name: "Transport & Rickshaw", kind: CategoryKind.EXPENSE, color: "#0ea5e9" },
  { name: "House Rent", kind: CategoryKind.EXPENSE, color: "#6366f1" },
  { name: "Utilities (DESCO / Titas / WASA)", kind: CategoryKind.EXPENSE, color: "#8b5cf6" },
  { name: "Mobile & Internet", kind: CategoryKind.EXPENSE, color: "#14b8a6" },
  { name: "MFS & Bank Fees", kind: CategoryKind.EXPENSE, color: "#64748b" },
  { name: "Family Support", kind: CategoryKind.EXPENSE, color: "#ec4899" },
  { name: "Medical & Pharmacy", kind: CategoryKind.EXPENSE, color: "#ef4444" },
  { name: "Eid & Festival", kind: CategoryKind.EXPENSE, color: "#f97316" },
  // Income
  { name: "Salary", kind: CategoryKind.INCOME, color: "#10b981" },
  { name: "Freelance", kind: CategoryKind.INCOME, color: "#6366f1" },
  { name: "Business", kind: CategoryKind.INCOME, color: "#0ea5e9" },
  { name: "Bonus & Gift", kind: CategoryKind.INCOME, color: "#f59e0b" },
];

/** Seeds Bangladesh-friendly starter categories for a newly registered user. */
export async function seedStarterCategories(tx: Tx, userId: number) {
  await tx.category.createMany({
    data: BD_STARTER_CATEGORIES.map((c) => ({
      userId,
      name: c.name,
      kind: c.kind,
      color: c.color,
      isGroup: false,
      liveKey: 1,
    })),
    skipDuplicates: true,
  });
}

