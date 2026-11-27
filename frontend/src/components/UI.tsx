import { useEffect, useRef, useState } from "react";
import type { ReactNode, FormEvent } from "react";
import {
  X,
  ChevronRight,
  ChevronLeft,
  ArrowUpRight,
  LoaderCircle,
  Search,
  Inbox,
  AlertCircle,
  PawPrint,
} from "lucide-react";
import { Link } from "react-router-dom";

export function usePages<T>(
  rows: T[] | null | undefined,
  filterKey: string,
  pageSize = 24,
) {
  const [requestedPage, setPage] = useState(1);
  useEffect(() => setPage(1), [filterKey]);
  const lastPage = Math.max(1, Math.ceil((rows?.length ?? 0) / pageSize));
  const page = Math.min(requestedPage, lastPage);
  const firstRow = (page - 1) * pageSize;
  return {
    items: rows?.slice(firstRow, firstRow + pageSize) || [],
    page,
    lastPage,
    setPage,
  };
}

export function PageControls({
  page,
  lastPage,
  setPage,
}: {
  page: number;
  lastPage: number;
  setPage: (page: number) => void;
}) {
  if (lastPage <= 1) return null;
  return (
    <nav className="pagination" aria-label="Pagination">
      <button
        type="button"
        className="btn secondary small"
        disabled={page === 1}
        onClick={() => setPage(page - 1)}
      >
        <ChevronLeft size={15} /> Sebelumnya
      </button>
      <span aria-live="polite">
        Halaman {page} dari {lastPage}
      </span>
      <button
        type="button"
        className="btn secondary small"
        disabled={page === lastPage}
        onClick={() => setPage(page + 1)}
      >
        Berikutnya <ChevronRight size={15} />
      </button>
    </nav>
  );
}

