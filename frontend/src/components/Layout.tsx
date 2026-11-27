import {
  NavLink,
  Link,
  Outlet,
  useLocation,
  useNavigate,
} from "react-router-dom";
import { useState } from "react";
import {
  PawPrint,
  LayoutDashboard,
  Stethoscope,
  Hotel,
  Heart,
  CalendarDays,
  Activity,
  Bell,
  Settings,
  LogOut,
  Search,
  ChevronDown,
  HelpCircle,
  Menu,
  X,
  ShieldCheck,
  Users,
  ClipboardList,
  Wallet,
  BarChart3,
  SlidersHorizontal,
  Building2,
  FileClock,
  CalendarRange,
} from "lucide-react";
import { useApp, useQuery } from "../lib/context";
import { labels } from "./UI";
export function Layout() {
  const { user, logout } = useApp(),
    location = useLocation(),
    navigate = useNavigate();
  const [mobile, setMobile] = useState(false),
    [search, setSearch] = useState("");
  const { data: notifications } = useQuery<any[]>(
    user ? "notifications" : null,
  );
  const admin = user?.role === "admin" || user?.role === "super_admin",
    customer = !user || user.role === "customer";
  const nav = customer
    ? [
        [LayoutDashboard, "Ringkasan", "/"],
        [Stethoscope, "Cari Klinik", "/providers?type=clinic"],
        [Hotel, "Cari Pet Hotel", "/providers?type=hotel"],
        [Heart, "Hewan Saya", "/pets"],
        [CalendarDays, "Pemesanan", "/bookings"],
        [Activity, "Riwayat Kesehatan", "/health"],
      ]
    : admin
      ? [
          [LayoutDashboard, "Dashboard Platform", "/"],
          [Users, "Pengguna", "/admin/users"],
          [ShieldCheck, "Verifikasi Penyedia", "/admin/providers"],
          [CalendarDays, "Semua Pemesanan", "/bookings"],
          [Wallet, "Transaksi & Refund", "/transactions"],
          [BarChart3, "Laporan", "/reports"],
          [FileClock, "Audit Log", "/admin/audit"],
          [SlidersHorizontal, "Konfigurasi", "/admin/settings"],
        ]
      : [
          [LayoutDashboard, "Dashboard", "/"],
          [CalendarDays, "Pemesanan", "/bookings"],
          [CalendarRange, "Kalender Booking", "/calendar"],
          [Heart, "Data Hewan", "/pets"],
          [Activity, "Rekam Kesehatan", "/health"],
          [Building2, "Profil Penyedia", "/manage/profile"],
          [ClipboardList, "Layanan & Dokter", "/manage/services"],
          [CalendarDays, "Jadwal Praktik", "/manage/schedules"],
          [Hotel, "Kandang & Kapasitas", "/manage/kennels"],
          [Users, "Dokter & Staf", "/manage/staff"],
          [Wallet, "Transaksi", "/transactions"],
          [BarChart3, "Laporan", "/reports"],
        ];
  const unread = notifications?.filter((n) => !n.read_at).length || 0;
  return (
    <div className="app-shell">
      <aside className={"sidebar " + (mobile ? "open" : "")}>
        <Link to="/" className="brand" onClick={() => setMobile(false)}>
          <span>
            <PawPrint size={26} />
          </span>
          PetCare<span className="brand-dot">.</span>
        </Link>
        <button
          className="sidebar-close icon-btn"
          aria-label="Tutup menu"
          onClick={() => setMobile(false)}
        >
          <X />
        </button>
        <div className="workspace-tag">
          <span className="live-dot" />
          {customer
            ? "Ruang pemilik hewan"
            : admin
              ? "Administrasi platform"
              : "Ruang penyedia layanan"}
          <ChevronDown size={14} />
        </div>
        <div className="nav-caption">MENU UTAMA</div>
        <nav>
          {nav.map(([Icon, title, to]: any) => {
            const active = String(to).includes("?")
              ? location.pathname === "/providers" &&
                location.search === String(to).slice(String(to).indexOf("?"))
              : location.pathname === to ||
                (to !== "/" && location.pathname.startsWith(to + "/"));
            return (
              <Link
                key={to}
                to={to}
                onClick={() => setMobile(false)}
                className={"nav-link " + (active ? "active" : "")}
              >
                <Icon size={19} />
                <span>{title}</span>
                {title === "Pemesanan" && (
                  <span className="nav-counter">●</span>
                )}
              </Link>
            );
          })}
        </nav>
        <div className="nav-bottom">
          <div className="nav-caption">LAINNYA</div>
          <NavLink className="nav-link" to="/notifications">
            <Bell size={19} />
            Notifikasi
            {unread > 0 && <span className="nav-count">{unread}</span>}
          </NavLink>
          <NavLink className="nav-link" to="/settings">
            <Settings size={19} />
            Pengaturan
          </NavLink>
          <NavLink className="nav-link" to="/help">
            <HelpCircle size={19} />
            Pusat Bantuan
          </NavLink>
          {customer && (
            <div className="sidebar-tip">
              <div className="tip-paw">
                <PawPrint size={22} />
              </div>
              <strong>Kasih sayang, setiap hari.</strong>
              <p>Sedikit perhatian membuat hidup mereka lebih bahagia.</p>
              <Link to="/health">
                Cek kesehatan hewan <span>↗</span>
              </Link>
            </div>
          )}
          <div className="sidebar-footer">
            © 2026 PetCare<span>Dibuat dengan sepenuh hati ♡</span>
          </div>
        </div>
      </aside>
      {mobile && (
        <div className="sidebar-overlay" onClick={() => setMobile(false)} />
      )}
      <div className="main-shell">
        <header className="topbar">
          <button
            aria-label="Buka menu"
            className="icon-btn mobile-menu"
            onClick={() => setMobile(true)}
          >
            <Menu />
          </button>
          <div className="breadcrumb">
            PetCare <span>/</span>{" "}
            {customer
              ? "Portal Pemilik"
              : admin
                ? "Admin Platform"
                : "Dashboard Penyedia"}
          </div>
          <form
            className="top-search"
            onSubmit={(e) => {
              e.preventDefault();
              navigate("/providers?q=" + encodeURIComponent(search));
            }}
          >
            <Search size={17} />
            <input
              placeholder="Cari layanan, klinik, pet hotel…"
              aria-label="Pencarian global"
              value={search}
              onChange={(e) => setSearch(e.target.value)}
            />
            <kbd>↵</kbd>
          </form>
          <div className="top-actions">
            <Link
              className="icon-btn notification-button"
              to="/notifications"
              aria-label={`Notifikasi, ${unread} belum dibaca`}
            >
              <Bell size={20} />
              {unread > 0 && <i />}
            </Link>
            <div className="top-divider" />
            {user ? (
              <>
                <Link to="/settings" className="user-chip">
                  <span className="avatar">
                    {user.photo && (
                      <img
                        src={user.photo}
                        alt={user.name}
                        onError={(e) => {
                          e.currentTarget.hidden = true;
                        }}
                      />
                    )}
                    {user.name
                      .split(" ")
                      .map((x) => x[0])
                      .slice(0, 2)
                      .join("")}
                  </span>
                  <div>
                    <strong>{user.name}</strong>
                    <small>{labels[user.role]}</small>
                  </div>
                  <ChevronDown size={14} />
                </Link>
                <button
                  className="icon-btn logout"
                  title="Keluar"
                  aria-label="Keluar"
                  onClick={async () => {
                    await logout();
                    navigate("/login");
                  }}
                >
                  <LogOut size={17} />
                </button>
              </>
            ) : (
              <Link className="btn primary small" to="/login">
                Masuk
              </Link>
            )}
          </div>
        </header>
        <main key={location.pathname}>
          <Outlet />
        </main>
        <footer className="main-footer">
          <span>PetCare · Perawatan yang lebih dekat.</span>
          <Link to="/help">
            Privasi & Ketentuan <span>↗</span>
          </Link>
        </footer>
      </div>
    </div>
  );
}
