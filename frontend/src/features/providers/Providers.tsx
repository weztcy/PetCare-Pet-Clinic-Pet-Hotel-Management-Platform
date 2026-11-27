import { useEffect, useState } from "react";
import {
  Link,
  useNavigate,
  useParams,
  useSearchParams,
} from "react-router-dom";
import {
  Search,
  MapPin,
  Star,
  ShieldCheck,
  ArrowUpRight,
  Stethoscope,
  Hotel,
  Clock,
  Check,
  Phone,
  ArrowLeft,
  CalendarDays,
  SlidersHorizontal,
  Heart,
} from "lucide-react";
import { useApp, useQuery } from "../../lib/context";
import { api, day, money } from "../../lib/api";
import type { Provider, Pet, Resource } from "../../lib/types";
import {
  PageTitle,
  PageControls,
  Panel,
  Loading,
  ErrorState,
  Empty,
  PetImage,
  Modal,
  DataForm,
  usePages,
} from "../../components/UI";
export function Directory() {
  const [params, setParams] = useSearchParams();
  const [q, setQ] = useState(params.get("q") || ""),
    [city, setCity] = useState(params.get("city") || ""),
    [max, setMax] = useState(""),
    [facility, setFacility] = useState("");
  const type = params.get("type") || "";
  useEffect(() => {
    setQ(params.get("q") || "");
    setCity(params.get("city") || "");
    setMax(params.get("max_price") || "");
    setFacility(params.get("facility") || "");
  }, [params]);
  function changeType(value: string) {
    const next = new URLSearchParams(params);
    if (value) next.set("type", value);
    else next.delete("type");
    for (const key of ["check_in", "check_out", "species", "kennel_type"])
      next.delete(key);
    setParams(next);
  }
  const [checkIn, setCheckIn] = useState(params.get("check_in") || ""),
    [checkOut, setCheckOut] = useState(params.get("check_out") || ""),
    [species, setSpecies] = useState(params.get("species") || ""),
    [kennelType, setKennelType] = useState(params.get("kennel_type") || "");
  const { data, error, loading, reload } = useQuery<Provider[]>(
    "providers?" + params.toString(),
  );
  const pages = usePages(data, params.toString(), 9);
  function filter() {
    const n = new URLSearchParams(params);
    for (const [k, v] of Object.entries({
      q,
      city,
      max_price: max,
      facility,
      check_in: type === "hotel" ? checkIn : "",
      check_out: type === "hotel" ? checkOut : "",
      species: type === "hotel" ? species : "",
      kennel_type: type === "hotel" ? kennelType : "",
    })) {
      if (v) n.set(k, v);
      else n.delete(k);
    }
    setParams(n);
  }
  return (
    <>
      <PageTitle
        eyebrow="PENYEDIA PILIHAN PETCARE"
        title={
          type === "clinic"
            ? "Perawatan terbaik, lebih dekat."
            : type === "hotel"
              ? "Rumah kedua untuk sahabatmu."
              : "Temukan perawatan yang tepat."
        }
        description="Jelajahi penyedia terverifikasi dan pilih yang paling sesuai dengan kebutuhan mereka."
      />
      <div className="directory-banner">
        <span>
          <Heart size={20} />
        </span>
        <div>
          <strong>Karena mereka layak mendapatkan yang terbaik.</strong>
          <p>Kenali fasilitas, tim, harga, dan kebijakan sebelum memesan.</p>
        </div>
        <ShieldCheck size={46} />
      </div>
      <div className="directory-tabs">
        <button
          className={!type ? "selected" : ""}
          onClick={() => {
            changeType("");
          }}
        >
          Semua penyedia
        </button>
        <button
          className={type === "clinic" ? "selected" : ""}
          onClick={() => {
            changeType("clinic");
          }}
        >
          <Stethoscope size={17} />
          Klinik hewan
        </button>
        <button
          className={type === "hotel" ? "selected" : ""}
          onClick={() => {
            changeType("hotel");
          }}
        >
          <Hotel size={17} />
          Pet hotel
        </button>
      </div>
      <form
        className="directory-filters"
        onSubmit={(e) => {
          e.preventDefault();
          filter();
        }}
      >
        <div className="search-input">
          <Search size={18} />
          <input
            aria-label="Nama atau layanan"
            placeholder="Cari nama penyedia atau layanan…"
            value={q}
            onChange={(e) => setQ(e.target.value)}
          />
        </div>
        <div className="search-input">
          <MapPin size={18} />
          <input
            aria-label="Lokasi"
            placeholder="Kota atau lokasi"
            value={city}
            onChange={(e) => setCity(e.target.value)}
          />
        </div>
        <select
          aria-label="Harga maksimal"
          value={max}
          onChange={(e) => setMax(e.target.value)}
        >
          <option value="">Semua harga</option>
          <option value="150000">Hingga Rp150.000</option>
          <option value="250000">Hingga Rp250.000</option>
          <option value="500000">Hingga Rp500.000</option>
        </select>
        <select
          aria-label="Fasilitas"
          value={facility}
          onChange={(e) => setFacility(e.target.value)}
        >
          <option value="">Semua fasilitas</option>
          <option>AC</option>
          <option>CCTV</option>
          <option>Laboratorium</option>
          <option>Area bermain</option>
        </select>
        <button className="btn primary">
          <SlidersHorizontal size={16} />
          Cari
        </button>
      </form>
      {type === "hotel" && (
        <form
          className="hotel-date-filters"
          onSubmit={(e) => {
            e.preventDefault();
            filter();
          }}
        >
          <label>
            Check-in
            <input
              required
              type="date"
              min={day()}
              value={checkIn}
              onChange={(e) => setCheckIn(e.target.value)}
            />
          </label>
          <label>
            Check-out
            <input
              required
              type="date"
              min={checkIn || day()}
              value={checkOut}
              onChange={(e) => setCheckOut(e.target.value)}
            />
          </label>
          <label>
            Spesies
            <select
              value={species}
              onChange={(e) => setSpecies(e.target.value)}
            >
              <option value="">Semua spesies</option>
              {["Kucing", "Anjing", "Kelinci", "Burung"].map((s) => (
                <option key={s}>{s}</option>
              ))}
            </select>
          </label>
          <label>
            Tipe kandang
            <input
              placeholder="Contoh: Cat Suite"
              value={kennelType}
              onChange={(e) => setKennelType(e.target.value)}
            />
          </label>
          <button className="btn secondary">Cek ketersediaan</button>
        </form>
      )}
      <div className="results-info">
        <strong>{data?.length || 0} penyedia ditemukan</strong>
        <span>
          <ShieldCheck size={15} />
          Semua telah terverifikasi
        </span>
      </div>
      {loading ? (
        <Loading />
      ) : error ? (
        <ErrorState error={error} retry={reload} />
      ) : data?.length ? (
        <div className="directory-grid">
          {pages.items.map((p) => (
            <Link
              className="provider-card"
              key={p.id}
              to={"/providers/" + p.id}
            >
              <div className="provider-cover">
                <PetImage src={p.image} name={p.name} />
                <span className="verified-label">
                  <ShieldCheck size={14} />
                  Terverifikasi
                </span>
                <span className="provider-type">
                  {p.type === "clinic"
                    ? "Klinik Hewan"
                    : p.type === "hotel"
                      ? "Pet Hotel"
                      : "Klinik & Hotel"}
                </span>
              </div>
              <div className="provider-card-body">
                <div className="provider-rating">
                  <Star size={14} />
                  {Number(p.rating) > 0 ? Number(p.rating).toFixed(1) : "Baru"}
                  <span>· Penyedia PetCare</span>
                </div>
                <h2>{p.name}</h2>
                <p className="location">
                  <MapPin size={14} />
                  {p.city}
                </p>
                <p className="provider-description">{p.description}</p>
                <div className="facility-tags">
                  {p.facilities?.slice(0, 3).map((f) => (
                    <span key={f}>{f}</span>
                  ))}
                </div>
                <div className="provider-card-footer">
                  <div>
                    <small>Mulai dari</small>
                    <strong>
                      {money(p.min_price)}
                      <small>
                        {" "}
                        / {type === "hotel" || p.type === "hotel" ? "malam" : "layanan"}
                      </small>
                    </strong>
                  </div>
                  <span className="round-arrow">
                    <ArrowUpRight size={19} />
                  </span>
                </div>
              </div>
            </Link>
          ))}
        </div>
      ) : (
        <Empty
          title="Penyedia belum ditemukan"
          text="Coba kata kunci lain atau perluas area pencarian."
          action={
            <button
              className="btn secondary"
              onClick={() => {
                setParams({});
                setQ("");
                setCity("");
                setMax("");
                setFacility("");
              }}
            >
              Hapus filter
            </button>
          }
        />
      )}
      {!loading && !error && <PageControls {...pages} />}
    </>
  );
}
export function ProviderDetail() {
  const { id } = useParams();
  const {
    data: p,
    error,
    loading,
    reload,
  } = useQuery<Provider>("providers/" + id);
  const [booking, setBooking] = useState<string | null>(null),
    [tab, setTab] = useState("services");
  const [chosenService, setChosenService] = useState<number | undefined>(),
    [chosenDoctor, setChosenDoctor] = useState<number | undefined>();
  const { user } = useApp(),
    nav = useNavigate();
  if (loading) return <Loading />;
  if (error || !p) return <ErrorState error={error} retry={reload} />;
  const select = (kind: string, serviceId?: number, doctorId?: number) => {
    if (!user) {
      nav("/login?next=" + encodeURIComponent("/providers/" + id));
      return;
    }
    if (user.role !== "customer") return;
    setChosenService(serviceId);
    setChosenDoctor(doctorId);
    setBooking(kind);
  };
  return (
    <>
      <Link className="back-link" to="/providers">
        <ArrowLeft size={16} />
        Kembali ke pencarian
      </Link>
      <div className="provider-detail-hero">
        <PetImage src={p.image} name={p.name} />
        <div>
          <span className="pill">
            <ShieldCheck size={15} /> Penyedia terverifikasi
          </span>
          <h1>{p.name}</h1>
          <p>
            <MapPin size={17} />
            {p.address}
          </p>
          <div>
            <span>
              <Star size={16} />
              {Number(p.rating) > 0 ? Number(p.rating).toFixed(1) : "Baru"}
            </span>
            <span>
              <Clock size={16} />
              {p.hours}
            </span>
          </div>
        </div>
      </div>
      <div className="detail-columns">
        <div>
          <div className="tabs">
            <button
              className={tab === "services" ? "selected" : ""}
              onClick={() => setTab("services")}
            >
              Layanan & fasilitas
            </button>
            <button
              className={tab === "team" ? "selected" : ""}
              onClick={() => setTab("team")}
            >
              Tim dokter
            </button>
            <button
              className={tab === "reviews" ? "selected" : ""}
              onClick={() => setTab("reviews")}
            >
              Ulasan ({p.reviews.length})
            </button>
          </div>
          {tab === "services" ? (
            <>
              <Panel title="Kenali tempat ini">
                <p className="body-copy">{p.description}</p>
                <div className="facility-tags large">
                  {p.facilities.map((f) => (
                    <span key={f}>
                      <Check size={15} />
                      {f}
                    </span>
                  ))}
                </div>
              </Panel>
              {p.services.filter((s) => Number(s.active)).length > 0 && (
                <Panel
                  title="Layanan klinik"
                  sub="Pilih layanan, lalu periksa slot dokter yang tersedia."
                >
                  {p.services
                    .filter((s) => Number(s.active))
                    .map((s) => (
                      <div className="service-row" key={s.id}>
                        <span className="service-symbol mint">
                          <Stethoscope size={23} />
                        </span>
                        <div>
                          <h3>{s.name}</h3>
                          <p>{s.description}</p>
                          <small>
                            <Clock size={13} />
                            {s.duration} menit · {s.requirements}
                          </small>
                        </div>
                        <div className="service-row-price">
                          <strong>{money(s.price)}</strong>
                          <button
                            disabled={!!user && user.role !== "customer"}
                            className="btn secondary small"
                            onClick={() => select("clinic", s.id)}
                          >
                            Pilih layanan
                          </button>
                        </div>
                      </div>
                    ))}
                </Panel>
              )}
              {p.kennels.filter((s) => Number(s.active)).length > 0 && (
                <Panel
                  title="Pilihan kamar"
                  sub="Satu hewan per kandang. Ketersediaan diperiksa untuk setiap malam."
                >
                  {p.kennels
                    .filter((s) => Number(s.active))
                    .map((k) => (
                      <div className="service-row" key={k.id}>
                        <span className="service-symbol peach">
                          <Hotel size={23} />
                        </span>
                        <div>
                          <h3>{k.name}</h3>
                          <p>
                            {k.species} · {k.size}
                          </p>
                          <small>{k.facilities.join(" · ")}</small>
                        </div>
                        <div className="service-row-price">
                          <strong>
                            {money(k.price)}
                            <small>/ malam</small>
                          </strong>
                          <button
                            disabled={!!user && user.role !== "customer"}
                            className="btn secondary small"
                            onClick={() => select("hotel")}
                          >
                            Cek kamar
                          </button>
                        </div>
                      </div>
                    ))}
                </Panel>
              )}
            </>
          ) : tab === "team" ? (
            <Panel title="Mereka yang merawat sahabatmu">
              {p.doctors.length ? (
                p.doctors
                  .filter((d) => Number(d.active))
                  .map((d) => (
                    <div className="doctor-row" key={d.id}>
                      <PetImage src={d.image} name={d.name} />
                      <div>
                        <h3>{d.name}</h3>
                        <span>{d.specialization}</span>
                        <p>{d.bio}</p>
                        <button
                          className="text-button"
                          onClick={() => select("clinic", undefined, d.id)}
                        >
                          Lihat jadwal tersedia <ArrowUpRight size={14} />
                        </button>
                      </div>
                    </div>
                  ))
              ) : (
                <Empty
                  title="Tidak ada dokter terdaftar"
                  text="Penyedia ini berfokus pada layanan penitipan."
                />
              )}
            </Panel>
          ) : (
            <Panel title="Cerita pemilik hewan">
              {p.reviews.length ? (
                p.reviews.map((r: Resource, i) => (
                  <div key={i} className="review">
                    <div>
                      <span className="avatar small">{r.name[0]}</span>
                      <strong>{r.name}</strong>
                      <span className="review-stars">
                        {"★".repeat(Number(r.rating))}
                      </span>
                    </div>
                    <p>{r.comment}</p>
                    {r.reply && (
                      <blockquote>Balasan penyedia: {r.reply}</blockquote>
                    )}
                  </div>
                ))
              ) : (
                <Empty
                  title="Belum ada ulasan"
                  text="Ulasan berasal dari pemesanan yang sudah selesai."
                />
              )}
            </Panel>
          )}
        </div>
        <aside>
          <Panel title="Siap merawat sahabatmu?" className="booking-sidebar">
            <p>Pilih layanan dan jadwal yang nyaman untuk mereka.</p>
            {p.services.length > 0 && (
              <button
                className="btn primary full-width"
                onClick={() => select("clinic")}
              >
                <Stethoscope size={17} />
                Buat janji konsultasi
              </button>
            )}
            {p.kennels.length > 0 && (
              <button
                className="btn secondary full-width"
                onClick={() => select("hotel")}
              >
                <Hotel size={17} />
                Reservasi pet hotel
              </button>
            )}
            <div className="divider" />
            <div className="info-line">
              <Phone size={17} />
              <div>
                <small>Hubungi penyedia</small>
                <a href={"tel:" + p.phone}>{p.phone}</a>
              </div>
            </div>
            <div className="info-line">
              <Clock size={17} />
              <div>
                <small>Jam operasional</small>
                <span>{p.hours}</span>
              </div>
            </div>
            <div className="info-note">
              Jam buka tidak menjamin slot tersedia. Periksa kalender saat
              memesan.
            </div>
          </Panel>
          <Panel title="Kebijakan pemesanan">
            <p className="body-copy">{p.policy}</p>
            <small>Zona waktu penyedia: {p.timezone}</small>
          </Panel>
        </aside>
      </div>
      {booking && (
        <BookingModal
          provider={p}
          kind={booking}
          initialService={chosenService}
          initialDoctor={chosenDoctor}
          onClose={() => setBooking(null)}
        />
      )}
    </>
  );
}
export function BookingModal({
  provider: p,
  kind,
  onClose,
  existing,
  initialService,
  initialDoctor,
}: {
  provider: Provider;
  kind: string;
  onClose: () => void;
  existing?: number;
  initialService?: number;
  initialDoctor?: number;
}) {
  const { data: pets } = useQuery<Pet[]>("pets");
  const [values, setValues] = useState<any>({
    pet_id: "",
    service_id:
      initialService || p.services?.find((s) => Number(s.active))?.id || "",
    doctor_id:
      initialDoctor || p.doctors?.find((d) => Number(d.active))?.id || "",
    date: day(1),
    check_in: day(1),
    check_out: day(3),
    kennel_id: "",
    notes: "",
    emergency_contact: "",
    addon_ids: [],
  });
  const [busy, setBusy] = useState(false),
    [error, setError] = useState(""),
    [slot, setSlot] = useState<Resource | null>(null);
  const nav = useNavigate();
  const { toast } = useApp();
  const query =
    kind === "clinic"
      ? `providers/${p.id}/slots?date=${values.date}&doctor_id=${values.doctor_id}&service_id=${values.service_id}${existing ? "&exclude=" + existing : ""}`
      : `providers/${p.id}/availability?check_in=${values.check_in}&check_out=${values.check_out}`;
  const {
    data: availability,
    loading,
    error: availabilityError,
  } = useQuery<Resource[]>(query);
  const room = availability?.find(
    (k) => Number(k.id) === Number(values.kennel_id),
  );
  const service = p.services?.find(
    (s) => Number(s.id) === Number(values.service_id),
  );
  const amount =
    kind === "clinic"
      ? service?.price
      : Number(room?.total || 0) +
        (p.addons || [])
          .filter((a) => values.addon_ids.includes(a.id))
          .reduce((sum, a) => sum + Number(a.price), 0);
  const update = (k: string, v: string) => {
    setValues({ ...values, [k]: v });
    if (["service_id", "doctor_id", "date"].includes(k)) setSlot(null);
  };
  async function send(e: React.FormEvent) {
    e.preventDefault();
    setBusy(true);
    setError("");
    try {
      if (existing) {
        await api("bookings/" + existing + "/reschedule", "POST", {
          ...values,
          start_at: slot?.start_at,
          reason: values.notes,
        });
        toast("Jadwal berhasil diperbarui.");
        onClose();
        return;
      }
      const b = await api("bookings", "POST", {
        ...values,
        kind,
        provider_id: p.id,
        start_at: slot?.start_at,
        idempotency_key: crypto.randomUUID(),
      });
      nav("/bookings/" + b.id);
      onClose();
    } catch (e) {
      setError((e as Error).message);
    } finally {
      setBusy(false);
    }
  }
  return (
    <Modal
      title={
        existing
          ? "Jadwalkan ulang konsultasi"
          : kind === "clinic"
            ? "Buat janji konsultasi"
            : "Reservasi pet hotel"
      }
      wide
      onClose={onClose}
    >
      <div className="booking-modal-provider">
        <span className="service-symbol mint">
          {kind === "clinic" ? <Stethoscope /> : <Hotel />}
        </span>
        <div>
          <strong>{p.name}</strong>
          <small>
            <MapPin size={13} />
            {p.city} · {p.timezone}
          </small>
        </div>
      </div>
      <form onSubmit={send}>
        <div className="form-grid">
          {!existing && (
            <label className="field full">
              <span>Pilih hewan *</span>
              <select
                required
                value={values.pet_id}
                onChange={(e) => update("pet_id", e.target.value)}
              >
                <option value="">Pilih sahabat kecilmu</option>
                {pets
                  ?.filter((p) => !Number(p.archived))
                  .map((pet) => (
                    <option value={pet.id} key={pet.id}>
                      {pet.name} · {pet.species} ({pet.breed})
                    </option>
                  ))}
              </select>
              {!pets?.length && (
                <Link className="text-link" to="/pets">
                  Tambahkan profil hewan terlebih dahulu
                </Link>
              )}
            </label>
          )}
          {kind === "clinic" ? (
            <>
              <label className="field">
                <span>Layanan *</span>
                <select
                  disabled={!!existing}
                  value={values.service_id}
                  onChange={(e) => update("service_id", e.target.value)}
                >
                  {p.services
                    .filter((s) => Number(s.active))
                    .map((s) => (
                      <option key={s.id} value={s.id}>
                        {s.name} · {money(s.price)}
                      </option>
                    ))}
                </select>
              </label>
              <label className="field">
                <span>Dokter *</span>
                <select
                  value={values.doctor_id}
                  onChange={(e) => update("doctor_id", e.target.value)}
                >
                  {p.doctors
                    .filter((d) => Number(d.active))
                    .map((d) => (
                      <option key={d.id} value={d.id}>
                        {d.name}
                      </option>
                    ))}
                </select>
              </label>
              <label className="field full">
                <span>Tanggal konsultasi *</span>
                <input
                  required
                  type="date"
                  min={day()}
                  value={values.date}
                  onChange={(e) => update("date", e.target.value)}
                />
              </label>
              <div className="field full">
                <span>Pilih waktu tersedia *</span>
                {loading ? (
                  <Loading />
                ) : availabilityError ? (
                  <p className="form-error">{availabilityError}</p>
                ) : (
                  <div className="slot-grid">
                    {availability
                      ?.filter((s) => s.available > 0)
                      .map((s, i) => (
                        <button
                          className={
                            slot?.start_at === s.start_at ? "selected" : ""
                          }
                          type="button"
                          key={i}
                          onClick={() => setSlot(s)}
                        >
                          {s.label}
                        </button>
                      ))}
                    {!availability?.some((s) => s.available > 0) && (
                      <p className="muted">
                        Tidak ada slot tersedia. Pilih tanggal atau dokter lain.
                      </p>
                    )}
                  </div>
                )}
              </div>
            </>
          ) : (
            <>
              <label className="field">
                <span>Check-in *</span>
                <input
                  required
                  type="date"
                  min={day()}
                  value={values.check_in}
                  onChange={(e) => update("check_in", e.target.value)}
                />
              </label>
              <label className="field">
                <span>Check-out *</span>
                <input
                  required
                  type="date"
                  min={values.check_in}
                  value={values.check_out}
                  onChange={(e) => update("check_out", e.target.value)}
                />
              </label>
              <label className="field full">
                <span>Tipe kandang *</span>
                <select
                  required
                  value={values.kennel_id}
                  onChange={(e) => update("kennel_id", e.target.value)}
                >
                  <option value="">Pilih kamar tersedia</option>
                  {availability?.map((k) => (
                    <option key={k.id} value={k.id} disabled={k.available < 1}>
                      {k.name} · {k.species} · {k.available} tersedia ·{" "}
                      {money(k.price)}/malam
                    </option>
                  ))}
                </select>
                {availabilityError && (
                  <small className="form-error">{availabilityError}</small>
                )}
              </label>
              {room && (
                <div className="full room-calendar">
                  {room.calendar.map((c: any) => (
                    <span key={c.date}>
                      {c.date.slice(5)}
                      <strong>{c.available} unit</strong>
                    </span>
                  ))}
                </div>
              )}
              <div className="field full">
                <span>Layanan tambahan (opsional)</span>
                <div className="addon-list">
                  {p.addons
                    ?.filter((a) => Number(a.active))
                    .map((a) => (
                      <label className="checkbox" key={a.id}>
                        <input
                          type="checkbox"
                          checked={values.addon_ids.includes(a.id)}
                          onChange={(e) =>
                            setValues({
                              ...values,
                              addon_ids: e.target.checked
                                ? [...values.addon_ids, a.id]
                                : values.addon_ids.filter(
                                    (id: number) => id !== a.id,
                                  ),
                            })
                          }
                        />
                        {a.name} · {money(a.price)}
                      </label>
                    ))}
                  {!p.addons?.length && (
                    <small>Tidak ada add-on tersedia.</small>
                  )}
                </div>
              </div>
              <label className="field full">
                <span>Kontak darurat *</span>
                <input
                  required
                  value={values.emergency_contact}
                  onChange={(e) => update("emergency_contact", e.target.value)}
                  placeholder="Nama dan nomor telepon yang dapat dihubungi"
                />
              </label>
            </>
          )}
          <label className="field full">
            <span>
              {existing
                ? "Alasan penjadwalan ulang *"
                : "Keluhan / kebutuhan khusus"}
            </span>
            <textarea
              required={!!existing}
              rows={3}
              maxLength={5000}
              value={values.notes}
              onChange={(e) => update("notes", e.target.value)}
              placeholder="Ceritakan hal yang perlu diketahui penyedia…"
            />
          </label>
        </div>
        {!existing && (
          <div className="booking-estimate">
            <span>
              Estimasi total{" "}
              {kind === "hotel" && room ? `· ${room.nights} malam` : ""}
            </span>
            <strong>{money(amount)}</strong>
          </div>
        )}
        <p className="info-note">
          {existing
            ? "Slot baru diperiksa ulang saat disimpan."
            : p.policy + " Slot/kandang ditahan 15 menit saat checkout."}
        </p>
        {error && (
          <p className="form-error" role="alert">
            {error}
          </p>
        )}
        <div className="form-actions">
          <button
            type="submit"
            disabled={busy || loading || (kind === "clinic" ? !slot : !room)}
            className="btn primary"
          >
            {busy
              ? "Memproses…"
              : existing
                ? "Simpan jadwal baru"
                : "Lanjut ke checkout"}
            <ArrowUpRight size={16} />
          </button>
        </div>
      </form>
    </Modal>
  );
}
