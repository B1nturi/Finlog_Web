/**
 * Thin fetch client for the Finlog API.
 *  • HttpOnly cookie auth (credentials: "include")
 *  • CSRF header on every request
 *  • Transparent access-token refresh (single in-flight refresh shared by all callers)
 */
const BASE = (import.meta.env.VITE_API_URL as string | undefined)?.replace(/\/$/, "") || "/api";

export type FieldErrors = Record<string, string[] | undefined>;

export class ApiError extends Error {
  constructor(
    public status: number,
    public code: string,
    message: string,
    public details?: unknown,
  ) {
    super(message);
  }
  get fieldErrors(): FieldErrors {
    const d = this.details as { fieldErrors?: FieldErrors } | undefined;
    return d?.fieldErrors ?? {};
  }
}

type Query = Record<string, string | number | boolean | null | undefined>;
interface Options {
  query?: Query;
  body?: unknown;
  form?: FormData;
  signal?: AbortSignal;
}

export const qs = (query?: Query) => {
  if (!query) return "";
  const p = new URLSearchParams();
  for (const [k, v] of Object.entries(query)) if (v !== undefined && v !== null && v !== "") p.set(k, String(v));
  const s = p.toString();
  return s ? `?${s}` : "";
};

let refreshing: Promise<boolean> | null = null;
function refreshSession(): Promise<boolean> {
  refreshing ??= fetch(`${BASE}/auth/refresh`, {
    method: "POST",
    credentials: "include",
    headers: { "X-Requested-With": "finlog" },
  })
    .then((r) => r.ok)
    .catch(() => false)
    .finally(() => setTimeout(() => (refreshing = null), 0));
  return refreshing;
}

const NO_REFRESH_PATHS = new Set(["/auth/login", "/auth/register", "/auth/refresh", "/auth/logout"]);

async function raw(method: string, path: string, opts: Options = {}, retried = false): Promise<Response> {
  const headers: Record<string, string> = { "X-Requested-With": "finlog", Accept: "application/json" };
  let body: BodyInit | undefined;
  if (opts.form) body = opts.form;
  else if (opts.body !== undefined) {
    headers["Content-Type"] = "application/json";
    body = JSON.stringify(opts.body);
  }
  const res = await fetch(`${BASE}${path}${qs(opts.query)}`, { method, headers, body, credentials: "include", signal: opts.signal });

  if (res.status === 401 && !retried && !NO_REFRESH_PATHS.has(path)) {
    if (await refreshSession()) return raw(method, path, opts, true);
    window.dispatchEvent(new Event("finlog:logged-out"));
  }
  if (!res.ok) {
    let payload: { error?: { code?: string; message?: string; details?: unknown } } = {};
    try {
      payload = await res.json();
    } catch {
      /* non-JSON error */
    }
    throw new ApiError(res.status, payload.error?.code ?? "HTTP_ERROR", payload.error?.message ?? res.statusText, payload.error?.details);
  }
  return res;
}

async function json<T>(method: string, path: string, opts?: Options): Promise<T> {
  const res = await raw(method, path, opts);
  if (res.status === 204) return undefined as T;
  return res.json() as Promise<T>;
}

export const api = {
  get: <T>(path: string, query?: Query, signal?: AbortSignal) => json<T>("GET", path, { query, signal }),
  post: <T>(path: string, body?: unknown) => json<T>("POST", path, { body }),
  put: <T>(path: string, body?: unknown) => json<T>("PUT", path, { body }),
  del: <T = void>(path: string, body?: unknown) => json<T>("DELETE", path, { body }),
  upload: <T>(path: string, form: FormData) => json<T>("POST", path, { form }),

  /** Download a file (export, attachment) with auth and save it. */
  async download(path: string, query?: Query, fallbackName = "download") {
    const res = await raw("GET", path, { query });
    const cd = res.headers.get("Content-Disposition") ?? "";
    const match = /filename\*=UTF-8''([^;]+)|filename="?([^";]+)"?/i.exec(cd);
    const name = match ? decodeURIComponent(match[1] ?? match[2]) : fallbackName;
    const url = URL.createObjectURL(await res.blob());
    const a = Object.assign(document.createElement("a"), { href: url, download: name });
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 10_000);
  },

  /** Authenticated blob URL (for previewing image/PDF attachments). */
  async blobUrl(path: string, query?: Query) {
    const res = await raw("GET", path, { query });
    return URL.createObjectURL(await res.blob());
  },
};

export const errorMessage = (err: unknown) =>
  err instanceof ApiError ? err.message : err instanceof Error ? err.message : "Something went wrong";
