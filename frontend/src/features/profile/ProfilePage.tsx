import { useEffect } from "react";
import { useNavigate } from "react-router";
import { useForm } from "react-hook-form";
import { toast } from "sonner";
import { api, errorMessage } from "@/lib/api";
import { applyServerErrors } from "@/lib/hooks";
import { useAuth } from "@/auth/AuthProvider";
import { Button, Card, PageHeader } from "@/components/ui/ui";
import { Field, Input } from "@/components/ui/form";
import { confirm } from "@/components/ui/Modal";

export default function ProfilePage() {
  const { user, refresh, logout } = useAuth();
  const navigate = useNavigate();

  const profile = useForm<{ name: string; email: string; baseCurrency: string; timezone: string }>();
  useEffect(() => {
    if (user)
      profile.reset({
        name: user.name,
        email: user.email,
        baseCurrency: user.baseCurrency,
        timezone: user.timezone || "Asia/Dhaka",
      });
  }, [user, profile]);
  const saveProfile = profile.handleSubmit(async (v) => {
    try {
      await api.put("/profile", v);
      await refresh();
      toast.success("Profile updated");
    } catch (err) {
      if (!applyServerErrors(err, profile.setError)) toast.error(errorMessage(err));
    }
  });

  const pwd = useForm<{ currentPassword: string; newPassword: string; confirmPassword: string }>();
  const savePassword = pwd.handleSubmit(async (v) => {
    try {
      await api.put("/profile/password", v);
      pwd.reset({ currentPassword: "", newPassword: "", confirmPassword: "" });
      toast.success("Password changed — other devices were signed out");
    } catch (err) {
      if (!applyServerErrors(err, pwd.setError)) toast.error(errorMessage(err));
    }
  });

  const del = useForm<{ password: string }>();
  const deleteAccount = del.handleSubmit(async (v) => {
    if (!(await confirm({ title: "Delete your account permanently?", message: "All accounts, transactions, attachments and settings will be erased. This cannot be undone.", danger: true, confirmLabel: "Delete everything" }))) return;
    try {
      await api.del("/profile", v);
      await logout();
      navigate("/login");
    } catch (err) {
      if (!applyServerErrors(err, del.setError)) toast.error(errorMessage(err));
    }
  });

  const pe = profile.formState.errors;
  const we = pwd.formState.errors;
  return (
    <>
      <PageHeader title="Profile" subtitle="Your account settings" />
      <div className="grid max-w-3xl gap-6">
        <Card title="Profile">
          <form onSubmit={saveProfile} className="grid gap-4 p-5 sm:grid-cols-2">
            <Field label="Name" error={pe.name?.message}><Input {...profile.register("name", { required: "Required" })} /></Field>
            <Field label="Email" error={pe.email?.message}><Input type="email" {...profile.register("email", { required: "Required" })} /></Field>
            <Field label="Base currency" error={pe.baseCurrency?.message} hint="Used for totals and the dashboard (e.g. BDT, USD)"><Input maxLength={3} className="uppercase" {...profile.register("baseCurrency")} /></Field>
            <Field label="Timezone" error={pe.timezone?.message} hint="e.g. Asia/Dhaka (UTC+6)"><Input {...profile.register("timezone")} /></Field>
            <div className="flex items-end justify-end sm:col-span-2"><Button type="submit" loading={profile.formState.isSubmitting}>Save profile</Button></div>
          </form>
        </Card>
        <Card title="Change password">
          <form onSubmit={savePassword} className="grid gap-4 p-5 sm:grid-cols-3">
            <Field label="Current password" error={we.currentPassword?.message}><Input type="password" autoComplete="current-password" {...pwd.register("currentPassword", { required: "Required" })} /></Field>
            <Field label="New password" error={we.newPassword?.message}><Input type="password" autoComplete="new-password" {...pwd.register("newPassword", { required: "Required" })} /></Field>
            <Field label="Confirm" error={we.confirmPassword?.message}><Input type="password" autoComplete="new-password" {...pwd.register("confirmPassword", { required: "Required" })} /></Field>
            <div className="flex justify-end sm:col-span-3"><Button type="submit" loading={pwd.formState.isSubmitting}>Change password</Button></div>
          </form>
        </Card>
        <Card title={<span className="text-rose-600">Delete account</span>}>
          <form onSubmit={deleteAccount} className="flex flex-wrap items-end gap-4 p-5">
            <Field label="Confirm with your password" error={del.formState.errors.password?.message} className="min-w-60 flex-1"><Input type="password" {...del.register("password", { required: "Required" })} /></Field>
            <Button type="submit" variant="danger" loading={del.formState.isSubmitting}>Delete my account</Button>
          </form>
        </Card>
      </div>
    </>
  );
}
