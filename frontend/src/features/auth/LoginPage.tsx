import { useState } from "react";
import { Link, useLocation, useNavigate } from "react-router";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { useQueryClient } from "@tanstack/react-query";
import { api, errorMessage } from "@/lib/api";
import { applyServerErrors } from "@/lib/hooks";
import { GuestOnly, ME_KEY } from "@/auth/AuthProvider";
import { Button } from "@/components/ui/ui";
import { Field, Input } from "@/components/ui/form";
import { AuthShell } from "./AuthShell";

const schema = z.object({
  email: z.string().trim().email("Enter a valid email"),
  password: z.string().min(1, "Enter your password"),
});
type Values = z.infer<typeof schema>;

export default function LoginPage() {
  const navigate = useNavigate();
  const location = useLocation();
  const qc = useQueryClient();
  const [error, setError] = useState<string | null>(null);
  const form = useForm<Values>({ resolver: zodResolver(schema) });

  const onSubmit = form.handleSubmit(async (values) => {
    setError(null);
    try {
      await api.post("/auth/login", values);
      await qc.invalidateQueries({ queryKey: ME_KEY });
      navigate((location.state as { from?: string } | null)?.from ?? "/", { replace: true });
    } catch (err) {
      if (!applyServerErrors(err, form.setError)) setError(errorMessage(err));
    }
  });

  return (
    <GuestOnly>
      <AuthShell title="Welcome back" subtitle="Sign in to your Finlog account" footer={<>New here? <Link to="/register" className="font-medium text-brand-600">Create an account</Link></>}>
        <form onSubmit={onSubmit} className="space-y-4" noValidate>
          {error && <div className="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{error}</div>}
          <Field label="Email" error={form.formState.errors.email?.message}>
            <Input type="email" autoComplete="email" autoFocus {...form.register("email")} invalid={!!form.formState.errors.email} />
          </Field>
          <Field label="Password" error={form.formState.errors.password?.message}>
            <Input type="password" autoComplete="current-password" {...form.register("password")} invalid={!!form.formState.errors.password} />
          </Field>
          <Button type="submit" className="w-full" loading={form.formState.isSubmitting}>
            Sign in
          </Button>
        </form>
      </AuthShell>
    </GuestOnly>
  );
}
