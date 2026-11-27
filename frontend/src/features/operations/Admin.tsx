import { useState } from "react";
import { Link, useParams } from "react-router-dom";
import {
  Download,
  Wallet,
  CalendarDays,
  ArrowUpRight,
  Building2,
  Edit3,
  ShieldCheck,
  FileText,
  Users,
  TrendingUp,
  Hotel,
  Search,
} from "lucide-react";
import {
  ResponsiveContainer,
  AreaChart,
  Area,
  CartesianGrid,
  XAxis,
  YAxis,
  Tooltip,
  BarChart,
  Bar,
} from "recharts";
import { api, money, dateLabel, csv, downloadFile, serviceDay } from "../../lib/api";
import { useApp, useQuery } from "../../lib/context";
import type { Provider, Resource } from "../../lib/types";
import {
  PageTitle,
  PageControls,
  Panel,
  Stat,
  Loading,
  ErrorState,
  Empty,
  SearchInput,
  Badge,
  Modal,
  DataForm,
  labels,
  usePages,
} from "../../components/UI";
import type { Field } from "../../components/UI";
export function TransactionsPage() {
  const { data, error, loading, reload } = useQuery<any>("dashboard");
  const [q, setQ] = useState(""),
    [status, setStatus] = useState("");
  const rows = data?.payments.filter(
    (p: Resource) =>
      (p.code + " " + p.reference + " " + p.provider_name)
        .toLowerCase()
        .includes(q.toLowerCase()) &&
      (!status || p.status === status),
  );
  const pages = usePages<Resource>(rows, q + "|" + status);
  return (
    <>
      <PageTitle
        eyebrow="TRANSAKSI & PEMBAYARAN"
        title="Setiap transaksi, tercatat jelas."
        description="Pembayaran berhasil, transaksi tertunda, dan pengembalian dana."
        action={
          <button
            className="btn secondary"
            onClick={() =>
              csv(
                rows?.map((p: Resource) => ({
                  Referensi: p.reference,
                  Booking: p.code,
                  Penyedia: p.provider_name,
                  Nominal: p.amount,
                  Refund: p.refunded_amount,
                  Status: p.status,
                  Metode: p.method,
                  Tanggal: p.paid_at,
                })) || [],
                "petcare-transaksi.csv",
              )
            }
          >
            <Download size={16} />
            Ekspor CSV
          </button>
        }
      />
      {loading ? (
        <Loading />
      ) : error ? (
        <ErrorState error={error} retry={reload} />
      ) : (
        <>
          <div className="stats-grid three">
            <Stat
              label="Pembayaran bersih"
              value={money(data.stats.revenue)}
              icon={<Wallet size={20} />}
              detail="Pembayaran berhasil dikurangi refund"
            />
            <Stat
              label="Total pengembalian dana"
              value={money(data.stats.refunds)}
              icon={<TrendingUp size={20} />}
              color="orange"
              detail="Refund yang telah dicatat"
            />
            <Stat
              label="Pembayaran tertunda"
              value={data.stats.pending_payments}
              icon={<CalendarDays size={20} />}
              color="blue"
              detail="Belum dibayar / dalam proses"
            />
          </div>
          <Panel>
            <div className="list-toolbar">
              <SearchInput
                value={q}
                onChange={setQ}
                placeholder="Cari kode atau referensi pembayaran…"
              />
              <select
                aria-label="Status pembayaran"
                value={status}
                onChange={(e) => setStatus(e.target.value)}
              >
                <option value="">Semua status</option>
                {[
                  "unpaid",
                  "pending",
                  "paid",
                  "expired",
                  "failed",
                  "partially_refunded",
                  "refunded",
                ].map((s) => (
                  <option key={s} value={s}>
                    {labels[s]}
                  </option>
                ))}
              </select>
            </div>
            <div className="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Transaksi</th>
                    <th>Penyedia / Hewan</th>
                    <th>Nominal</th>
                    <th>Metode</th>
                    <th>Status</th>
                    <th>Refund</th>
                    <th />
                  </tr>
                </thead>
                <tbody>
                  {pages.items.map((p) => (
                    <tr key={p.id}>
                      <td>
                        <strong>{p.reference}</strong>
                        <small>{p.code}</small>
                      </td>
                      <td>
                        {p.provider_name}
                        <small>{p.pet_name}</small>
                      </td>
                      <td>{money(p.amount)}</td>
                      <td>
                        <span className="mini-label">{p.method}</span>
                      </td>
                      <td>
                        <Badge status={p.status} />
                      </td>
                      <td>{money(p.refunded_amount)}</td>
                      <td>
                        <Link
                          className="text-link"
                          to={"/bookings/" + p.booking_id}
                        >
                          Detail
                          <ArrowUpRight size={14} />
                        </Link>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
            <PageControls {...pages} />
            {!rows?.length && (
              <Empty
                title="Transaksi tidak ditemukan"
                text="Ubah pencarian atau filter status."
              />
            )}
          </Panel>
          <p className="info-note">
            Rekonsiliasi dapat dilakukan dengan ekspor CSV dan referensi
            pembayaran. Pembayaran gateway memerlukan adapter provider yang
            dipilih; mode demo memakai simulasi dan pencatatan manual.
          </p>
        </>
      )}
    </>
  );
}
export function ReportsPage() {
  const [filters, setFilters] = useState({
    from: "",
    to: "",
    provider_id: "",
    kind: "",
    status: "",
  });
  const params = new URLSearchParams(
    Object.entries(filters).filter(([, v]) => v),
  );
  const { data, error, loading, reload } = useQuery<any>("dashboard?" + params);
  const { data: providers } = useQuery<Provider[]>("my-providers");
  return (
    <>
      <PageTitle
        eyebrow="LAPORAN OPERASIONAL"
        title="Kenali pola. Rawat lebih baik."
        description="Pantau pemesanan, pembayaran, dan penggunaan kapasitas berdasarkan tanggal layanan."
        action={
          <button
            className="btn secondary"
            onClick={() =>
              csv(
                data?.bookings.map((b: Resource) => ({
                  Kode: b.code,
                  Tanggal: serviceDay(b.start_at, b.snapshot.timezone),
                  Penyedia: b.provider_name,
                  Jenis: b.kind,
                  Layanan: b.snapshot.name,
                  Status: b.status,
                  NilaiBooking: b.total,
                  Pembayaran: b.payment_status,
                })) || [],
                "petcare-laporan.csv",
              )
            }
          >
            <Download size={16} />
            Ekspor laporan
          </button>
        }
      />
      <div className="report-filters">
        <label>
          Dari tanggal
          <input
            type="date"
            value={filters.from}
            onChange={(e) => setFilters({ ...filters, from: e.target.value })}
          />
        </label>
        <label>
          Sampai tanggal
          <input
            type="date"
            value={filters.to}
            onChange={(e) => setFilters({ ...filters, to: e.target.value })}
          />
        </label>
        <label>
          Penyedia
          <select
            value={filters.provider_id}
            onChange={(e) =>
              setFilters({ ...filters, provider_id: e.target.value })
            }
          >
            <option value="">Semua penyedia</option>
            {providers?.map((p) => (
              <option value={p.id} key={p.id}>
                {p.name}
              </option>
            ))}
          </select>
        </label>
        <label>
          Jenis layanan
          <select
            value={filters.kind}
            onChange={(e) => setFilters({ ...filters, kind: e.target.value })}
          >
            <option value="">Semua layanan</option>
            <option value="clinic">Klinik</option>
            <option value="hotel">Pet hotel</option>
          </select>
        </label>
        <label>
          Status
          <select
            value={filters.status}
            onChange={(e) => setFilters({ ...filters, status: e.target.value })}
          >
            <option value="">Semua status</option>
            {[
              "confirmed",
              "completed",
              "checked_out",
              "cancelled",
              "no_show",
              "awaiting_payment",
            ].map((s) => (
              <option key={s} value={s}>
                {labels[s]}
              </option>
            ))}
          </select>
        </label>
      </div>
      {loading ? (
        <Loading />
      ) : error ? (
        <ErrorState error={error} retry={reload} />
      ) : (
        <>
          <div className="stats-grid">
            <Stat
              label="Total pemesanan"
              value={data.stats.bookings}
              icon={<CalendarDays size={20} />}
              detail="Dalam periode layanan terpilih"
            />
            <Stat
              label="Nilai booking"
              value={money(data.stats.booking_value)}
              icon={<Wallet size={20} />}
              color="blue"
              detail="Total semua status pemesanan"
            />
            <Stat
              label="Pembayaran bersih"
              value={money(data.stats.revenue)}
              icon={<TrendingUp size={20} />}
              detail="Pembayaran berhasil dikurangi refund"
            />
            <Stat
              label="Rasio pembatalan"
              value={
                data.stats.bookings
                  ? Math.round(
                      (data.stats.cancelled / data.stats.bookings) * 100,
                    ) + "%"
                  : "0%"
              }
              icon={<CalendarDays size={20} />}
              color="orange"
              detail={`${data.stats.no_show} ketidakhadiran tercatat`}
            />
          </div>
          <div className="two-columns">
            <Panel title="Tren pembayaran bersih">
              <ResponsiveContainer width="100%" height={280}>
                <AreaChart data={data.trend}>
                  <CartesianGrid strokeDasharray="3 3" vertical={false} />
                  <XAxis
                    dataKey="date"
                    tickFormatter={(d) => d.slice(5)}
                    tick={{ fontSize: 10 }}
                  />
                  <YAxis
                    tickFormatter={(v) => Number(v) / 1000 + "k"}
                    tick={{ fontSize: 10 }}
                  />
                  <Tooltip formatter={(v: any) => money(v)} />
                  <Area
                    dataKey="revenue"
                    name="Pembayaran bersih"
                    stroke="#268873"
                    fill="#e3f2eb"
                    strokeWidth={2}
                  />
                </AreaChart>
              </ResponsiveContainer>
            </Panel>
            <Panel title="Layanan paling banyak dipesan">
              <ResponsiveContainer width="100%" height={280}>
                <BarChart
                  data={Object.entries(data.popular)
                    .slice(0, 6)
                    .map(([name, count]) => ({ name, count }))}
                  layout="vertical"
                >
                  <CartesianGrid horizontal={false} strokeDasharray="3 3" />
                  <XAxis type="number" />
                  <YAxis
                    dataKey="name"
                    type="category"
                    width={110}
                    tick={{ fontSize: 11 }}
                  />
                  <Tooltip />
                  <Bar
                    dataKey="count"
                    name="Pemesanan"
                    fill="#82b9a5"
                    radius={[0, 4, 4, 0]}
                  />
                </BarChart>
              </ResponsiveContainer>
            </Panel>
          </div>
          <Panel title="Distribusi status">
            <div className="status-summary">
              {Object.entries(data.status).map(([key, value]) => (
                <div key={key}>
                  <Badge status={key} />
                  <strong>{String(value)}</strong>
                </div>
              ))}
            </div>
          </Panel>
          <Panel
            title="Kapasitas pet hotel · 7 malam ke depan"
            sub="Kapasitas tersedia per malam; angka di bawah ini selalu memakai tujuh malam terkini."
          >
            {data.occupancy.length ? (
              data.occupancy.map((k: Resource, i: number) => (
                <div className="capacity-row" key={i}>
                  <strong>
                    {k.provider} · {k.name}
                  </strong>
                  <div className="room-calendar">
                    {k.calendar.map((c: Resource) => (
                      <span key={c.date}>
                        {dateLabel(c.date, { day: "numeric", month: "short" })}
                        <strong>{c.available} tersedia</strong>
                      </span>
                    ))}
                  </div>
                </div>
              ))
            ) : (
              <Empty
                title="Belum ada inventaris hotel"
                text="Tambahkan tipe kandang pada profil penyedia."
              />
            )}
          </Panel>
          <p className="info-note">
            Nilai booking mencakup semua status. Pembayaran bersih = pembayaran
            berhasil − refund. Angka ini belum memperhitungkan biaya
            operasional, settlement, atau komisi platform.
          </p>
        </>
      )}
    </>
  );
}
export function AdminPage() {
  const { section } = useParams();
  const { user, toast } = useApp();
  const [q, setQ] = useState(""),
    [modal, setModal] = useState<{ type: string; row: Resource } | null>(null);
  const isAdmin = ["admin", "super_admin"].includes(user?.role || "");
  const path =
    section === "users"
      ? "admin/users"
      : section === "providers"
        ? "my-providers"
        : section === "audit"
          ? "admin/audit"
          : section === "settings"
            ? "admin/settings"
            : null;
  const { data, error, loading, reload } = useQuery<any>(isAdmin ? path : null);
  const rows: Resource[] = Array.isArray(data)
    ? data.filter((r) =>
        JSON.stringify(r).toLowerCase().includes(q.toLowerCase()),
      )
    : [];
  const pages = usePages(rows, section + "|" + q, section === "providers" ? 12 : 24);
  if (!isAdmin)
    return <ErrorState error="Halaman ini memerlukan akses administrator." />;
  if (loading) return <Loading />;
  if (error) return <ErrorState error={error} retry={reload} />;
  const titles: Record<string, string> = {
    users: "Pengguna dan akses platform.",
    providers: "Kepercayaan dimulai dari verifikasi.",
    audit: "Setiap tindakan punya jejak.",
    settings: "Atur pengalaman PetCare.",
  };
  return (
    <>
      <PageTitle
        eyebrow="ADMINISTRASI PLATFORM"
        title={titles[section || ""] || "Administrasi"}
        description="Tindakan sensitif memiliki pemeriksaan hak akses dan catatan audit."
      />
      {section !== "settings" && (
        <div className="list-toolbar">
          <SearchInput
            value={q}
            onChange={setQ}
            placeholder={
              section === "audit"
                ? "Cari tindakan, entitas, atau pelaku…"
                : "Cari nama, email, kota, atau status…"
            }
          />
          <span>{rows.length} data ditemukan</span>
        </div>
      )}
      {section === "users" && (
        <Panel>
          <div className="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Pengguna</th>
                  <th>Email / telepon</th>
                  <th>Peran</th>
                  <th>Status</th>
                  <th>Verifikasi</th>
                  <th />
                </tr>
              </thead>
              <tbody>
                {pages.items.map((r) => (
                  <tr key={r.id}>
                    <td>
                      <strong>{r.name}</strong>
                      <small>#{r.id}</small>
                    </td>
                    <td>
                      {r.email}
                      <small>{r.phone}</small>
                    </td>
                    <td>{labels[r.role]}</td>
                    <td>
                      <Badge status={r.status} />
                    </td>
                    <td>
                      {r.verified_at ? (
                        <span className="verified-text">
                          <ShieldCheck size={14} />
                          Terverifikasi
                        </span>
                      ) : (
                        "Belum verifikasi"
                      )}
                    </td>
                    <td>
                      {r.id != user?.id && r.role !== "super_admin" && (
                        <button
                          className="btn secondary small"
                          onClick={() => setModal({ type: "user", row: r })}
                        >
                          Kelola
                          <Edit3 size={13} />
                        </button>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <PageControls {...pages} />
        </Panel>
      )}
      {section === "providers" && (
        <div className="admin-provider-grid">
          {pages.items.map((r) => (
            <Panel key={r.id}>
              <div className="admin-provider-heading">
                <span className="service-symbol mint">
                  <Building2 />
                </span>
                <Badge status={r.status} />
              </div>
              <h2>{r.name}</h2>
              <p className="muted">
                {r.city} · {r.type}
              </p>
              <p className="body-copy">{r.address}</p>
              <div className="button-group">
                <button
                  className="btn primary small"
                  onClick={() => setModal({ type: "provider", row: r })}
                >
                  Tinjau verifikasi
                  <ShieldCheck size={14} />
                </button>
                <button
                  className="btn secondary small"
                  onClick={() => setModal({ type: "files", row: r })}
                >
                  <FileText size={14} />
                  Dokumen
                </button>
              </div>
            </Panel>
          ))}
        </div>
      )}
      {section === "providers" && <PageControls {...pages} />}
      {section === "audit" && (
        <Panel>
          <div className="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Waktu</th>
                  <th>Pelaku</th>
                  <th>Tindakan</th>
                  <th>Entitas</th>
                  <th />
                </tr>
              </thead>
              <tbody>
                {pages.items.map((r) => (
                  <tr key={r.id}>
                    <td>
                      {dateLabel(r.created_at, {
                        day: "numeric",
                        month: "short",
                        hour: "2-digit",
                        minute: "2-digit",
                      })}
                    </td>
                    <td>{r.actor || "Sistem / seeder"}</td>
                    <td>
                      <code>{r.action}</code>
                    </td>
                    <td>
                      {r.entity_type} #{r.entity_id}
                    </td>
                    <td>
                      <button
                        className="text-button"
                        onClick={() => setModal({ type: "audit", row: r })}
                      >
                        Lihat perubahan
                        <ArrowUpRight size={13} />
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <PageControls {...pages} />
          <p className="info-note">
            Audit tidak dapat diubah melalui API.
          </p>
        </Panel>
      )}
      {section === "settings" && data && (
        <Panel
          title="Konfigurasi platform"
          sub="Parameter sensitif hanya dapat diubah Super Admin."
        >
          {user?.role === "super_admin" ? (
            <DataForm
              initial={{
                ...data,
                categories: (data.categories || []).join(", "),
              }}
              fields={[
                {
                  name: "hold_minutes",
                  label: "Batas hold checkout (menit)",
                  type: "number",
                  required: true,
                  min: 5,
                  max: 60,
                },
                {
                  name: "reminder_days",
                  label: "Pengingat vaksin (hari sebelumnya)",
                  type: "number",
                  required: true,
                  min: 1,
                  max: 30,
                },
                { name: "banner", label: "Pesan platform", wide: true },
                {
                  name: "categories",
                  label: "Master kategori hewan (koma)",
                  wide: true,
                },
                {
                  name: "privacy",
                  label: "Kebijakan privasi",
                  type: "textarea",
                },
                { name: "terms", label: "Ketentuan layanan", type: "textarea" },
                { name: "help", label: "Informasi bantuan", type: "textarea" },
              ]}
              onSubmit={async (d) => {
                await api("admin/settings", "PATCH", {
                  ...d,
                  categories: String(d.categories)
                    .split(",")
                    .map((s) => s.trim()),
                });
                toast("Konfigurasi diperbarui.");
                reload();
              }}
            />
          ) : (
            <div className="settings-readonly">
              {Object.entries(data).map(([k, v]) => (
                <div key={k}>
                  <strong>{k}</strong>
                  <p>{Array.isArray(v) ? v.join(", ") : String(v)}</p>
                </div>
              ))}
            </div>
          )}
        </Panel>
      )}
      {modal && (
        <Modal
          wide={modal.type === "audit"}
          title={
            modal.type === "user"
              ? "Kelola akun pengguna"
              : modal.type === "provider"
                ? "Tinjau penyedia"
                : modal.type === "files"
                  ? "Dokumen penyedia"
                  : "Detail jejak audit"
          }
          onClose={() => setModal(null)}
        >
          {modal.type === "files" ? (
            <ProviderFiles provider={modal.row.id} />
          ) : modal.type === "audit" ? (
            <div className="audit-detail">
              <strong>{modal.row.action}</strong>
              <h3>Sebelum</h3>
              <pre>{JSON.stringify(modal.row.before_data, null, 2) || "—"}</pre>
              <h3>Sesudah</h3>
              <pre>{JSON.stringify(modal.row.after_data, null, 2) || "—"}</pre>
            </div>
          ) : (
            <>
              <p className="modal-intro">
                {modal.row.name}
                {modal.type === "provider" && " · " + modal.row.address}
              </p>
              <DataForm
                initial={modal.row}
                fields={
                  modal.type === "provider"
                    ? [
                        {
                          name: "status",
                          label: "Status verifikasi",
                          required: true,
                          options: [
                            "verified",
                            "pending",
                            "rejected",
                            "suspended",
                          ].map((s) => ({ label: labels[s], value: s })),
                        },
                        {
                          name: "reason",
                          label: "Catatan tinjauan / alasan",
                          type: "textarea",
                          required: true,
                        },
                      ]
                    : [
                        {
                          name: "status",
                          label: "Status akun",
                          required: true,
                          options: [
                            { label: "Aktif", value: "active" },
                            { label: "Nonaktif", value: "inactive" },
                          ],
                        },
                        ...(user?.role === "super_admin"
                          ? [
                              {
                                name: "role",
                                label: "Peran",
                                required: true,
                                options: [
                                  "customer",
                                  "provider",
                                  "doctor",
                                  "staff",
                                  "admin",
                                ].map((s) => ({ label: labels[s], value: s })),
                              },
                            ]
                          : []),
                        {
                          name: "reason",
                          label: "Alasan perubahan",
                          required: true,
                          type: "textarea",
                        },
                      ]
                }
                onSubmit={async (d) => {
                  const payload =
                    modal.type === "user"
                      ? {
                          status: d.status,
                          reason: d.reason,
                          ...(user?.role === "super_admin"
                            ? { role: d.role }
                            : {}),
                        }
                      : { status: d.status, reason: d.reason };
                  await api(
                    `admin/${modal.type === "user" ? "users" : "providers"}/${modal.row.id}`,
                    "PATCH",
                    payload,
                  );
                  toast("Perubahan berhasil disimpan.");
                  setModal(null);
                  reload();
                }}
              />
            </>
          )}
        </Modal>
      )}
    </>
  );
}
function ProviderFiles({ provider }: { provider: number }) {
  const { toast } = useApp();
  const { data, error, loading } = useQuery<Resource[]>(
    "files?provider_id=" + provider,
  );
  return loading ? (
    <Loading />
  ) : error ? (
    <ErrorState error={error} />
  ) : data?.length ? (
    <>
      {data.map((f) => (
        <button
          className="file-row"
          key={f.id}
          onClick={() =>
            downloadFile(f.id, f.filename).catch((e) => toast(e.message, true))
          }
        >
          <FileText />
          <div>
            <strong>{f.filename}</strong>
            <small>{Math.round(f.size / 1024)} KB</small>
          </div>
          <Download size={17} />
        </button>
      ))}
    </>
  ) : (
    <Empty
      title="Belum ada dokumen"
      text="Minta penyedia melengkapi dokumen sebelum memberikan persetujuan."
    />
  );
}
