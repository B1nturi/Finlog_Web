import { useEffect, useMemo, useState } from "react";
import { Controller, useForm } from "react-hook-form";
import { useQueryClient } from "@tanstack/react-query";
import { ArchiveRestore, ChevronRight, FolderTree, Pencil, Plus, Trash2 } from "lucide-react";
import { toast } from "sonner";
import { api, errorMessage } from "@/lib/api";
import { applyServerErrors, keys, useAction, useCategories } from "@/lib/hooks";
import type { Category, CategoryKind } from "@/lib/types";
import { Badge, Button, Card, ColorDot, EmptyState, Loading, PageHeader, Tabs } from "@/components/ui/ui";
import { Checkbox, ColorPicker, Field, Input, Select } from "@/components/ui/form";
import { Modal, confirm } from "@/components/ui/Modal";

interface Values {
  name: string;
  kind: CategoryKind;
  isGroup: boolean;
  parentId: string;
  color: string | null;
}

function CategoryForm({ open, onClose, category, defaults, all }: { open: boolean; onClose: () => void; category: Category | null; defaults: Partial<Values>; all: Category[] }) {
  const qc = useQueryClient();
  const form = useForm<Values>();
  useEffect(() => {
    if (open)
      form.reset({
        name: category?.name ?? "",
        kind: category?.kind ?? defaults.kind ?? "EXPENSE",
        isGroup: category?.isGroup ?? false,
        parentId: category?.parentId ? String(category.parentId) : (defaults.parentId ?? ""),
        color: category?.color ?? null,
      });
  }, [open, category, defaults, form]);
  const kind = form.watch("kind");
  const parents = all.filter((c) => c.isGroup && c.kind === kind && !c.archivedAt && c.id !== category?.id);

  const submit = form.handleSubmit(async (v) => {
    const body = { ...v, parentId: v.parentId ? Number(v.parentId) : null };
    try {
      if (category) await api.put(`/categories/${category.id}`, body);
      else await api.post("/categories", body);
      qc.invalidateQueries({ queryKey: keys.categories });
      toast.success(category ? "Category updated" : "Category created");
      onClose();
    } catch (err) {
      if (!applyServerErrors(err, form.setError)) toast.error(errorMessage(err));
    }
  });
  const e = form.formState.errors;

  return (
    <Modal open={open} onClose={onClose} title={category ? "Edit category" : "New category"} footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button onClick={submit} loading={form.formState.isSubmitting}>Save</Button></>}>
      <form onSubmit={submit} className="space-y-4">
        <Field label="Name" error={e.name?.message}>
          <Input autoFocus {...form.register("name", { required: "Name is required" })} invalid={!!e.name} />
        </Field>
        <div className="grid grid-cols-2 gap-4">
          <Field label="Type" error={e.kind?.message}>
            <Select {...form.register("kind")}>
              <option value="EXPENSE">Expense</option>
              <option value="INCOME">Income</option>
            </Select>
          </Field>
          <Field label="Parent group" error={e.parentId?.message}>
            <Select {...form.register("parentId")}>
              <option value="">— None (top level) —</option>
              {parents.map((p) => <option key={p.id} value={p.id}>{p.path}</option>)}
            </Select>
          </Field>
        </div>
        <Checkbox label="This is a group" description="Groups contain subcategories (e.g. Food → Groceries, Restaurants). Transactions go into subcategories." {...form.register("isGroup")} />
        {e.isGroup && <p className="text-xs text-rose-600">{e.isGroup.message}</p>}
        <Field label="Colour">
          <Controller control={form.control} name="color" render={({ field }) => <ColorPicker value={field.value} onChange={field.onChange} />} />
        </Field>
      </form>
    </Modal>
  );
}

