import { useEffect, useState } from "react";
import { Link } from "react-router";
import { useForm } from "react-hook-form";
import { useQueryClient } from "@tanstack/react-query";
import { ArchiveRestore, Pencil, Plus, Trash2, Users } from "lucide-react";
import { toast } from "sonner";
import { api, errorMessage } from "@/lib/api";
import { applyServerErrors, keys, useAction, useContacts } from "@/lib/hooks";
import type { Contact, ContactKind } from "@/lib/types";
import { Badge, Button, Card, EmptyState, Loading, Money, PageHeader } from "@/components/ui/ui";
import { Checkbox, Field, Input, Select, Textarea } from "@/components/ui/form";
import { Modal, confirm } from "@/components/ui/Modal";

interface Values {
  name: string;
  kind: ContactKind;
  phone: string;
  email: string;
  notes: string;
}

function ContactForm({ open, onClose, contact }: { open: boolean; onClose: () => void; contact: Contact | null }) {
  const qc = useQueryClient();
  const form = useForm<Values>();
  useEffect(() => {
    if (open) form.reset({ name: contact?.name ?? "", kind: contact?.kind ?? "PERSON", phone: contact?.phone ?? "", email: contact?.email ?? "", notes: contact?.notes ?? "" });
  }, [open, contact, form]);
  const submit = form.handleSubmit(async (v) => {
    try {
      if (contact) await api.put(`/contacts/${contact.id}`, v);
      else await api.post("/contacts", v);
      qc.invalidateQueries({ queryKey: keys.contacts });
      toast.success(contact ? "Contact updated" : "Contact added");
      onClose();
    } catch (err) {
      if (!applyServerErrors(err, form.setError)) toast.error(errorMessage(err));
    }
  });
  const e = form.formState.errors;
  return (
    <Modal open={open} onClose={onClose} title={contact ? "Edit contact" : "New contact"} footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button onClick={submit} loading={form.formState.isSubmitting}>Save</Button></>}>
      <form onSubmit={submit} className="space-y-4">
        <div className="grid grid-cols-3 gap-4">
          <Field label="Name" error={e.name?.message} className="col-span-2">
            <Input autoFocus {...form.register("name", { required: "Name is required" })} invalid={!!e.name} />
          </Field>
          <Field label="Kind">
            <Select {...form.register("kind")}>
              <option value="PERSON">Person</option>
              <option value="BANK">Bank</option>
              <option value="BUSINESS">Business</option>
            </Select>
          </Field>
        </div>
        <div className="grid grid-cols-2 gap-4">
          <Field label="Phone" error={e.phone?.message}><Input {...form.register("phone")} /></Field>
          <Field label="Email" error={e.email?.message}><Input type="email" {...form.register("email")} /></Field>
        </div>
        <Field label="Notes"><Textarea {...form.register("notes")} /></Field>
      </form>
    </Modal>
  );
}

export default function ContactsPage() {
  const [showArchived, setShowArchived] = useState(false);
  const [form, setForm] = useState<{ open: boolean; contact: Contact | null }>({ open: false, contact: null });
  const contacts = useContacts(showArchived);
  const remove = useAction((id: number) => api.del<{ archived: boolean }>(`/contacts/${id}`), {
    invalidate: [keys.contacts],
    success: (r) => (r.archived ? "Contact archived — records are kept" : "Contact deleted"),
  });
  const restore = useAction((id: number) => api.post(`/contacts/${id}/restore`), { invalidate: [keys.contacts], success: "Contact restored" });

  return (
    <>
      <PageHeader
        title="Contacts"
        subtitle="People and organisations you lend to or borrow from"
        actions={
          <>
            <Checkbox label="Show archived" checked={showArchived} onChange={(e) => setShowArchived(e.target.checked)} />
            <Button icon={<Plus className="size-4" />} onClick={() => setForm({ open: true, contact: null })}>New contact</Button>
          </>
        }
      />
      <Card>
        {contacts.isPending ? (
          <Loading />
        ) : !contacts.data?.length ? (
          <EmptyState icon={<Users className="size-6" />} title="No contacts yet" action={<Button onClick={() => setForm({ open: true, contact: null })}>Add a contact</Button>} />
        ) : (
          <ul className="divide-y divide-slate-100">
            {contacts.data.map((c) => (
              <li key={c.id} className="flex items-center gap-4 px-5 py-3">
                <span className="grid size-9 place-items-center rounded-full bg-slate-100 text-sm font-semibold text-slate-600">{c.name.slice(0, 1).toUpperCase()}</span>
                <div className="min-w-0 flex-1">
                  <Link to={`/debts?contact=${c.id}`} className="font-medium hover:text-brand-600">{c.name}</Link>
                  {c.archivedAt && <Badge className="ml-2">Archived</Badge>}
                  <p className="text-xs text-slate-500">{[c.kind.toLowerCase(), c.phone, c.email].filter(Boolean).join(" · ")}</p>
                </div>
                <div className="text-right text-sm">
                  {c.debt.status === "settled" ? (
                    <span className="text-slate-400">Settled</span>
                  ) : (
                    <>
                      <Money value={Math.abs(c.debt.net)} className={`font-semibold ${c.debt.net > 0 ? "text-emerald-600" : "text-rose-600"}`} />
                      <p className="text-xs text-slate-500">{c.debt.net > 0 ? "owes you" : "you owe"}</p>
                    </>
                  )}
                </div>
                <div className="flex gap-1">
                  {c.archivedAt ? (
                    <button className="rounded p-1.5 text-slate-500 hover:bg-slate-100" onClick={() => restore.mutate(c.id)} aria-label="Restore"><ArchiveRestore className="size-4" /></button>
                  ) : (
                    <>
                      <button className="rounded p-1.5 text-slate-500 hover:bg-slate-100" onClick={() => setForm({ open: true, contact: c })} aria-label="Edit"><Pencil className="size-4" /></button>
                      <button
                        className="rounded p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600"
                        aria-label="Delete"
                        onClick={async () => {
                          if (await confirm({ title: `Remove "${c.name}"?`, message: "Contacts with records are archived instead of deleted.", danger: true, confirmLabel: "Remove" })) remove.mutate(c.id);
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
      <ContactForm {...form} onClose={() => setForm({ open: false, contact: null })} />
    </>
  );
}
