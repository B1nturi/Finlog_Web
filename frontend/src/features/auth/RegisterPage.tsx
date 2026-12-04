import { useState } from "react";
import { Link, useNavigate } from "react-router";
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

const schema = z
  .object({
    name: z.string().trim().min(1, "Enter your name").max(120),
    email: z.string().trim().email("Enter a valid email"),
    password: z
      .string()
      .min(8, "At least 8 characters")
      .regex(/[A-Za-z]/, "Include a letter")
      .regex(/\d/, "Include a number"),
    confirm: z.string(),
  })
  .refine((v) => v.password === v.confirm, { path: ["confirm"], message: "Passwords do not match" });
type Values = z.infer<typeof schema>;

export default function RegisterPage() {
  const navigate = useNavigate();
  const qc = useQueryClient();
  const [error, setError] = useState<string | null>(null);
  const form = useForm<Values>({ resolver: zodResolver(schema) });
  const e = form.formState.errors;

  const onSubmit = form.handleSubmit(async ({ confirm: _c, ...values }) => {
    setError(null);
    try {
      await api.post("/auth/register", values);
      await qc.invalidateQueries({ queryKey: ME_KEY });
      navigate("/accounts?welcome=1", { replace: true });
    } catch (err) {
      if (!applyServerErrors(err, form.setError)) setError(errorMessage(err));
    }
  });

  return (
    <GuestOnly>
      <AuthShell title="Create your account" subtitle="Start on the Free plan — upgrade any time" footer={<>Already have an account? <Link to="/login" className="font-medium text-brand-600">Sign in</Link></>}>
        <form onSubmit={onSubmit} className="space-y-4" noValidate>
          {error && <div className="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{error}</div>}
          <Field label="Name" error={e.name?.message}>
            <Input autoComplete="name" autoFocus {...form.register("name")} invalid={!!e.name} />
          </Field>
          <Field label="Email" error={e.email?.message}>
            <Input type="email" autoComplete="email" {...form.register("email")} invalid={!!e.email} />
          </Field>
          <Field label="Password" error={e.password?.message} hint="At least 8 characters with a letter and a number">
            <Input type="password" autoComplete="new-password" {...form.register("password")} invalid={!!e.password} />
          </Field>
          <Field label="Confirm password" error={e.confirm?.message}>
            <Input type="password" autoComplete="new-password" {...form.register("confirm")} invalid={!!e.confirm} />
          </Field>
          <Button type="submit" className="w-full" loading={form.formState.isSubmitting}>
            Create account
          </Button>
        </form>
      </AuthShell>
    </GuestOnly>
  );
}
