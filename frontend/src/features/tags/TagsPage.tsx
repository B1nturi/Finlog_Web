import { useState } from "react";
import { Link } from "react-router";
import { Hash, Pencil, Plus, Trash2 } from "lucide-react";
import { api } from "@/lib/api";
import { keys, useAction, useTags } from "@/lib/hooks";
import type { Tag } from "@/lib/types";
import { Button, Card, EmptyState, Loading, PageHeader } from "@/components/ui/ui";
import { ColorPicker, Field, Input } from "@/components/ui/form";
import { Modal, confirm } from "@/components/ui/Modal";

export default function TagsPage() {
  const tags = useTags();
  const [editing, setEditing] = useState<Tag | null>(null);
  const [open, setOpen] = useState(false);
  const [name, setName] = useState("");
  const [color, setColor] = useState<string | null>(null);

  const openForm = (t: Tag | null) => {
    setEditing(t);
    setName(t?.name ?? "");
    setColor(t?.color ?? null);
    setOpen(true);
  };
  const save = useAction(
    () => (editing ? api.put(`/tags/${editing.id}`, { name, color }) : api.post("/tags", { name, color })),
    { invalidate: [keys.tags, keys.transactions], success: "Tag saved", onSuccess: () => setOpen(false) },
  );
  const remove = useAction((id: number) => api.del(`/tags/${id}`), { invalidate: [keys.tags, keys.transactions], success: "Tag deleted" });

  return (
    <>
      <PageHeader title="Tags" subtitle="Cross-cutting labels like #trip-2026 or #wedding — filter and export by tag" actions={<Button icon={<Plus className="size-4" />} onClick={() => openForm(null)}>New tag</Button>} />
      <Card>
        {tags.isPending ? (
          <Loading />
        ) : !tags.data?.length ? (
          <EmptyState icon={<Hash className="size-6" />} title="No tags yet" action={<Button onClick={() => openForm(null)}>Create a tag</Button>} />
        ) : (
          <ul className="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">
            {tags.data.map((t) => (
              <li key={t.id} className="flex items-center justify-between rounded-lg border border-slate-200 px-4 py-3">
                <Link to={`/transactions?tagId=${t.id}`} className="font-medium hover:underline" style={{ color: t.color ?? undefined }}>#{t.name}</Link>
                <span className="flex items-center gap-1 text-xs text-slate-500">
                  {t.transactionCount ?? 0} txns
                  <button className="rounded p-1.5 hover:bg-slate-100" onClick={() => openForm(t)} aria-label="Edit"><Pencil className="size-4" /></button>
                  <button
                    className="rounded p-1.5 hover:bg-rose-50 hover:text-rose-600"
                    aria-label="Delete"
                    onClick={async () => {
                      if (await confirm({ title: `Delete #${t.name}?`, message: "It will be removed from all transactions.", danger: true, confirmLabel: "Delete" })) remove.mutate(t.id);
                    }}
                  >
                    <Trash2 className="size-4" />
                  </button>
                </span>
              </li>
            ))}
          </ul>
        )}
      </Card>
      <Modal open={open} onClose={() => setOpen(false)} title={editing ? "Edit tag" : "New tag"} size="sm" footer={<><Button variant="secondary" onClick={() => setOpen(false)}>Cancel</Button><Button onClick={() => save.mutate(undefined)} loading={save.isPending} disabled={!name.trim()}>Save</Button></>}>
        <div className="space-y-4">
          <Field label="Name"><Input autoFocus value={name} onChange={(e) => setName(e.target.value)} placeholder="trip-2026" /></Field>
          <Field label="Colour"><ColorPicker value={color} onChange={setColor} /></Field>
        </div>
      </Modal>
    </>
  );
}
