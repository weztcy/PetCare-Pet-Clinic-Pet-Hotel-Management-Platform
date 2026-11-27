import { Link } from "react-router-dom";
import {
  PawPrint,
  Plus,
  ArrowUpRight,
  Stethoscope,
  Hotel,
  CalendarDays,
  Heart,
  Wallet,
  Syringe,
  ArrowRight,
  MapPin,
  Star,
  ShieldCheck,
  Users,
  Clock,
  ChevronRight,
} from "lucide-react";
import {
  AreaChart,
  Area,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  CartesianGrid,
} from "recharts";
import { useApp, useQuery } from "../../lib/context";
import { money, dateLabel, day } from "../../lib/api";
import type { Pet, Provider, Booking } from "../../lib/types";
import {
  PageTitle,
  Stat,
  Panel,
  TextLink,
  PetImage,
  Badge,
  Loading,
  ErrorState,
  Empty,
} from "../../components/UI";
export function Dashboard() {
  const { user } = useApp();
  const {
    data: d,
    error,
    loading,
    reload,
  } = useQuery<any>(user ? "dashboard" : null);
  const { data: pets } = useQuery<Pet[]>(user ? "pets" : null);
  const { data: providers } = useQuery<Provider[]>("providers");
  const customer = !user || user.role === "customer";
  if (user && loading) return <Loading />;
  if (error) return <ErrorState error={error} retry={reload} />;
  const next: Booking[] = (d?.bookings || [])
    .filter(
      (b: Booking) =>
        b.start_at > new Date().toISOString().replace("T", " ").slice(0, 19) &&
        [
          "confirmed",
          "pending_confirmation",
          "awaiting_payment",
          "checked_in",
        ].includes(b.status),
    )
    .sort((a: Booking, b: Booking) => a.start_at.localeCompare(b.start_at));
  const s = d?.stats || {};
  return (
    <>
      <PageTitle
        eyebrow={
          customer
            ? "RUMAH UNTUK SEMUA KEBUTUHAN MEREKA"
            : "OPERASIONAL PETCARE"
        }
        title={
          customer
            ? `Halo, ${user?.name.split(" ")[0] || "sahabat hewan"}! 👋`
            : `Selamat datang, ${user?.name.split(" ")[0]}.`
        }
        description={
          customer
            ? "Hari yang baik untuk membuat sahabat kecilmu bahagia."
            : "Semua aktivitas dan hal yang perlu ditindaklanjuti, dalam satu tempat."
        }
        action={
          <span className="today">
            <CalendarDays size={16} />
            {dateLabel(day(), {
              weekday: "long",
              day: "numeric",
              month: "long",
              year: "numeric",
            })}
          </span>
        }
      />
      {customer ? (
        <>
          <div className="hero-banner">
            <div className="hero-copy">
              <span className="pill">
                <span className="live-dot" /> PERAWATAN PENUH KASIH SAYANG
              </span>
              <h2>
                Mereka bagian dari keluarga.
                <br />
                {" "}Berikan yang terbaik.
              </h2>
              <p>
                Temukan dokter hewan terpercaya dan tempat menginap
                <br className="desktop-only" /> yang nyaman untuk sahabat
                kecilmu.
              </p>
              <div className="hero-buttons">
                <Link to="/providers?type=clinic" className="btn primary">
                  <Stethoscope size={17} />
                  Cari Klinik
                  <ArrowUpRight size={16} />
                </Link>
                <Link to="/providers?type=hotel" className="btn white">
                  <Hotel size={17} />
                  Cari Pet Hotel
                </Link>
              </div>
              <div className="hero-proof">
                <span className="stacked-avatars">
                  <img src="/assets/cat2.jpg" alt="" />
                  <img src="/assets/dog.jpg" alt="" />
                  <img src="/assets/cat3.jpg" alt="" />
                </span>
                <span>
                  <strong>Satu tempat, banyak cerita bahagia.</strong>
                  <small>Penyedia terverifikasi · Perawatan personal</small>
                </span>
              </div>
            </div>
            <div className="hero-visual">
              <div className="hero-ring" />
              <img
                src="/assets/hero.jpg"
                alt="Kucing kesayangan Anda siap menerima perawatan terbaik"
              />
              <span className="floating-heart">♡</span>
              <div className="hero-note">
                <span>
                  <ShieldCheck size={22} />
                </span>
                <div>
                  <strong>Dirawat dengan hati</strong>
                  <small>Sehat, nyaman, dan bahagia.</small>
                </div>
              </div>
              <PawPrint className="hero-paw" size={40} />
            </div>
          </div>
          <div className="stats-grid">
            <Stat
              label="Hewan kesayangan"
              value={s.pets ?? 0}
              icon={<PawPrint size={21} />}
              detail="Sahabat yang terdaftar"
            />
            <Stat
              label="Jadwal mendatang"
              value={s.upcoming ?? 0}
              icon={<CalendarDays size={21} />}
              color="blue"
              detail="Waktu berkualitas untuk mereka"
            />
            <Stat
              label="Pengingat vaksin"
              value={d?.vaccines.length ?? 0}
              icon={<Syringe size={21} />}
              color="orange"
              detail="Pantau jadwal 45 hari ke depan"
            />
            <Stat
              label="Total perawatan"
              value={s.bookings ?? 0}
              icon={<Heart size={21} />}
              color="purple"
              detail="Setiap kunjungan berarti"
            />
          </div>
          <div className="dashboard-columns">
            <div className="dashboard-main">
              <Panel
                title="Sahabat kecilmu"
                sub="Kenali, sayangi, dan pantau kesehatan mereka."
                action={<TextLink to="/pets">Lihat semua</TextLink>}
              >
                <div className="pet-mini-grid">
                  {pets
                    ?.filter((p) => !Number(p.archived))
                    .slice(0, 3)
                    .map((p) => (
                      <Link
                        to={"/pets/" + p.id}
                        className="pet-mini"
                        key={p.id}
                      >
                        <div className="pet-mini-image">
                          <PetImage src={p.image} name={p.name} />
                          <span>{p.sex === "female" ? "♀" : "♂"}</span>
                        </div>
                        <h3>
                          {p.name}
                          <span className="pet-species-icon">
                            <PawPrint size={13} />
                          </span>
                        </h3>
                        <p>{p.breed}</p>
                        <div>
                          {Number(p.weight).toFixed(1)} kg <i />{" "}
                          {new Date().getFullYear() -
                            new Date(p.birth_date).getFullYear()}{" "}
                          tahun
                        </div>
                        <span className="healthy-dot">
                          <i />
                          Profil aktif
                        </span>
                      </Link>
                    ))}
                  {!pets?.length && (
                    <Link
                      className="add-pet-card"
                      to={user ? "/pets" : "/login"}
                    >
                      <Plus />
                      <strong>Tambah sahabat kecilmu</strong>
                      <p>Mulai dari profil pertama.</p>
                    </Link>
                  )}
                </div>
              </Panel>
              <Panel
                title="Pemesanan mendatang"
                sub="Jangan lewatkan jadwal penting mereka."
                action={<TextLink to="/bookings">Semua pemesanan</TextLink>}
              >
                {next.length ? (
                  <div className="upcoming-list">
                    {next.slice(0, 3).map((b) => (
                      <Link
                        to={"/bookings/" + b.id}
                        key={b.id}
                        className="upcoming-item"
                      >
                        <div
                          className={
                            "service-symbol " +
                            (b.kind === "hotel" ? "peach" : "mint")
                          }
                        >
                          {b.kind === "clinic" ? (
                            <Stethoscope size={23} />
                          ) : (
                            <Hotel size={23} />
                          )}
                        </div>
                        <div className="upcoming-info">
                          <h3>{b.snapshot.name}</h3>
                          <p>
                            {b.provider_name} <i /> {b.pet_name}
                          </p>
                          <small>
                            <CalendarDays size={13} />
                            {dateLabel(b.start_at, {
                              day: "numeric",
                              month: "short",
                              hour: "2-digit",
                              minute: "2-digit",
                            })}{" "}
                            WIB
                          </small>
                        </div>
                        <div className="upcoming-side">
                          <Badge status={b.status} />
                          <ChevronRight size={18} />
                        </div>
                      </Link>
                    ))}
                  </div>
                ) : (
                  <Empty
                    title={
                      user
                        ? "Belum ada jadwal mendatang"
                        : "Awali perawatan terbaik hari ini"
                    }
                    text="Jelajahi klinik dan hotel, lalu pilih layanan yang sesuai."
                    action={
                      <Link className="btn secondary small" to="/providers">
                        Temukan layanan
                        <ArrowRight size={15} />
                      </Link>
                    }
                  />
                )}
              </Panel>
            </div>
            <div className="dashboard-side">
              <Panel
                title="Jangan terlewat"
                action={
                  <span className="tiny-circle">
                    <BellIcon />
                  </span>
                }
                className="reminder-panel"
              >
                <div className="reminder-illustration">
                  <Syringe size={29} />
                  <span>KASIH SAYANG DIMULAI DARI PENCEGAHAN</span>
                </div>
                {d?.vaccines?.length ? (
                  d.vaccines.slice(0, 3).map((v: any) => (
                    <Link
                      className="vaccine-item"
                      key={v.id}
                      to={"/pets/" + v.pet_id}
                    >
                      <PetImage src={v.pet_image} name={v.pet_name} />
                      <div>
                        <strong>{v.vaccine_name}</strong>
                        <p>
                          {v.pet_name} ·{" "}
                          {dateLabel(v.next_due_at, {
                            day: "numeric",
                            month: "short",
                          })}
                        </p>
                      </div>
                      <span className="due-label">
                        {Math.ceil(
                          (new Date(v.next_due_at).getTime() - Date.now()) /
                            86400000,
                        )}{" "}
                        hari
                      </span>
                    </Link>
                  ))
                ) : (
                  <p className="muted compact-padding">
                    Jadwal vaksin akan muncul setelah dicatat oleh dokter.
                  </p>
                )}
                <Link className="reminder-link" to="/health">
                  Lihat riwayat kesehatan
                  <ArrowRight size={15} />
                </Link>
              </Panel>
              <div className="care-tip">
                <div>
                  <span className="eyebrow">PETCARE NOTES</span>
                  <Heart size={22} />
                </div>
                <h3>Bahagia itu sederhana.</h3>
                <p>
                  Luangkan waktu bermain setiap hari. Aktivitas kecil membantu
                  sahabatmu tetap aktif dan dekat denganmu.
                </p>
                <Link to="/help">
                  Temukan panduan perawatan <ArrowUpRight size={16} />
                </Link>
                <PawPrint className="tip-watermark" size={70} />
              </div>
            </div>
          </div>
          <Panel
            title="Pilihan untuk sahabatmu"
            sub="Kenali penyedia terverifikasi sebelum membuat janji."
            action={<TextLink to="/providers">Jelajahi semua</TextLink>}
          >
            <div className="provider-mini-grid">
              {providers?.slice(0, 3).map((p) => (
                <Link
                  className="provider-mini"
                  to={"/providers/" + p.id}
                  key={p.id}
                >
                  <div className="provider-mini-photo">
                    <PetImage src={p.image} name={p.name} />
                    <span>
                      <ShieldCheck size={12} /> Terverifikasi
                    </span>
                  </div>
                  <div className="provider-mini-copy">
                    <span className="provider-category">
                      {p.type === "clinic"
                        ? "KLINIK HEWAN"
                        : p.type === "hotel"
                          ? "PET HOTEL"
                          : "KLINIK & HOTEL"}
                    </span>
                    <h3>{p.name}</h3>
                    <p>
                      <MapPin size={13} />
                      {p.city}
                      <span>
                        <Star size={12} />
                        {Number(p.rating) > 0
                          ? Number(p.rating).toFixed(1)
                          : "Baru"}
                      </span>
                    </p>
                    <div>
                      Mulai <strong>{money(p.min_price)}</strong>
                      <ArrowUpRight size={18} />
                    </div>
                  </div>
                </Link>
              ))}
            </div>
          </Panel>
        </>
      ) : (
        <>
          <div className="stats-grid">
            <Stat
              label="Total pemesanan"
              value={s.bookings || 0}
              icon={<CalendarDays size={21} />}
              detail={`${s.today || 0} dijadwalkan hari ini`}
            />
            <Stat
              label="Pembayaran bersih"
              value={money(s.revenue)}
              icon={<Wallet size={21} />}
              color="blue"
              detail="Pembayaran berhasil dikurangi refund"
            />
            <Stat
              label="Menginap sekarang"
              value={s.active_hotel || 0}
              icon={<Hotel size={21} />}
              color="orange"
              detail={`${s.pending_payments || 0} pembayaran menunggu`}
            />
            <Stat
              label={
                user?.role.includes("admin")
                  ? "Penyedia aktif"
                  : "Hewan terlayani"
              }
              value={s.providers || s.pets || 0}
              icon={<Users size={21} />}
              color="purple"
              detail={
                s.pending_providers
                  ? `${s.pending_providers} menunggu verifikasi`
                  : "Terhubung melalui pemesanan"
              }
            />
          </div>
          <div className="dashboard-columns">
            <Panel
              title="Aktivitas pemesanan"
              sub="Tren berdasarkan tanggal layanan."
              action={<TextLink to="/reports">Lihat laporan</TextLink>}
            >
              <div className="chart">
                <ResponsiveContainer width="100%" height={260}>
                  <AreaChart data={d?.trend || []}>
                    <defs>
                      <linearGradient
                        id="bookingsFill"
                        x1="0"
                        y1="0"
                        x2="0"
                        y2="1"
                      >
                        <stop
                          offset="0%"
                          stopColor="#258a73"
                          stopOpacity={0.25}
                        />
                        <stop
                          offset="100%"
                          stopColor="#258a73"
                          stopOpacity={0}
                        />
                      </linearGradient>
                    </defs>
                    <CartesianGrid
                      strokeDasharray="3 3"
                      vertical={false}
                      stroke="#edf0ee"
                    />
                    <XAxis
                      dataKey="date"
                      tickFormatter={(x) => x.slice(5)}
                      tick={{ fontSize: 11 }}
                      axisLine={false}
                      tickLine={false}
                    />
                    <Tooltip />
                    <Area
                      type="monotone"
                      dataKey="bookings"
                      name="Pemesanan"
                      stroke="#258a73"
                      fill="url(#bookingsFill)"
                      strokeWidth={2.5}
                    />
                  </AreaChart>
                </ResponsiveContainer>
              </div>
            </Panel>
            <Panel title="Perlu perhatian">
              <div className="task-list">
                <Link to="/bookings?status=pending_confirmation">
                  <span className="stat-icon orange">
                    <Clock size={20} />
                  </span>
                  <div>
                    <strong>
                      {d?.status.pending_confirmation || 0} permintaan baru
                    </strong>
                    <p>Tinjau dan konfirmasi pemesanan</p>
                  </div>
                  <ChevronRight size={18} />
                </Link>
                <Link to="/transactions">
                  <span className="stat-icon blue">
                    <Wallet size={20} />
                  </span>
                  <div>
                    <strong>{s.pending_payments || 0} belum dibayar</strong>
                    <p>Periksa status pembayaran</p>
                  </div>
                  <ChevronRight size={18} />
                </Link>
                {s.pending_providers > 0 && (
                  <Link to="/admin/providers">
                    <span className="stat-icon purple">
                      <ShieldCheck size={20} />
                    </span>
                    <div>
                      <strong>{s.pending_providers} penyedia baru</strong>
                      <p>Tinjau dokumen verifikasi</p>
                    </div>
                    <ChevronRight size={18} />
                  </Link>
                )}
                <Link to="/calendar">
                  <span className="stat-icon green">
                    <CalendarDays size={20} />
                  </span>
                  <div>
                    <strong>{s.today || 0} layanan hari ini</strong>
                    <p>Buka kalender operasional</p>
                  </div>
                  <ChevronRight size={18} />
                </Link>
              </div>
            </Panel>
          </div>
          <Panel
            title="Pemesanan terbaru"
            action={<TextLink to="/bookings">Semua pemesanan</TextLink>}
          >
            <div className="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Pemesanan</th>
                    <th>Hewan</th>
                    <th>Layanan</th>
                    <th>Jadwal</th>
                    <th>Status</th>
                    <th>Total</th>
                  </tr>
                </thead>
                <tbody>
                  {d?.bookings.slice(0, 7).map((b: Booking) => (
                    <tr key={b.id}>
                      <td>
                        <Link className="text-link" to={"/bookings/" + b.id}>
                          {b.code}
                        </Link>
                        <small>{b.customer_name}</small>
                      </td>
                      <td>{b.pet_name}</td>
                      <td>
                        {b.snapshot.name}
                        <small>{b.provider_name}</small>
                      </td>
                      <td>{dateLabel(b.start_at)}</td>
                      <td>
                        <Badge status={b.status} />
                      </td>
                      <td>{money(b.total)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </Panel>
        </>
      )}
    </>
  );
}
function BellIcon() {
  return <Syringe size={15} />;
}
