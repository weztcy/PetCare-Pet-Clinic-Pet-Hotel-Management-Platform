import { useState } from "react";
import { Link } from "react-router-dom";
import {
  Bell,
  CheckCheck,
  ArrowUpRight,
  ShieldCheck,
  Heart,
  HelpCircle,
  Plus,
  MessageCircle,
  Download,
  Mail,
  Building2,
} from "lucide-react";
import { api, dateLabel, saveBlob } from "../../lib/api";
import { useApp, useQuery } from "../../lib/context";
import type { User, Resource } from "../../lib/types";
import {
  PageTitle,
  PageControls,
  Panel,
  DataForm,
  Loading,
  ErrorState,
  Empty,
  Badge,
  Modal,
  usePages,
} from "../../components/UI";
import { ManagePage } from "../operations/Manage";
export function SettingsPage() {
  const { user, setUser, toast } = useApp();
  const [tab, setTab] = useState("profile"),
    [pushToken, setPushToken] = useState("");
  return (
    <>
      <PageTitle
        eyebrow="AKUN & PREFERENSI"
        title="PetCare, sesuai kebutuhanmu."
        description="Kelola informasi pribadi, preferensi notifikasi, dan akses data."
      />
      <div className="tabs">
        <button
          className={tab === "profile" ? "selected" : ""}
          onClick={() => setTab("profile")}
        >
          Profil akun
        </button>
        <button
          className={tab === "notifications" ? "selected" : ""}
          onClick={() => setTab("notifications")}
        >
          Notifikasi
        </button>
        {user?.role === "customer" && (
          <button
            className={tab === "provider" ? "selected" : ""}
            onClick={() => setTab("provider")}
          >
            Menjadi penyedia
          </button>
        )}
      </div>
      {tab === "profile" ? (
        <div className="detail-columns">
          <Panel title="Informasi pribadi">
            <DataForm
              initial={user || {}}
              fields={[
                { name: "name", label: "Nama lengkap", required: true },
                {
                  name: "phone",
                  label: "Nomor telepon",
                  required: true,
                  type: "tel",
                },
                { name: "address", label: "Alamat", type: "textarea" },
                {
                  name: "photo",
                  label: "URL foto profil (HTTPS)",
                  type: "url",
                  wide: true,
                },
              ]}
              onSubmit={async (d) => {
                const u = await api<User>("me", "PATCH", d);
                setUser(u);
                toast("Profil akun diperbarui.");
              }}
            />
          </Panel>
          <div>
            <Panel title="Keamanan & verifikasi">
              <div className="account-email">
                <Mail size={19} />
                <strong>{user?.email}</strong>
              </div>
              <Badge status={user?.verified_at ? "verified" : "pending"} />
              {!user?.verified_at && (
                <button
                  className="btn secondary full-width"
                  onClick={async () => {
                    try {
                      await api("auth/verify", "POST");
                      toast(
                        "Tautan verifikasi dikirim. Buka Mailpit untuk email lokal.",
                      );
                    } catch (e) {
                      toast((e as Error).message, true);
                    }
                  }}
                >
                  Kirim verifikasi email
                </button>
              )}
              <p className="body-copy">
                Ubah kata sandi melalui tautan reset yang dikirim ke email
                terdaftar.
              </p>
              <button
                className="btn secondary"
                onClick={async () => {
                  await api("auth/forgot", "POST", { email: user?.email });
                  toast("Tautan reset dikirim ke email.");
                }}
              >
                Kirim tautan reset
              </button>
            </Panel>
            {user?.role === "customer" && (
              <Panel title="Data dan privasi">
                <p className="body-copy">
                  Unduh data akun, hewan, pemesanan, dan catatan yang
                  dipublikasikan. Ajukan permintaan penghapusan melalui Pusat
                  Bantuan.
                </p>
                <button
                  className="btn secondary"
                  onClick={async () => {
                    try {
                      const d = await api("account/export");
                      saveBlob(
                        new Blob([JSON.stringify(d, null, 2)], {
                          type: "application/json",
                        }),
                        "petcare-data-saya.json",
                      );
                    } catch (e) {
                      toast((e as Error).message, true);
                    }
                  }}
                >
                  <Download size={16} />
                  Ekspor data saya
                </button>
                <Link className="text-link" to="/help">
                  Ajukan permintaan data
                  <ArrowUpRight size={14} />
                </Link>
              </Panel>
            )}
          </div>
        </div>
      ) : tab === "provider" ? (
        <ManagePage />
      ) : (
        <Panel title="Preferensi notifikasi">
          <DataForm
            initial={{
              push: user?.preferences?.push ? "1" : "0",
              reminders: user?.preferences?.reminders === false ? "0" : "1",
            }}
            fields={[
              {
                name: "push",
                label: "Firebase push notification",
                options: [
                  { label: "Nonaktif", value: "0" },
                  { label: "Aktif jika perangkat terdaftar", value: "1" },
                ],
              },
              {
                name: "reminders",
                label: "Pengingat jadwal & vaksin",
                options: [
                  { label: "Aktif", value: "1" },
                  { label: "Nonaktif", value: "0" },
                ],
              },
            ]}
            onSubmit={async (d) => {
              const u = await api<User>("me", "PATCH", {
                preferences: {
                  in_app: true,
                  push: d.push === "1",
                  reminders: d.reminders === "1",
                },
              });
              setUser(u);
              toast("Preferensi disimpan.");
            }}
          />
          <div className="divider" />
          <h3>Daftarkan perangkat Firebase</h3>
          <p className="body-copy">
            Firebase project dan kredensial server perlu dikonfigurasi terlebih
            dahulu. Masukkan registration token perangkat dari aplikasi Firebase
            yang Anda kelola.
          </p>
          <div className="inline-form">
            <input
              aria-label="Firebase registration token"
              placeholder="Registration token perangkat"
              value={pushToken}
              onChange={(e) => setPushToken(e.target.value)}
            />
            <button
              className="btn secondary"
              disabled={!pushToken}
              onClick={async () => {
                try {
                  await api("devices", "POST", { token: pushToken });
                  setPushToken("");
                  toast("Perangkat didaftarkan.");
                } catch (e) {
                  toast((e as Error).message, true);
                }
              }}
            >
              Daftarkan
            </button>
          </div>
          <p className="info-note">
            Notifikasi in-app selalu menjadi kanal dasar untuk perubahan
            transaksi. Pengiriman push menunggu konfigurasi Firebase dan izin
            perangkat.
          </p>
        </Panel>
      )}
    </>
  );
}
export function NotificationsPage() {
  const { data, error, loading, reload } =
    useQuery<Resource[]>("notifications");
  const { toast, refresh } = useApp();
  const [unread, setUnread] = useState(false);
  const rows = data?.filter((n) => !unread || !n.read_at);
  const pages = usePages(rows, String(unread));
  async function read(id?: number) {
    try {
      await api("notifications/read", "POST", { id });
      reload();
      refresh();
    } catch (e) {
      toast((e as Error).message, true);
    }
  }
  return (
    <>
      <PageTitle
        eyebrow="KABAR UNTUKMU"
        title="Selalu dekat dengan mereka."
        description="Pembaruan pemesanan, pembayaran, dan pengingat penting."
        action={
          <button className="btn secondary" onClick={() => read()}>
            <CheckCheck size={17} />
            Tandai semua dibaca
          </button>
        }
      />
      <div className="tabs">
        <button
          className={!unread ? "selected" : ""}
          onClick={() => setUnread(false)}
        >
          Semua notifikasi
        </button>
        <button
          className={unread ? "selected" : ""}
          onClick={() => setUnread(true)}
        >
          Belum dibaca ({data?.filter((n) => !n.read_at).length || 0})
        </button>
      </div>
      {loading ? (
        <Loading />
      ) : error ? (
        <ErrorState error={error} retry={reload} />
      ) : rows?.length ? (
        <Panel>
          {pages.items.map((n) => (
            <div
              className={"notification-row " + (!n.read_at ? "unread" : "")}
              key={n.id}
            >
              <span className="service-symbol mint">
                <Bell size={21} />
              </span>
              <div>
                <Link to={n.link || "/"} onClick={() => read(n.id)}>
                  <h3>{n.title}</h3>
                  <p>{n.body}</p>
                </Link>
                <small>
                  {dateLabel(n.created_at, {
                    day: "numeric",
                    month: "long",
                    hour: "2-digit",
                    minute: "2-digit",
                  })}{" "}
                  WIB
                </small>
              </div>
              {!n.read_at && (
                <button
                  className="icon-btn"
                  title="Tandai dibaca"
                  aria-label="Tandai dibaca"
                  onClick={() => read(n.id)}
                >
                  <CheckCheck size={18} />
                </button>
              )}
            </div>
          ))}
        </Panel>
      ) : (
        <Empty
          title="Semua sudah terbaca"
          text="Kabar terbaru akan muncul di sini."
        />
      )}
      {!loading && !error && <PageControls {...pages} />}
    </>
  );
}
export function HelpPage() {
  const { user, toast } = useApp();
  const { data: content } = useQuery<any>("content");
  const {
    data: tickets,
    error,
    loading,
    reload,
  } = useQuery<Resource[]>(user ? "tickets" : null);
  const [modal, setModal] = useState<Resource | true | null>(null);
  const admin = ["admin", "super_admin"].includes(user?.role || "");
  return (
    <>
      <PageTitle
        eyebrow="KAMI SIAP MEMBANTU"
        title="Ada yang bisa kami bantu?"
        description="Temukan jawaban, baca kebijakan, atau sampaikan kendala layanan."
        action={
          user && (
            <button className="btn primary" onClick={() => setModal(true)}>
              <Plus size={16} />
              Buat tiket bantuan
            </button>
          )
        }
      />
      <div className="help-banner">
        <Heart size={38} />
        <div>
          <h2>Perhatian untukmu dan sahabatmu.</h2>
          <p>
            {content?.help ||
              "Buat tiket untuk pertanyaan akun, transaksi, atau layanan."}
          </p>
        </div>
      </div>
      <div className="two-columns">
        <Panel title="Bagaimana cara memesan?">
          <p className="body-copy">
            Tambahkan profil hewan, pilih klinik atau pet hotel, lalu periksa
            ketersediaan. Konfirmasi kebijakan saat checkout dan selesaikan
            pembayaran sebelum hold berakhir.
          </p>
          <Link className="text-link" to="/providers">
            Jelajahi penyedia
            <ArrowUpRight size={14} />
          </Link>
        </Panel>
        <Panel title="Pembayaran dan pembatalan">
          <p className="body-copy">
            Mode lokal menggunakan pembayaran simulasi atau pencatatan manual
            oleh staf. Pembatalan mandiri dibuka hingga 24 jam sebelum layanan.
            Pembayaran yang sudah masuk ditinjau untuk refund.
          </p>
        </Panel>
        <Panel title="Ketentuan layanan">
          <p className="body-copy">{content?.terms}</p>
        </Panel>
        <Panel title="Kebijakan privasi">
          <p className="body-copy">{content?.privacy}</p>
        </Panel>
      </div>
      {user ? (
        <Panel title={admin ? "Keluhan & tiket platform" : "Tiket bantuanmu"}>
          {loading ? (
            <Loading />
          ) : error ? (
            <ErrorState error={error} retry={reload} />
          ) : tickets?.length ? (
            tickets.map((t) => (
              <div className="ticket-card" key={t.id}>
                <div>
                  <span className="service-symbol mint">
                    <MessageCircle size={21} />
                  </span>
                  <h3>
                    {t.subject}
                    <small>
                      #{t.id} · {t.user_name} · {dateLabel(t.created_at)}
                    </small>
                  </h3>
                  <Badge status={t.status} />
                </div>
                <p>{t.message}</p>
                {t.response && (
                  <blockquote>
                    <strong>Respons PetCare</strong>
                    <p>{t.response}</p>
                  </blockquote>
                )}
                {admin && (
                  <button
                    className="btn secondary small"
                    onClick={() => setModal(t)}
                  >
                    Tindak lanjuti tiket
                  </button>
                )}
              </div>
            ))
          ) : (
            <Empty
              title="Belum ada tiket"
              text="Buat tiket jika Anda membutuhkan bantuan."
            />
          )}
        </Panel>
      ) : (
        <Panel>
          <p>Masuk untuk membuat dan memantau tiket bantuan.</p>
          <Link className="btn primary" to="/login">
            Masuk ke akun
          </Link>
        </Panel>
      )}
      {modal && (
        <Modal
          title={
            modal === true ? "Ceritakan kendalamu" : "Tindak lanjuti tiket"
          }
          onClose={() => setModal(null)}
        >
          <DataForm
            fields={
              modal === true
                ? [
                    { name: "subject", label: "Subjek", required: true },
                    {
                      name: "message",
                      label: "Ceritakan kendala / permintaan data",
                      type: "textarea",
                      required: true,
                    },
                  ]
                : [
                    {
                      name: "status",
                      label: "Status",
                      required: true,
                      options: [
                        { label: "Terbuka", value: "open" },
                        { label: "Dalam penanganan", value: "in_progress" },
                        { label: "Selesai", value: "resolved" },
                      ],
                    },
                    {
                      name: "response",
                      label: "Respons penanganan",
                      type: "textarea",
                      required: true,
                    },
                  ]
            }
            initial={modal === true ? {} : modal}
            onSubmit={async (d) => {
              await api(
                modal === true ? "tickets" : "tickets/" + modal.id,
                modal === true ? "POST" : "PATCH",
                d,
              );
              toast("Tiket berhasil disimpan.");
              setModal(null);
              reload();
            }}
            submit={modal === true ? "Kirim tiket" : "Simpan tindak lanjut"}
          />
        </Modal>
      )}
    </>
  );
}