export default function CategoriesPage() {
  const [kind, setKind] = useState<CategoryKind>("EXPENSE");
  const [showArchived, setShowArchived] = useState(false);
  const [form, setForm] = useState<{ open: boolean; category: Category | null; defaults: Partial<Values> }>({ open: false, category: null, defaults: {} });
  const categories = useCategories(showArchived);

  const remove = useAction((id: number) => api.del<{ archived: boolean }>(`/categories/${id}`), {
    invalidate: [keys.categories, keys.budgets],
    success: (r) => (r.archived ? "Category archived — existing transactions keep it" : "Category deleted"),
  });
  const restore = useAction((id: number) => api.post(`/categories/${id}/restore`), { invalidate: [keys.categories], success: "Category restored" });

  /** Render as an indented tree. */
  const rows = useMemo(() => {
    const list = (categories.data ?? []).filter((c) => c.kind === kind);
    const byParent = new Map<number | null, Category[]>();
    for (const c of list) {
      const p = list.some((x) => x.id === c.parentId) ? c.parentId : null;
      byParent.set(p, [...(byParent.get(p) ?? []), c]);
    }
    const out: Array<{ c: Category; depth: number }> = [];
    const walk = (parent: number | null, depth: number) => {
      for (const c of (byParent.get(parent) ?? []).sort((a, b) => a.name.localeCompare(b.name))) {
        out.push({ c, depth });
        walk(c.id, depth + 1);
      }
    };
    walk(null, 0);
    return out;
  }, [categories.data, kind]);

  return (
    <>
      <PageHeader
        title="Categories"
        subtitle="Organise income and expenses. Groups can hold up to 3 levels."
        actions={
          <>
            <Checkbox label="Show archived" checked={showArchived} onChange={(e) => setShowArchived(e.target.checked)} />
            <Button icon={<Plus className="size-4" />} onClick={() => setForm({ open: true, category: null, defaults: { kind } })}>New category</Button>
          </>
        }
      />
      <div className="mb-4">
        <Tabs value={kind} onChange={setKind} items={[{ value: "EXPENSE", label: "Expense" }, { value: "INCOME", label: "Income" }]} />
      </div>
      <Card>
        {categories.isPending ? (
          <Loading />
        ) : rows.length === 0 ? (
          <EmptyState icon={<FolderTree className="size-6" />} title={`No ${kind.toLowerCase()} categories`} action={<Button onClick={() => setForm({ open: true, category: null, defaults: { kind } })}>Add a category</Button>} />
        ) : (
          <ul className="divide-y divide-slate-100">
            {rows.map(({ c, depth }) => (
              <li key={c.id} className="flex items-center gap-3 py-2.5 pr-5" style={{ paddingLeft: 20 + depth * 24 }}>
                {depth > 0 && <ChevronRight className="size-3.5 text-slate-300" />}
                <ColorDot color={c.color} />
                <span className="flex-1 text-sm font-medium">
                  {c.name}
                  {c.isGroup && <Badge className="ml-2 bg-slate-100 text-slate-600 ring-slate-500/10">Group</Badge>}
                  {c.archivedAt && <Badge className="ml-2">Archived</Badge>}
                </span>
                <span className="text-xs text-slate-500">{c.transactionCount} txns</span>
                <div className="flex gap-1">
                  {c.archivedAt ? (
                    <button className="rounded p-1.5 text-slate-500 hover:bg-slate-100" onClick={() => restore.mutate(c.id)} aria-label="Restore"><ArchiveRestore className="size-4" /></button>
                  ) : (
                    <>
                      {c.isGroup && (
                        <button className="rounded p-1.5 text-slate-500 hover:bg-slate-100" onClick={() => setForm({ open: true, category: null, defaults: { kind, parentId: String(c.id) } })} aria-label="Add subcategory"><Plus className="size-4" /></button>
                      )}
                      <button className="rounded p-1.5 text-slate-500 hover:bg-slate-100" onClick={() => setForm({ open: true, category: c, defaults: {} })} aria-label="Edit"><Pencil className="size-4" /></button>
                      <button
                        className="rounded p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600"
                        aria-label="Delete"
                        onClick={async () => {
                          if (await confirm({ title: `Remove "${c.name}"?`, message: "Subcategories move up one level. Categories in use are archived instead of deleted.", danger: true, confirmLabel: "Remove" })) remove.mutate(c.id);
                        }}
                      >
                        <Trash2 className="size-4" />
                      </button>
                    </>
                  )}
                </div>
              </li>
            ))}
          </ul>
        )}
      </Card>
      <CategoryForm {...form} all={categories.data ?? []} onClose={() => setForm((f) => ({ ...f, open: false }))} />
    </>
  );
}
