import { useEffect, useMemo, useState } from "react";
import { Link, useParams, useSearchParams } from "react-router-dom";
import {
  CalendarDays,
  ArrowUpRight,
  MapPin,
  Clock,
  PawPrint,
  Wallet,
  ShieldCheck,
  Download,
  ChevronLeft,
  ChevronRight,
  Check,
  Stethoscope,
  Hotel,
  Activity,
  Syringe,
  Plus,
  FileText,
  Star,
  AlertCircle,
} from "lucide-react";
import { api, money, dateLabel, day, saveBlob, serviceDay } from "../../lib/api";
import { useApp, useQuery } from "../../lib/context";
import type { Booking, Provider, Resource } from "../../lib/types";
import {
  Badge,
  PageTitle,
  PageControls,
  Panel,
  Loading,
  ErrorState,
  Empty,
  SearchInput,
  Modal,
  DataForm,
  PetImage,
  labels,
  usePages,
} from "../../components/UI";
import type { Field } from "../../components/UI";
import { BookingModal } from "../providers/Providers";
export function BookingsPage() {
  const [params, setParams] = useSearchParams();
  const { user } = useApp();
  const { data, error, loading, reload } = useQuery<Booking[]>(
    "bookings?" + params,
  );
  const [q, setQ] = useState("");
  const rows = data?.filter((b) =>
    (b.code + " " + b.pet_name + " " + b.provider_name + " " + b.snapshot.name)
      .toLowerCase()
      .includes(q.toLowerCase()),
  );
  const pages = usePages(rows, params.toString() + "|" + q);
  function filter(key: string, value: string) {
    const next = new URLSearchParams(params);
    if (value) next.set(key, value);
    else next.delete(key);
    setParams(next);
  }
  return (
    <>
      <PageTitle
        eyebrow="SEMUA RENCANA, SATU TEMPAT"
        title={
          user?.role === "customer"
            ? "Perawatan yang sudah direncanakan."
            : "Kelola setiap kunjungan."
        }
        description="Pantau konsultasi, penitipan, dan status pembayaran secara langsung."
        action={
          user?.role === "customer" && (
            <Link className="btn primary" to="/providers">
              <Plus size={17} />
              Pemesanan baru
            </Link>
          )
        }
      />
      <div className="list-toolbar">
        <SearchInput
          value={q}
          onChange={setQ}
          placeholder="Cari kode, hewan, atau layanan…"
        />
        <select
          aria-label="Jenis layanan"
          value={params.get("kind") || ""}
          onChange={(e) => filter("kind", e.target.value)}
        >
          <option value="">Semua layanan</option>
          <option value="clinic">Konsultasi klinik</option>
          <option value="hotel">Pet hotel</option>
        </select>
        <select
          aria-label="Status pemesanan"
          value={params.get("status") || ""}
          onChange={(e) => filter("status", e.target.value)}
        >
          <option value="">Semua status</option>
          {[
            "draft",
            "pending_confirmation",
            "awaiting_payment",
            "confirmed",
            "checked_in",
            "in_progress",
            "completed",
            "checked_out",
            "cancelled",
            "expired",
            "rejected",
            "no_show",
          ].map((s) => (
            <option key={s} value={s}>
              {labels[s]}
            </option>
          ))}
        </select>
      </div>
      {loading ? (
        <Loading />
      ) : error ? (
        <ErrorState error={error} retry={reload} />
      ) : rows?.length ? (
        <div className="booking-list">
          {pages.items.map((b) => (
            <Link className="booking-card" key={b.id} to={"/bookings/" + b.id}>
              <div className="booking-card-top">
                <span>
                  <span className={"kind-icon " + b.kind}>
                    {b.kind === "clinic" ? (
                      <Stethoscope size={15} />
                    ) : (
                      <Hotel size={15} />
                    )}
                  </span>
                  {b.kind === "clinic"
                    ? "Konsultasi Klinik"
                    : "Reservasi Pet Hotel"}
                  <small>{b.code}</small>
                </span>
                <Badge status={b.status} />
              </div>
              <div className="booking-card-main">
                <PetImage src={b.pet_image} name={b.pet_name} />
                <div>
                  <h2>{b.snapshot.name}</h2>
                  <p>
                    <MapPin size={14} />
                    {b.provider_name}
                  </p>
                  <div>
                    <span>
                      <PawPrint size={14} />
                      {b.pet_name}
                    </span>
                    <span>
                      <CalendarDays size={14} />
                      {dateLabel(b.start_at, undefined, b.snapshot.timezone)}
                      {b.kind === "hotel"
                        ? " — " +
                          dateLabel(b.end_at, { day: "numeric", month: "short" }, b.snapshot.timezone)
                        : ""}
                    </span>
                    {b.kind === "clinic" && (
                      <span>
                        <Clock size={14} />
                        {dateLabel(b.start_at, { hour: "2-digit", minute: "2-digit", timeZoneName: "short" }, b.snapshot.timezone)}
                      </span>
                    )}
                  </div>
                </div>
                <div className="booking-card-total">
                  <strong>{money(b.total)}</strong>
                  <Badge status={b.payment_status} />
                  <span>
                    Lihat detail
                    <ArrowUpRight size={15} />
                  </span>
                </div>
              </div>
            </Link>
          ))}
        </div>
      ) : (
        <Empty
          title="Belum ada pemesanan yang sesuai"
          text="Ubah filter atau mulai pemesanan layanan baru."
          action={
            <Link className="btn secondary" to="/providers">
              Jelajahi layanan
            </Link>
          }
        />
      )}
      {!loading && !error && <PageControls {...pages} />}
    </>
  );
}
export function BookingDetail() {
  const { id } = useParams();
  const {
    data: b,
    error,
    loading,
    reload,
  } = useQuery<Booking>("bookings/" + id);
  const { user, toast, refresh } = useApp();
  const [action, setAction] = useState<string | null>(null),
    [busy, setBusy] = useState(false),
    [consent, setConsent] = useState(false),
    [reschedule, setReschedule] = useState(false);
  const [remaining, setRemaining] = useState("");
  const { data: provider } = useQuery<Provider>(
    b ? "providers/" + b.provider_id : null,
  );
  useEffect(() => {
    if (!b?.hold_until) return;
    const f = () => {
      const seconds = Math.max(
        0,
        Math.floor(
          (new Date(b.hold_until.replace(" ", "T") + "Z").getTime() -
            Date.now()) /
            1000,
        ),
      );
      setRemaining(
        `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, "0")}`,
      );
    };
    f();
    const t = setInterval(f, 1000);
    return () => clearInterval(t);
  }, [b?.hold_until]);
  if (loading) return <Loading />;
  if (error || !b) return <ErrorState error={error} retry={reload} />;
  const customer = user?.role === "customer",
    admin = ["admin", "super_admin"].includes(user?.role || ""),
    doctor = user?.role === "doctor",
    manager = user?.role === "provider" || admin;
  async function perform(path: string, d: any) {
    await api(path, "POST", d);
    toast("Perubahan berhasil disimpan.");
    setAction(null);
    reload();
    refresh();
  }
  async function pay() {
    setBusy(true);
    try {
      await perform("payments/" + b!.payment.id + "/simulate", {});
    } catch (e) {
      toast((e as Error).message, true);
    } finally {
      setBusy(false);
    }
  }
  const transitionMap: Record<string, string[]> = {
    pending_confirmation: ["awaiting_payment", "rejected"],
    confirmed: ["checked_in", "no_show", "cancelled"],
    checked_in: b.kind === "hotel" ? ["checked_out"] : ["in_progress"],
    in_progress: ["completed"],
  };
  const transitions = (transitionMap[b.status] || []).filter(
    (s) => !doctor || ["in_progress", "completed"].includes(s),
  );
  const statusNames: Record<string, string> = {
    awaiting_payment: "Setujui pemesanan",
    checked_in: "Proses check-in",
    checked_out: "Proses check-out",
    in_progress: "Mulai pemeriksaan",
    completed: "Selesaikan konsultasi",
    no_show: "Tandai no-show",
    cancelled: "Batalkan pemesanan",
    rejected: "Tolak pemesanan",
  };
  const medicalFields: Field[] = [
    { name: "complaint", label: "Keluhan", required: true, type: "textarea" },
    {
      name: "findings",
      label: "Pemeriksaan & temuan",
      required: true,
      type: "textarea",
    },
    { name: "diagnosis", label: "Diagnosis", required: true, type: "textarea" },
    {
      name: "treatment",
      label: "Tindakan / resep",
      required: true,
      type: "textarea",
    },
    {
      name: "instructions",
      label: "Instruksi perawatan",
      required: true,
      type: "textarea",
    },
    { name: "follow_up", label: "Tanggal kontrol", type: "date" },
    {
      name: "visibility",
      label: "Visibilitas",
      required: true,
      options: [
        { label: "Dipublikasikan ke pemilik", value: "published" },
        { label: "Internal klinik", value: "internal" },
      ],
    },
    {
      name: "revision_of",
      label: "ID catatan sebelumnya (untuk addendum)",
      type: "number",
      min: 1,
    },
  ];
  const fields: Field[] =
    action === "charge"
      ? [
          {
            name: "amount",
            label: "Biaya tambahan (IDR)",
            type: "number",
            required: true,
            min: 1,
            step: 1,
          },
          {
            name: "reason",
            label: "Alasan / durasi overstay",
            type: "textarea",
            required: true,
          },
        ]
      : action?.startsWith("charge-paid-")
        ? [
            {
              name: "receipt",
              label: "Referensi pembayaran biaya tambahan",
              required: true,
            },
          ]
        : action === "medical"
          ? medicalFields
          : action === "vaccine"
            ? [
                { name: "vaccine_name", label: "Nama vaksin", required: true },
                { name: "batch", label: "Nomor batch" },
                {
                  name: "administered_at",
                  label: "Tanggal pemberian",
                  type: "date",
                  required: true,
                  max: day(),
                },
                {
                  name: "next_due_at",
                  label: "Jadwal berikutnya",
                  type: "date",
                  required: true,
                  min: day(),
                },
              ]
            : action === "refund"
              ? [
                  {
                    name: "amount",
                    label: "Nominal refund (IDR)",
                    type: "number",
                    required: true,
                    min: 1,
                    max:
                      Number(b.payment.amount) -
                      Number(b.payment.refunded_amount),
                  },
                  {
                    name: "reason",
                    label: "Alasan refund",
                    required: true,
                    type: "textarea",
                  },
                ]
              : action === "record_payment"
                ? [
                    {
                      name: "receipt",
                      label: "Referensi penerimaan kas / transfer",
                      required: true,
                    },
                  ]
                : action === "update"
                  ? [
                      {
                        name: "type",
                        label: "Jenis pembaruan",
                        required: true,
                        options: [
                          "Makan",
                          "Aktivitas",
                          "Kondisi",
                          "Barang bawaan",
                          "Catatan biaya",
                        ].map((x) => ({ label: x, value: x })),
                      },
                      {
                        name: "note",
                        label: "Kabar dan catatan",
                        type: "textarea",
                        required: true,
                      },
                    ]
                  : action === "review"
                    ? [
                        {
                          name: "rating",
                          label: "Penilaian",
                          required: true,
                          options: [5, 4, 3, 2, 1].map((x) => ({
                            label: "★".repeat(x),
                            value: x,
                          })),
                        },
                        {
                          name: "comment",
                          label: "Ceritakan pengalamanmu",
                          type: "textarea",
                          required: true,
                        },
                      ]
                    : action === "reply"
                      ? [
                          {
                            name: "reply",
                            label: "Balasan ulasan",
                            type: "textarea",
                            required: true,
                          },
                        ]
                      : action && ["checked_in", "checked_out"].includes(action)
                        ? [
                            {
                              name: "note",
                              label:
                                action === "checked_in"
                                  ? "Kondisi awal, barang bawaan, waktu kedatangan"
                                  : "Kondisi akhir, barang dikembalikan, waktu pengambilan",
                              type: "textarea",
                              required: true,
                            },
                          ]
                        : action && ["cancelled", "rejected"].includes(action)
                          ? [
                              {
                                name: "reason",
                                label: "Alasan",
                                required: true,
                                type: "textarea",
                              },
                            ]
                          : [];
  async function submitAction(d: Record<string, any>) {
    if (action === "charge") {
      await perform("bookings/" + id + "/charges", d);
      return;
    }
    if (action?.startsWith("charge-paid-")) {
      await api("charges/" + action.slice(12), "PATCH", {
        status: "paid",
        ...d,
      });
      toast("Pembayaran tambahan dicatat.");
      setAction(null);
      reload();
      return;
    }
    if (action === "medical" || action === "vaccine")
      await perform(action === "medical" ? "medical-records" : "vaccinations", {
        ...d,
        booking_id: b!.id,
      });
    else if (action === "refund")
      await perform("payments/" + b!.payment.id + "/refund", d);
    else if (action === "record_payment")
      await perform("payments/" + b!.payment.id + "/record", d);
    else if (action === "update")
      await perform("bookings/" + id + "/updates", d);
    else if (action === "review" || action === "reply")
      await perform("bookings/" + id + "/review", d);
    else await perform("bookings/" + id + "/status", { ...d, status: action });
  }
  function receipt() {
    const text = `PETCARE — BUKTI TRANSAKSI\n${b!.code}\nReferensi: ${b!.payment.reference}\nPenyedia: ${b!.provider.name}\nHewan: ${b!.pet.name}\nLayanan: ${b!.snapshot.name}\nTotal: ${money(b!.total)}\nStatus pembayaran: ${labels[b!.payment.status]}\nMetode: ${b!.payment.method}\nDibayar pada: ${b!.payment.paid_at ? dateLabel(b!.payment.paid_at) : "—"}\nRefund: ${money(b!.payment.refunded_amount)}\nData dari PetCare. Pembayaran simulasi bukan transaksi uang nyata.\n`;
    saveBlob(
      new Blob([text], { type: "text/plain;charset=utf-8" }),
      b!.code + "-transaksi.txt",
    );
  }
  return (
    <>
      <Link className="back-link" to="/bookings">
        ← Semua pemesanan
      </Link>
      <PageTitle
        eyebrow={b.code}
        title={b.snapshot.name}
        description={
          b.kind === "clinic"
            ? "Janji konsultasi untuk " + b.pet.name
            : "Tempat nyaman untuk " + b.pet.name
        }
        action={<Badge status={b.status} />}
      />
      {b.hold_until &&
        ["draft", "awaiting_payment", "pending_confirmation"].includes(
          b.status,
        ) && (
          <div className="hold-notice">
            <Clock size={20} />
            <div>
              <strong>
                {remaining === "0:00"
                  ? "Masa hold telah berakhir."
                  : "Slot ditahan sementara · " + remaining}
              </strong>
              <p>
                Selesaikan proses sebelum waktu habis. Ketersediaan akan
                diperiksa ulang.
              </p>
            </div>
          </div>
        )}
      <div className="detail-columns">
        <div>
          <Panel title="Detail layanan">
            <div className="booking-provider-info">
              <PetImage src={b.provider.image} name={b.provider.name} />
              <div>
                <h3>{b.provider.name}</h3>
                <p>
                  <MapPin size={14} />
                  {b.provider.address}
                </p>
                <Link className="text-link" to={"/providers/" + b.provider_id}>
                  Lihat penyedia <ArrowUpRight size={14} />
                </Link>
              </div>
            </div>
            <div className="detail-facts">
              <div>
                <CalendarDays />
                <span>
                  {b.kind === "hotel" ? "Check-in" : "Tanggal konsultasi"}
                  <strong>{dateLabel(b.start_at, undefined, b.snapshot.timezone)}</strong>
                </span>
              </div>
              <div>
                <Clock />
                <span>
                  {b.kind === "hotel" ? "Check-out" : "Waktu"}
                  <strong>
                    {b.kind === "hotel"
                      ? dateLabel(b.end_at, undefined, b.snapshot.timezone)
                      : dateLabel(b.start_at, { hour: "2-digit", minute: "2-digit", timeZoneName: "short" }, b.snapshot.timezone)}
                  </strong>
                </span>
              </div>
              <div>
                <PawPrint />
                <span>
                  Hewan peliharaan
                  <strong>
                    {b.pet.name} · {b.pet.breed}
                  </strong>
                </span>
              </div>
              <div>
                <Stethoscope />
                <span>
                  {b.kind === "clinic" ? "Dokter" : "Durasi menginap"}
                  <strong>
                    {b.snapshot.doctor ||
                      (b.kind === "hotel"
                        ? b.snapshot.quantity + " malam"
                        : "Sesuai penugasan")}
                  </strong>
                </span>
              </div>
            </div>
            {b.notes && (
              <div className="booking-notes">
                <strong>Catatan & kebutuhan khusus</strong>
                <p>{b.notes}</p>
              </div>
            )}
            {b.emergency_contact && (
              <p className="muted">Kontak darurat: {b.emergency_contact}</p>
            )}
          </Panel>
          {!customer && (
            <Panel title="Tindakan operasional">
              <div className="button-group wrap">
                {transitions.map((s) => (
                  <button
                    key={s}
                    className={
                      "btn " +
                      (["cancelled", "rejected", "no_show"].includes(s)
                        ? "secondary"
                        : "primary")
                    }
                    onClick={() => setAction(s)}
                  >
                    {statusNames[s]}
                  </button>
                ))}
                {b.kind === "hotel" && b.status === "checked_in" && !doctor && (
                  <button
                    className="btn secondary"
                    onClick={() => setAction("update")}
                  >
                    <Plus size={16} />
                    Kabar harian
                  </button>
                )}
                {b.kind === "clinic" &&
                  ["checked_in", "in_progress", "completed"].includes(
                    b.status,
                  ) && (
                    <>
                      {doctor && (
                        <button
                          className="btn secondary"
                          onClick={() => setAction("medical")}
                        >
                          <Activity size={16} />
                          Catatan / addendum
                        </button>
                      )}
                      {["doctor", "staff"].includes(user?.role || "") && (
                        <button
                          className="btn secondary"
                          onClick={() => setAction("vaccine")}
                        >
                          <Syringe size={16} />
                          Catat vaksin
                        </button>
                      )}
                    </>
                  )}
                {doctor &&
                  ["checked_in", "in_progress", "completed"].includes(
                    b.status,
                  ) && (
                    <label className="btn secondary">
                      Lampirkan hasil pemeriksaan
                      <input
                        type="file"
                        accept=".pdf,.png,.jpg,.jpeg"
                        className="clinical-upload"
                        onChange={async (e) => {
                          const f = e.target.files?.[0];
                          if (!f) return;
                          try {
                            const fd = new FormData();
                            fd.append("file", f);
                            fd.append("booking_id", String(b.id));
                            await api("files", "POST", fd);
                            toast(
                              "Lampiran pemeriksaan disimpan pada dokumen hewan.",
                            );
                          } catch (err) {
                            toast((err as Error).message, true);
                          }
                          e.target.value = "";
                        }}
                      />
                    </label>
                  )}
                <Link className="btn secondary" to={"/pets/" + b.pet.id}>
                  Riwayat kesehatan
                  <ArrowUpRight size={15} />
                </Link>
              </div>
            </Panel>
          )}
          {b.updates.length > 0 && (
            <Panel title="Kabar & catatan layanan">
              {b.updates.map((u: Resource) => (
                <div className="timeline-item" key={u.id}>
                  <span className="timeline-dot" />
                  <div>
                    <strong>{u.type}</strong>
                    <p>{u.note}</p>
                    <small>
                      {u.author} ·{" "}
                      {dateLabel(u.created_at, {
                        day: "numeric",
                        month: "short",
                        hour: "2-digit",
                        minute: "2-digit",
                      })}
                    </small>
                  </div>
                </div>
              ))}
            </Panel>
          )}
          <Panel title="Riwayat pemesanan">
            {b.history.map((h: Resource, i: number) => (
              <div className="timeline-item" key={i}>
                <span className="timeline-dot" />
                <div>
                  <strong>
                    {h.action.replace("booking.", "").replaceAll("_", " ")}
                  </strong>
                  <p>
                    {h.after_data?.reason ||
                      h.after_data?.note ||
                      (h.after_data?.status
                        ? labels[h.after_data.status]
                        : "Status tercatat di sistem")}
                  </p>
                  <small>
                    {dateLabel(h.created_at, {
                      day: "numeric",
                      month: "short",
                      hour: "2-digit",
                      minute: "2-digit",
                    })}{" "}
                    WIB
                  </small>
                </div>
              </div>
            ))}
          </Panel>
          {b.kind === "hotel" && (
            <Panel
              title="Biaya tambahan & overstay"
              sub="Biaya terpisah dari pembayaran awal dan memerlukan persetujuan pemilik."
              action={
                !customer &&
                !doctor &&
                ["checked_in", "checked_out"].includes(b.status) && (
                  <button
                    className="btn secondary small"
                    onClick={() => setAction("charge")}
                  >
                    <Plus size={14} />
                    Ajukan biaya
                  </button>
                )
              }
            >
              {b.extra_charges?.length ? (
                b.extra_charges.map((c: Resource) => (
                  <div className="charge-row" key={c.id}>
                    <div>
                      <strong>{money(c.amount)}</strong>
                      <p>{c.reason}</p>
                      <small>
                        {c.status === "proposed"
                          ? "Menunggu persetujuan"
                          : c.status === "accepted"
                            ? "Disetujui"
                            : c.status === "paid"
                              ? "Lunas"
                              : "Ditolak"}
                      </small>
                    </div>
                    <div className="button-group">
                      {customer &&
                        c.status === "proposed" &&
                        ["accepted", "rejected"].map((status) => (
                          <button
                            className={
                              "btn small " +
                              (status === "accepted" ? "primary" : "secondary")
                            }
                            key={status}
                            onClick={async () => {
                              try {
                                await api("charges/" + c.id, "PATCH", {
                                  status,
                                });
                                reload();
                                toast("Tanggapan biaya disimpan.");
                              } catch (e) {
                                toast((e as Error).message, true);
                              }
                            }}
                          >
                            {status === "accepted" ? "Setujui" : "Tolak"}
                          </button>
                        ))}
                      {!customer && !doctor && c.status === "accepted" && (
                        <button
                          className="btn secondary small"
                          onClick={() => setAction("charge-paid-" + c.id)}
                        >
                          Catat pembayaran
                        </button>
                      )}
                    </div>
                  </div>
                ))
              ) : (
                <p className="body-copy">Belum ada biaya tambahan diajukan.</p>
              )}
            </Panel>
          )}
          <Panel title="Kebijakan saat pemesanan">
            <p className="body-copy">{b.snapshot.policy}</p>
          </Panel>
          {(b.review ||
            (["completed", "checked_out"].includes(b.status) && customer)) && (
            <Panel title="Pengalaman layanan">
              {b.review ? (
                <div className="review">
                  <span className="review-stars">
                    {"★".repeat(Number(b.review.rating))}
                  </span>
                  <p>{b.review.comment}</p>
                  {b.review.reply && <blockquote>{b.review.reply}</blockquote>}
                  {manager && (
                    <button
                      className="btn secondary small"
                      onClick={() => setAction("reply")}
                    >
                      Balas ulasan
                    </button>
                  )}
                </div>
              ) : (
                <button
                  className="btn secondary"
                  onClick={() => setAction("review")}
                >
                  <Star size={16} />
                  Bagikan pengalamanmu
                </button>
              )}
            </Panel>
          )}
        </div>
        <aside>
          <Panel title="Ringkasan pembayaran" className="checkout-panel">
            <div className="bill-row">
              <span>{b.snapshot.name}</span>
              <strong>{money(b.snapshot.unit_price)}</strong>
            </div>
            <div className="bill-row">
              <span>Jumlah</span>
              <strong>
                {b.snapshot.quantity} {b.kind === "hotel" ? "malam" : "layanan"}
              </strong>
            </div>
            {b.snapshot.addons?.map((a: Resource) => (
              <div className="bill-row" key={a.id}>
                <span>Add-on · {a.name}</span>
                <strong>{money(a.price)}</strong>
              </div>
            ))}
            <div className="bill-row">
              <span>Biaya platform / pajak</span>
              <strong>{money(0)}</strong>
            </div>
            <div className="bill-total">
              <span>Total pembayaran</span>
              <strong>{money(b.total)}</strong>
            </div>
            <div className="payment-status-row">
              <span>Status</span>
              <Badge status={b.payment.status} />
            </div>
            {Number(b.payment.refunded_amount) > 0 && (
              <div className="bill-row">
                <span>Telah direfund</span>
                <strong>{money(b.payment.refunded_amount)}</strong>
              </div>
            )}
            {customer && b.status === "draft" && (
              <>
                <label className="checkbox consent">
                  <input
                    required
                    type="checkbox"
                    checked={consent}
                    onChange={(e) => setConsent(e.target.checked)}
                  />
                  Saya telah membaca dan menyetujui kebijakan pemesanan.
                </label>
                <button
                  disabled={!consent || busy || remaining === "0:00"}
                  className="btn primary full-width"
                  onClick={async () => {
                    setBusy(true);
                    try {
                      await perform("bookings/" + id + "/status", {
                        status: "submitted",
                      });
                    } catch (e) {
                      toast((e as Error).message, true);
                    } finally {
                      setBusy(false);
                    }
                  }}
                >
                  Konfirmasi pemesanan
                  <Check size={17} />
                </button>
              </>
            )}
            {customer && b.status === "awaiting_payment" && (
              <>
                <div className="info-note">
                  {b.payment_mode === "simulation"
                    ? "Mode simulasi lokal. Tombol ini mencatat pembayaran uji tanpa memindahkan uang."
                    : "Lakukan pembayaran ke penyedia dan minta staf mencatat referensi penerimaannya."}
                </div>
                {b.payment_mode === "simulation" && (
                  <button
                    className="btn primary full-width"
                    disabled={busy || remaining === "0:00"}
                    onClick={pay}
                  >
                    <Wallet size={17} />
                    {busy ? "Memproses…" : "Simulasikan pembayaran"}
                  </button>
                )}
              </>
            )}
            {!customer && !doctor && b.status === "awaiting_payment" && (
              <button
                className="btn primary full-width"
                onClick={() => setAction("record_payment")}
              >
                Catat pembayaran manual
              </button>
            )}
            <button className="btn secondary full-width" onClick={receipt}>
              <Download size={16} />
              Unduh bukti transaksi
            </button>
            {manager &&
              ["paid", "partially_refunded"].includes(b.payment.status) && (
                <button
                  className="btn secondary full-width"
                  onClick={() => setAction("refund")}
                >
                  Proses refund
                </button>
              )}
            <small className="secure-note">
              <ShieldCheck size={14} />
              Status pembayaran diverifikasi backend
            </small>
          </Panel>
          {customer &&
            [
              "draft",
              "pending_confirmation",
              "awaiting_payment",
              "confirmed",
            ].includes(b.status) && (
              <Panel title="Perlu mengubah rencana?">
                <p className="body-copy">
                  Perubahan mengikuti kebijakan layanan pada saat pemesanan
                  dibuat.
                </p>
                {b.kind === "clinic" &&
                  ["confirmed", "awaiting_payment"].includes(b.status) && (
                    <button
                      className="btn secondary full-width"
                      onClick={() => setReschedule(true)}
                    >
                      Jadwalkan ulang
                    </button>
                  )}
                <button
                  className="text-button danger"
                  onClick={() => setAction("cancelled")}
                >
                  Batalkan pemesanan
                </button>
              </Panel>
            )}
          {b.refunds.length > 0 && (
            <Panel title="Riwayat refund">
              {b.refunds.map((r: Resource) => (
                <div className="refund-item" key={r.id}>
                  <strong>{money(r.amount)}</strong>
                  <p>{r.reason}</p>
                  <small>
                    {dateLabel(r.created_at)} · {r.status}
                  </small>
                </div>
              ))}
            </Panel>
          )}
        </aside>
      </div>
      {action && (
        <Modal
          title={
            action === "medical"
              ? "Rekam pemeriksaan / addendum"
              : action === "vaccine"
                ? "Catat vaksinasi"
                : action === "refund"
                  ? "Proses pengembalian dana"
                  : action === "record_payment"
                    ? "Catat pembayaran manual"
                    : action === "update"
                      ? "Kabar dari pet hotel"
                      : action === "review"
                        ? "Bagikan pengalamanmu"
                        : action === "reply"
                          ? "Balas ulasan"
                          : statusNames[action] || action
          }
          wide={action === "medical"}
          onClose={() => setAction(null)}
        >
          <p className="modal-intro">
            {action === "refund"
              ? "Tindakan ini mencatat refund manual/simulasi. Pastikan pengembalian dana nyata telah dilakukan jika pembayaran manual."
              : action === "medical"
                ? "Identitas dokter dan waktu tersimpan. Koreksi dibuat sebagai addendum; isi ID catatan sebelumnya."
                : "Perubahan akan disimpan, diaudit, dan ditampilkan kepada pihak yang berhak."}
          </p>
          <DataForm
            fields={fields}
            initial={{ visibility: "published", administered_at: day() }}
            onSubmit={submitAction}
            submit="Konfirmasi tindakan"
          />
        </Modal>
      )}
      {reschedule && provider && (
        <BookingModal
          existing={b.id}
          initialService={b.service_id}
          initialDoctor={b.doctor_id}
          kind="clinic"
          provider={provider}
          onClose={() => {
            setReschedule(false);
            reload();
            refresh();
          }}
        />
      )}
    </>
  );
}
export function CalendarPage() {
  const [month, setMonth] = useState(() => new Date(day() + "T12:00:00"));
  const { data, error, loading, reload } = useQuery<Booking[]>("bookings");
  const [selected, setSelected] = useState(day());
  const year = month.getFullYear(),
    mo = month.getMonth();
  const first = new Date(year, mo, 1).getDay(),
    days = new Date(year, mo + 1, 0).getDate();
  const cells = Array.from(
    { length: Math.ceil((first + days) / 7) * 7 },
    (_, i) => i - first + 1,
  );
  const date = (n: number) =>
    `${year}-${String(mo + 1).padStart(2, "0")}-${String(n).padStart(2, "0")}`;
  const periods = useMemo(
    () =>
      (data || []).map((booking) => ({
        booking,
        start: serviceDay(booking.start_at, booking.snapshot.timezone),
        end: serviceDay(booking.end_at, booking.snapshot.timezone),
      })),
    [data],
  );
  const forDay = (date: string) =>
    periods
      .filter(({ booking, start, end }) =>
        booking.kind === "hotel" ? start <= date && end > date : start === date,
      )
      .map(({ booking }) => booking);
  return (
    <>
      <PageTitle
        eyebrow="KALENDER OPERASIONAL"
        title="Setiap hari, terencana."
        description="Pantau janji konsultasi dan masa penitipan dalam satu kalender."
      />
      {loading ? (
        <Loading />
      ) : error ? (
        <ErrorState error={error} retry={reload} />
      ) : (
        <div className="calendar-layout">
          <Panel>
            <div className="calendar-header">
              <h2>
                {month.toLocaleDateString("id-ID", {
                  month: "long",
                  year: "numeric",
                })}
              </h2>
              <div className="button-group">
                <button
                  aria-label="Bulan sebelumnya"
                  className="icon-btn"
                  onClick={() => setMonth(new Date(year, mo - 1, 1))}
                >
                  <ChevronLeft />
                </button>
                <button
                  className="btn secondary small"
                  onClick={() => {
                    setMonth(new Date());
                    setSelected(day());
                  }}
                >
                  Hari ini
                </button>
                <button
                  aria-label="Bulan berikutnya"
                  className="icon-btn"
                  onClick={() => setMonth(new Date(year, mo + 1, 1))}
                >
                  <ChevronRight />
                </button>
              </div>
            </div>
            <div className="calendar-grid">
              {["Min", "Sen", "Sel", "Rab", "Kam", "Jum", "Sab"].map((d) => (
                <div className="weekday" key={d}>
                  {d}
                </div>
              ))}
              {cells.map((n, i) => (
                <button
                  key={i}
                  disabled={n < 1 || n > days}
                  onClick={() => setSelected(date(n))}
                  className={
                    "calendar-cell " +
                    (selected === date(n) ? "selected" : "") +
                    (day() === date(n) ? " today-cell" : "")
                  }
                >
                  {n > 0 && n <= days && (
                    <>
                      <strong>{n}</strong>
                      <div>
                        {forDay(date(n))
                          .slice(0, 3)
                          .map((b) => (
                            <span className={b.kind} key={b.id}>
                              {b.pet_name} ·{" "}
                              {b.kind === "clinic" ? "Klinik" : "Hotel"}
                            </span>
                          ))}
                        {forDay(date(n)).length > 3 && (
                          <small>+{forDay(date(n)).length - 3} lainnya</small>
                        )}
                      </div>
                    </>
                  )}
                </button>
              ))}
            </div>
          </Panel>
          <Panel
            title={dateLabel(selected, {
              weekday: "long",
              day: "numeric",
              month: "short",
            })}
          >
            {forDay(selected).length ? (
              forDay(selected).map((b) => (
                <Link
                  className="calendar-agenda"
                  key={b.id}
                  to={"/bookings/" + b.id}
                >
                  <strong>
                    {b.pet_name} · {b.snapshot.name}
                  </strong>
                  <p>{b.provider_name}</p>
                  <Badge status={b.status} />
                </Link>
              ))
            ) : (
              <Empty
                title="Tidak ada jadwal"
                text="Belum ada layanan pada tanggal ini."
              />
            )}
          </Panel>
        </div>
      )}
    </>
  );
}
