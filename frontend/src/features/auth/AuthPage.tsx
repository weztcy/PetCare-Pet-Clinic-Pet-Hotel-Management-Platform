import { useState } from "react";
import {
  Link,
  useLocation,
  useNavigate,
  useSearchParams,
} from "react-router-dom";
import {
  PawPrint,
  ArrowLeft,
  ArrowRight,
  ShieldCheck,
  Heart,
  Stethoscope,
  Hotel,
} from "lucide-react";
import { DataForm } from "../../components/UI";
import { api } from "../../lib/api";
import { useApp } from "../../lib/context";
export function AuthPage() {
  const location = useLocation(),
    navigate = useNavigate(),
    [q] = useSearchParams();
  const { login, setUser, toast } = useApp();
  const [mode, setMode] = useState(
      location.pathname === "/register"
        ? "register"
        : location.pathname === "/auth"
          ? "action"
          : "login",
    ),
    [email, setEmail] = useState("customer@petcare.test");
  const [done, setDone] = useState("");
  const fields =
    mode === "register"
      ? [
          { name: "name", label: "Nama lengkap", required: true },
          {
            name: "phone",
            label: "Nomor telepon",
            required: true,
            type: "tel",
          },
          { name: "email", label: "Email", required: true, type: "email" },
          {
            name: "password",
            label: "Kata sandi",
            required: true,
            type: "password",
            help: "Minimal 10 karakter.",
          },
        ]
      : mode === "forgot"
        ? [
            {
              name: "email",
              label: "Email terdaftar",
              required: true,
              type: "email",
            },
          ]
        : mode === "action"
          ? q.get("kind") === "reset"
            ? [
                {
                  name: "password",
                  label: "Kata sandi baru",
                  required: true,
                  type: "password",
                  help: "Minimal 10 karakter.",
                },
              ]
            : []
          : [
              { name: "email", label: "Email", required: true, type: "email" },
              {
                name: "password",
                label: "Kata sandi",
                required: true,
                type: "password",
              },
            ];
  async function submit(d: Record<string, any>) {
    if (mode === "forgot") {
      const r = await api("auth/forgot", "POST", d);
      setDone(r.message);
      return;
    }
    if (mode === "action") {
      const r = await api("auth/consume", "POST", {
        ...d,
        token: q.get("token"),
        kind: q.get("kind"),
      });
      setDone(r.message);
      return;
    }
    if (mode === "register") {
      const r = await api("auth/register", "POST", d);
      sessionStorage.setItem("petcare_token", r.token);
      setUser(r.user);
      toast("Akun dibuat. Cek email verifikasi di Mailpit.");
    } else await login(d.email, d.password);
    navigate(
      q.get("next")?.startsWith("/") && !q.get("next")?.startsWith("//")
        ? q.get("next")!
        : "/",
    );
  }
  return (
    <div className="auth-shell">
      <section className="auth-story">
        <Link to="/" className="brand light">
          <span>
            <PawPrint size={28} />
          </span>
          PetCare.
        </Link>
        <div>
          <span className="pill light">
            <Heart size={14} /> Untuk mereka yang selalu ada.
          </span>
          <h1>
            Sahabat kecilmu.
            <br />
            Perhatian besar kami.
          </h1>
          <p>
            Dari pemeriksaan pertama hingga tempat menginap ternyaman. Semua
            kebutuhan mereka, dalam satu tempat.
          </p>
          <img
            src="/assets/cat1.jpg"
            alt="Kucing kesayangan yang nyaman dan sehat"
          />
          <div className="auth-points">
            <span>
              <Stethoscope />
              Klinik terpercaya
            </span>
            <span>
              <Hotel />
              Hotel nyaman
            </span>
            <span>
              <ShieldCheck />
              Data terlindungi
            </span>
          </div>
        </div>
        <small>
          Perawatan yang lebih dekat. Kasih sayang yang lebih besar.
        </small>
      </section>
      <section className="auth-content">
        <Link to="/providers" className="back-link">
          <ArrowLeft size={17} />
          Jelajahi layanan
        </Link>
        <div className="auth-form">
          <div className="eyebrow">SELAMAT DATANG DI PETCARE</div>
          <h1>
            {mode === "register"
              ? "Mulai cerita bahagiamu."
              : mode === "forgot"
                ? "Lupa kata sandi?"
                : mode === "action"
                  ? "Satu langkah lagi."
                  : "Senang bertemu lagi."}
          </h1>
          <p>
            {mode === "login"
              ? "Masuk untuk merawat sahabat kecilmu lebih mudah."
              : mode === "register"
                ? "Buat akun pemilik hewan dan temukan perawatan terbaik."
                : "Kelola akses akun Anda dengan aman."}
          </p>
          {done ? (
            <div className="success-box">
              <ShieldCheck />
              <p>{done}</p>
              <button
                className="btn primary"
                onClick={() => {
                  setMode("login");
                  setDone("");
                }}
              >
                Kembali masuk
              </button>
            </div>
          ) : (
            <DataForm
              key={mode + email}
              fields={fields}
              initial={
                mode === "login" ? { email, password: "PetCare2026!" } : {}
              }
              onSubmit={submit}
              submit={
                mode === "register"
                  ? "Buat akun"
                  : mode === "forgot"
                    ? "Kirim tautan reset"
                    : mode === "action"
                      ? "Konfirmasi"
                      : "Masuk ke PetCare"
              }
            />
          )}{" "}
          {mode === "login" && (
            <button className="text-button" onClick={() => setMode("forgot")}>
              Lupa kata sandi?
            </button>
          )}
          <div className="auth-switch">
            {mode === "login" ? "Belum punya akun?" : "Sudah punya akun?"}{" "}
            <button
              className="text-button"
              onClick={() => {
                setMode(mode === "login" ? "register" : "login");
                setDone("");
              }}
            >
              {mode === "login" ? "Daftar sekarang" : "Masuk"}{" "}
              <ArrowRight size={14} />
            </button>
          </div>
          {mode === "login" && (
            <div className="demo-accounts">
              <span>JELAJAHI DENGAN AKUN DEMO</span>
              <div>
                {[
                  ["Pemilik", "customer"],
                  ["Provider", "provider"],
                  ["Dokter", "doctor"],
                  ["Staf", "staff"],
                  ["Admin", "admin"],
                  ["Super Admin", "superadmin"],
                ].map(([label, role]) => (
                  <button
                    className={email.startsWith(role + "@") ? "selected" : ""}
                    key={role}
                    onClick={() => setEmail(role + "@petcare.test")}
                  >
                    {label}
                  </button>
                ))}
              </div>
              <small>
                Semua akun demo: <code>PetCare2026!</code>
              </small>
            </div>
          )}
        </div>
        <small className="auth-legal">
          Dengan melanjutkan, Anda menyetujui{" "}
          <Link to="/help">Ketentuan Layanan & Kebijakan Privasi</Link>.
        </small>
      </section>
    </div>
  );
}