export function PageTitle({
  eyebrow,
  title,
  description,
  action,
}: {
  eyebrow?: string;
  title: string;
  description?: string;
  action?: ReactNode;
}) {
  return (
    <div className="page-title">
      <div>
        {eyebrow && <div className="eyebrow">{eyebrow}</div>}
        <h1>{title}</h1>
        {description && <p>{description}</p>}
      </div>
      {action}
    </div>
  );
}
export const labels: Record<string, string> = {
  draft: "Checkout",
  pending_confirmation: "Menunggu persetujuan",
  awaiting_payment: "Menunggu pembayaran",
  confirmed: "Terkonfirmasi",
  checked_in: "Sudah check-in",
  in_progress: "Dalam pemeriksaan",
  completed: "Selesai",
  checked_out: "Selesai menginap",
  cancelled: "Dibatalkan",
  rejected: "Ditolak",
  no_show: "Tidak hadir",
  expired: "Kedaluwarsa",
  paid: "Lunas",
  unpaid: "Belum dibayar",
  pending: "Menunggu",
  failed: "Gagal",
  refunded: "Dikembalikan",
  partially_refunded: "Refund sebagian",
  verified: "Terverifikasi",
  suspended: "Ditangguhkan",
  active: "Aktif",
  inactive: "Nonaktif",
  open: "Terbuka",
  resolved: "Selesai",
  customer: "Pemilik hewan",
  provider: "Pengelola penyedia",
  doctor: "Dokter hewan",
  staff: "Staf penyedia",
  admin: "Admin platform",
  super_admin: "Super admin",
};
export function Badge({ status }: { status: string }) {
  return (
    <span className={"badge badge-" + status}>{labels[status] || status}</span>
  );
}
export function Panel({
  title,
  sub,
  action,
  children,
  className = "",
}: {
  title?: string;
  sub?: string;
  action?: ReactNode;
  children: ReactNode;
  className?: string;
}) {
  return (
    <section className={"panel " + className}>
      {title && (
        <div className="panel-heading">
          <div>
            <h2>{title}</h2>
            {sub && <p>{sub}</p>}
          </div>
          {action}
        </div>
      )}
      {children}
    </section>
  );
}
export function Empty({
  title = "Belum ada data",
  text = "Data akan muncul di sini saat tersedia.",
  action,
}: {
  title?: string;
  text?: string;
  action?: ReactNode;
}) {
  return (
    <div className="empty">
      <span>
        <Inbox size={26} />
      </span>
      <h3>{title}</h3>
      <p>{text}</p>
      {action}
    </div>
  );
}
export function Loading() {
  return (
    <div className="loading">
      <LoaderCircle size={24} className="spin" /> Memuat data PetCare…
    </div>
  );
}
export function ErrorState({
  error,
  retry,
}: {
  error: string;
  retry?: () => void;
}) {
  return (
    <div className="error-state" role="alert">
      <AlertCircle />
      <div>
        <strong>Data belum dapat dimuat</strong>
        <p>{error}</p>
      </div>
      {retry && (
        <button className="btn secondary" onClick={retry}>
          Coba lagi
        </button>
      )}
    </div>
  );
}
export function Modal({
  title,
  children,
  onClose,
  wide = false,
}: {
  title: string;
  children: ReactNode;
  onClose: () => void;
  wide?: boolean;
}) {
  const ref = useRef<HTMLDivElement>(null);
  useEffect(() => {
    const previous = document.activeElement as HTMLElement;
    const node = ref.current;
    node?.querySelector<HTMLElement>("input,select,textarea,button")?.focus();
    const fn = (e: KeyboardEvent) => {
      if (e.key === "Escape") onClose();
      if (e.key === "Tab") {
        const list = node?.querySelectorAll<HTMLElement>(
          "button,input,select,textarea,a[href]",
        );
        if (!list?.length) return;
        const first = list[0],
          last = list[list.length - 1];
        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        }
      }
    };
    document.addEventListener("keydown", fn);
    document.body.style.overflow = "hidden";
    return () => {
      document.removeEventListener("keydown", fn);
      document.body.style.overflow = "";
      previous?.focus();
    };
  }, [onClose]);
  return (
    <div
      className="modal-backdrop"
      onMouseDown={(e) => {
        if (e.target === e.currentTarget) onClose();
      }}
    >
      <div
        ref={ref}
        role="dialog"
        aria-modal="true"
        aria-label={title}
        className={"modal " + (wide ? "wide" : "")}
      >
        <div className="modal-header">
          <h2>{title}</h2>
          <button aria-label="Tutup" className="icon-btn" onClick={onClose}>
            <X size={20} />
          </button>
        </div>
        {children}
      </div>
    </div>
  );
}
export type Field = {
  name: string;
  label: string;
  type?: string;
  required?: boolean;
  options?: { label: string; value: string | number }[];
  placeholder?: string;
  min?: number | string;
  max?: number | string;
  step?: number | string;
  help?: string;
  wide?: boolean;
};
export function DataForm({
  fields,
  initial = {},
  onSubmit,
  submit = "Simpan",
  children,
}: {
  fields: Field[];
  initial?: Record<string, any>;
  onSubmit: (d: Record<string, any>) => Promise<void>;
  submit?: string;
  children?: ReactNode;
}) {
  const [busy, setBusy] = useState(false),
    [error, setError] = useState("");
  const [values, setValues] = useState(initial);
  async function send(e: FormEvent) {
    e.preventDefault();
    setBusy(true);
    setError("");
    try {
      await onSubmit(values);
    } catch (e) {
      setError((e as Error).message);
    } finally {
      setBusy(false);
    }
  }
  return (
    <form onSubmit={send}>
      <div className="form-grid">
        {fields.map((f) => (
          <label
            className={
              "field " + (f.wide || f.type === "textarea" ? "full" : "")
            }
            key={f.name}
          >
            <span>
              {f.label}
              {f.required && <b> *</b>}
            </span>
            {f.type === "textarea" ? (
              <textarea
                required={f.required}
                maxLength={5000}
                value={values[f.name] ?? ""}
                onChange={(e) =>
                  setValues({ ...values, [f.name]: e.target.value })
                }
                placeholder={f.placeholder}
                rows={3}
              />
            ) : f.options ? (
              <select
                required={f.required}
                value={values[f.name] ?? ""}
                onChange={(e) =>
                  setValues({ ...values, [f.name]: e.target.value })
                }
              >
                <option value="">Pilih {f.label.toLowerCase()}</option>
                {f.options.map((o) => (
                  <option key={o.value} value={o.value}>
                    {o.label}
                  </option>
                ))}
              </select>
            ) : (
              <input
                required={f.required}
                type={f.type || "text"}
                value={values[f.name] ?? ""}
                min={f.min}
                max={f.max}
                step={f.step}
                maxLength={f.type === "password" ? 128 : 2000}
                onChange={(e) =>
                  setValues({ ...values, [f.name]: e.target.value })
                }
                placeholder={f.placeholder}
              />
            )}{" "}
            {f.help && <small>{f.help}</small>}
          </label>
        ))}
      </div>
      {children}
      {error && (
        <p role="alert" className="form-error">
          {error}
        </p>
      )}
      <div className="form-actions">
        <button disabled={busy} className="btn primary" type="submit">
          {busy ? <LoaderCircle size={17} className="spin" /> : null}
          {busy ? "Menyimpan…" : submit}
        </button>
      </div>
    </form>
  );
}
export function SearchInput({
  value,
  onChange,
  placeholder = "Cari…",
}: {
  value: string;
  onChange: (s: string) => void;
  placeholder?: string;
}) {
  return (
    <div className="search-input">
      <Search size={18} />
      <input
        value={value}
        onChange={(e) => onChange(e.target.value)}
        placeholder={placeholder}
        aria-label={placeholder}
      />
    </div>
  );
}
export function TextLink({
  to,
  children,
}: {
  to: string;
  children: ReactNode;
}) {
  return (
    <Link className="text-link" to={to}>
      {children}
      <ChevronRight size={16} />
    </Link>
  );
}
export function Stat({
  label,
  value,
  icon,
  detail,
  color = "green",
}: {
  label: string;
  value: ReactNode;
  icon: ReactNode;
  detail?: string;
  color?: string;
}) {
  return (
    <div className="stat">
      <div className="stat-top">
        <span>{label}</span>
        <span className={"stat-icon " + color}>{icon}</span>
      </div>
      <strong>{value}</strong>
      <div className="stat-detail">
        <ArrowUpRight size={14} />
        {detail || "Terhubung dengan data terbaru"}
      </div>
    </div>
  );
}
export function PetImage({
  src,
  name,
  className = "",
}: {
  src?: string;
  name: string;
  className?: string;
}) {
  const [failed, setFailed] = useState(false);
  return src && !failed ? (
    <img
      className={className}
      src={src}
      alt={name}
      onError={() => setFailed(true)}
    />
  ) : (
    <span className={"image-fallback " + className}>
      <PawPrint />
    </span>
  );
}
