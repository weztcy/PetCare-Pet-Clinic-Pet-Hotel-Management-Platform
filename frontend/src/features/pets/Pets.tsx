import { useState } from "react";
import { Link, useParams } from "react-router-dom";
import {
  Plus,
  PawPrint,
  ArrowUpRight,
  Heart,
  Edit3,
  Archive,
  FileText,
  Upload,
  Syringe,
  Activity,
  CalendarDays,
  Download,
  ShieldCheck,
} from "lucide-react";
import { api, dateLabel, day, downloadFile } from "../../lib/api";
import { useApp, useQuery } from "../../lib/context";
import type { Pet, Resource } from "../../lib/types";
import {
  PageTitle,
  PageControls,
  Panel,
  Modal,
  DataForm,
  Loading,
  ErrorState,
  Empty,
  PetImage,
  SearchInput,
  usePages,
} from "../../components/UI";
import type { Field } from "../../components/UI";
const petFields: Field[] = [
  { name: "name", label: "Nama hewan", required: true },
  {
    name: "species",
    label: "Spesies",
    required: true,
    options: ["Kucing", "Anjing", "Kelinci", "Burung", "Lainnya"].map((x) => ({
      label: x,
      value: x,
    })),
  },
  { name: "breed", label: "Ras", required: true },
  {
    name: "birth_date",
    label: "Tanggal lahir / perkiraan",
    type: "date",
    required: true,
    max: day(),
  },
  {
    name: "sex",
    label: "Jenis kelamin",
    required: true,
    options: [
      { label: "Betina", value: "female" },
      { label: "Jantan", value: "male" },
    ],
  },
  {
    name: "weight",
    label: "Berat badan (kg)",
    type: "number",
    required: true,
    min: 0.01,
    max: 500,
    step: 0.01,
  },
  { name: "image", label: "URL foto (HTTPS)", type: "url", wide: true },
  { name: "allergies", label: "Alergi", type: "textarea" },
  {
    name: "conditions",
    label: "Kondisi khusus / riwayat penyakit",
    type: "textarea",
  },
  { name: "medications", label: "Obat yang digunakan", type: "textarea" },
  { name: "notes", label: "Catatan pemilik", type: "textarea" },
];
export function PetForm({
  pet,
  onClose,
  onSaved,
}: {
  pet?: Pet;
  onClose: () => void;
  onSaved: () => void;
}) {
  const { toast } = useApp();
  const { data: content } = useQuery<any>("content");
  const initial = pet
    ? { ...pet, image: pet.image?.startsWith("/") ? "" : pet.image }
    : { species: "Kucing", sex: "female" };
  return (
    <Modal
      title={pet ? "Perbarui profil " + pet.name : "Kenalkan sahabat kecilmu"}
      wide
      onClose={onClose}
    >
      <p className="modal-intro">
        Data dari pemilik membantu penyedia memahami kebutuhan hewan. Catatan
        profesional disimpan terpisah.
      </p>
      <DataForm
        fields={petFields.map((f) =>
          f.name === "species"
            ? {
                ...f,
                options: (
                  content?.categories || [
                    "Kucing",
                    "Anjing",
                    "Kelinci",
                    "Burung",
                    "Lainnya",
                  ]
                ).map((s: string) => ({ label: s, value: s })),
              }
            : f,
        )}
        initial={initial}
        submit={pet ? "Simpan perubahan" : "Tambahkan hewan"}
        onSubmit={async (d) => {
          await api(pet ? "pets/" + pet.id : "pets", pet ? "PATCH" : "POST", {
            ...d,
            image:
              d.image || (pet?.image?.startsWith("/assets/") ? pet.image : ""),
          });
          toast("Profil hewan berhasil disimpan.");
          onSaved();
          onClose();
        }}
      />
    </Modal>
  );
}
export function PetsPage() {
  const { user } = useApp();
  const { data, error, loading, reload } = useQuery<Pet[]>("pets");
  const [q, setQ] = useState(""),
    [archived, setArchived] = useState(false),
    [modal, setModal] = useState(false);
  const rows = data?.filter(
    (p) =>
      (p.name + " " + p.breed + " " + p.species)
        .toLowerCase()
        .includes(q.toLowerCase()) &&
      (archived || !Number(p.archived)),
  );
  const pages = usePages(rows, q + "|" + archived, 12);
  return (
    <>
      <PageTitle
        eyebrow="SAHABAT KECIL, KASIH SAYANG BESAR"
        title={
          user?.role === "customer"
            ? "Hewan kesayanganmu."
            : "Data hewan terlayani."
        }
        description={
          user?.role === "customer"
            ? "Setiap profil menyimpan cerita, kebutuhan, dan perjalanan kesehatan mereka."
            : "Hewan yang terhubung dengan layanan dan kewenangan Anda."
        }
        action={
          user?.role === "customer" && (
            <button className="btn primary" onClick={() => setModal(true)}>
              <Plus size={18} />
              Tambah hewan
            </button>
          )
        }
      />
      <div className="list-toolbar">
        <SearchInput
          value={q}
          onChange={setQ}
          placeholder="Cari nama, ras, atau spesies…"
        />
        <label className="checkbox">
          <input
            type="checkbox"
            checked={archived}
            onChange={(e) => setArchived(e.target.checked)}
          />
          Tampilkan arsip
        </label>
        <span>{rows?.length || 0} sahabat terdaftar</span>
      </div>
      {loading ? (
        <Loading />
      ) : error ? (
        <ErrorState error={error} retry={reload} />
      ) : rows?.length ? (
        <div className="pets-grid">
          {pages.items.map((p) => (
            <Link className="pet-profile-card" to={"/pets/" + p.id} key={p.id}>
              <div className="pet-profile-cover">
                <PetImage src={p.image} name={p.name} />
                <span className="pet-gender">
                  {p.sex === "female" ? "♀ Betina" : "♂ Jantan"}
                </span>
                {Number(p.archived) > 0 && (
                  <span className="archived-label">Diarsipkan</span>
                )}
              </div>
              <div>
                <span className="provider-category">{p.species}</span>
                <h2>
                  {p.name}
                  <ArrowUpRight size={21} />
                </h2>
                <p>{p.breed}</p>
                <div className="pet-details">
                  <span>
                    <small>BERAT</small>
                    <strong>{p.weight} kg</strong>
                  </span>
                  <span>
                    <small>LAHIR</small>
                    <strong>{dateLabel(p.birth_date)}</strong>
                  </span>
                </div>
                <div className="pet-card-footer">
                  <Heart size={15} />
                  Lihat profil & riwayat kesehatan
                  <ArrowUpRight size={17} />
                </div>
              </div>
            </Link>
          ))}
        </div>
      ) : (
        <Empty
          title="Belum ada profil hewan"
          text="Tambahkan hewan untuk mulai memesan layanan dan mencatat kebutuhan mereka."
          action={
            user?.role === "customer" && (
              <button className="btn primary" onClick={() => setModal(true)}>
                Tambah profil pertama
              </button>
            )
          }
        />
      )}
      {!loading && !error && <PageControls {...pages} />}
      {modal && <PetForm onClose={() => setModal(false)} onSaved={reload} />}
    </>
  );
}
export function PetDetail() {
  const { id } = useParams();
  const { data, error, loading, reload } = useQuery<any>("pets/" + id);
  const { user, toast } = useApp();
  const [edit, setEdit] = useState(false),
    [tab, setTab] = useState("records"),
    [uploading, setUploading] = useState(false),
    [archive, setArchive] = useState(false);
  if (loading) return <Loading />;
  if (error || !data) return <ErrorState error={error} retry={reload} />;
  const p: Pet = data.pet;
  const owner = Number(p.owner_id) === Number(user?.id);
  async function upload(file: File) {
    setUploading(true);
    try {
      const fd = new FormData();
      fd.append("file", file);
      fd.append("pet_id", String(id));
      await api("files", "POST", fd);
      toast("Dokumen berhasil diunggah.");
      reload();
    } catch (e) {
      toast((e as Error).message, true);
    } finally {
      setUploading(false);
    }
  }
  return (
    <>
      <Link to="/pets" className="back-link">
        ← Kembali ke daftar hewan
      </Link>
      <div className="pet-detail-heading">
        <PetImage src={p.image} name={p.name} />
        <div>
          <span className="eyebrow">
            {p.species} · {p.breed}
          </span>
          <h1>
            Kenali {p.name}
            <PawPrint size={27} />
          </h1>
          <p>
            {p.sex === "female" ? "Betina" : "Jantan"} · {p.weight} kg · Lahir{" "}
            {dateLabel(p.birth_date)}
          </p>
          <small>
            Terakhir diperbarui {dateLabel(p.updated_at || data.pet.created_at)}
          </small>
        </div>
        {owner && (
          <div className="button-group">
            <button className="btn secondary" onClick={() => setEdit(true)}>
              <Edit3 size={16} />
              Edit profil
            </button>
            <button
              className="icon-btn"
              title="Arsipkan hewan"
              aria-label="Arsipkan hewan"
              onClick={() => setArchive(true)}
            >
              <Archive size={19} />
            </button>
          </div>
        )}
      </div>
      <div className="detail-columns">
        <div>
          <div className="tabs">
            <button
              className={tab === "records" ? "selected" : ""}
              onClick={() => setTab("records")}
            >
              <Activity size={16} />
              Riwayat pemeriksaan
            </button>
            <button
              className={tab === "vaccines" ? "selected" : ""}
              onClick={() => setTab("vaccines")}
            >
              <Syringe size={16} />
              Vaksinasi
            </button>
            <button
              className={tab === "files" ? "selected" : ""}
              onClick={() => setTab("files")}
            >
              <FileText size={16} />
              Dokumen
            </button>
          </div>
          {tab === "records" ? (
            <Panel
              title="Perjalanan kesehatan"
              sub="Catatan profesional dari dokter yang menangani."
            >
              {data.records.length ? (
                data.records.map((r: Resource) => (
                  <MedicalCard record={r} key={r.id} />
                ))
              ) : (
                <Empty
                  title="Belum ada catatan pemeriksaan"
                  text="Catatan akan muncul setelah dokter mempublikasikan hasil kunjungan."
                />
              )}
            </Panel>
          ) : tab === "vaccines" ? (
            <Panel title="Vaksinasi & pengingat">
              {data.vaccinations.length ? (
                data.vaccinations.map((v: Resource) => (
                  <div className="vaccination-card" key={v.id}>
                    <span className="service-symbol peach">
                      <Syringe size={23} />
                    </span>
                    <div>
                      <h3>{v.vaccine_name}</h3>
                      <p>
                        Diberikan {dateLabel(v.administered_at)} · {v.author}
                      </p>
                      <small>
                        {v.provider_name} · Batch {v.batch || "—"}
                      </small>
                      <div className="next-vaccine">
                        <CalendarDays size={14} />
                        Jadwal berikutnya: {dateLabel(v.next_due_at)}
                      </div>
                    </div>
                  </div>
                ))
              ) : (
                <Empty
                  title="Belum ada vaksin tercatat"
                  text="Dokter atau staf berwenang mencatat vaksin setelah kunjungan."
                />
              )}
              <p className="info-note">
                Pengingat membantu memantau jadwal. Konfirmasikan kebutuhan
                vaksin dengan dokter hewan.
              </p>
            </Panel>
          ) : (
            <Panel
              title="Dokumen kesehatan"
              sub="Buku vaksin dan hasil pemeriksaan. JPG, PNG, atau PDF, maksimal 5 MB."
            >
              {owner && (
                <label className="upload-zone">
                  <Upload size={24} />
                  <strong>
                    {uploading ? "Mengunggah…" : "Pilih dokumen untuk diunggah"}
                  </strong>
                  <input
                    type="file"
                    accept=".jpg,.jpeg,.png,.pdf"
                    disabled={uploading}
                    onChange={(e) => {
                      if (e.target.files?.[0]) upload(e.target.files[0]);
                      e.target.value = "";
                    }}
                  />
                </label>
              )}
              {data.files.length ? (
                data.files.map((f: Resource) => (
                  <button
                    className="file-row"
                    key={f.id}
                    onClick={() =>
                      downloadFile(f.id, f.filename).catch((e) =>
                        toast(e.message, true),
                      )
                    }
                  >
                    <FileText />
                    <div>
                      <strong>{f.filename}</strong>
                      <small>
                        {Math.round(f.size / 1024)} KB ·{" "}
                        {dateLabel(f.created_at)}
                      </small>
                    </div>
                    <Download size={18} />
                  </button>
                ))
              ) : (
                <Empty
                  title="Belum ada dokumen"
                  text="Dokumen yang diunggah disimpan secara privat."
                />
              )}
            </Panel>
          )}
        </div>
        <aside>
          <Panel
            title="Catatan dari pemilik"
            action={<span className="mini-label">INPUT PEMILIK</span>}
          >
            <div className="health-note">
              <strong>Alergi</strong>
              <p>{p.allergies || "Belum diisi"}</p>
              <strong>Kondisi khusus</strong>
              <p>{p.conditions || "Belum diisi"}</p>
              <strong>Obat yang digunakan</strong>
              <p>{p.medications || "Tidak ada"}</p>
              <strong>Catatan penting</strong>
              <p>{p.notes || "Belum diisi"}</p>
            </div>
          </Panel>
          <div className="care-tip">
            <Heart size={25} />
            <h3>Waktunya perhatian ekstra?</h3>
            <p>Jadwalkan pemeriksaan dengan dokter hewan terpercaya.</p>
            <Link className="btn primary small" to="/providers?type=clinic">
              Cari klinik
              <ArrowUpRight size={16} />
            </Link>
          </div>
        </aside>
      </div>
      {edit && (
        <PetForm pet={p} onClose={() => setEdit(false)} onSaved={reload} />
      )}{" "}
      {archive && (
        <Modal
          title={
            Number(p.archived)
              ? "Aktifkan kembali profil"
              : "Arsipkan profil hewan"
          }
          onClose={() => setArchive(false)}
        >
          <p className="modal-intro">
            Riwayat kesehatan dan transaksi tetap tersimpan. Profil yang
            diarsipkan tidak dapat digunakan untuk pemesanan baru.
          </p>
          <button
            className="btn primary"
            onClick={async () => {
              try {
                await api("pets/" + p.id, "PATCH", {
                  ...p,
                  image: p.image?.startsWith("/") ? "" : p.image,
                  archived: Number(p.archived) ? 0 : 1,
                });
                setArchive(false);
                reload();
                toast("Status profil diperbarui.");
              } catch (e) {
                toast((e as Error).message, true);
              }
            }}
          >
            {Number(p.archived) ? "Aktifkan profil" : "Arsipkan profil"}
          </button>
        </Modal>
      )}
    </>
  );
}
export function MedicalCard({ record: r }: { record: Resource }) {
  return (
    <article className="medical-card">
      <div className="medical-card-header">
        <span className="medical-date">
          <Activity size={16} />
          {dateLabel(r.created_at)}
        </span>
        <span className="mini-label">
          <ShieldCheck size={12} />
          {r.revision_of
            ? "ADDENDUM #" + r.revision_of
            : r.visibility === "internal"
              ? "INTERNAL"
              : "CATATAN PROFESIONAL"}
        </span>
      </div>
      <h3>{r.diagnosis}</h3>
      <p className="medical-author">
        {r.author} · {r.provider_name}
      </p>
      <dl>
        <dt>Keluhan</dt>
        <dd>{r.complaint}</dd>
        <dt>Pemeriksaan</dt>
        <dd>{r.findings}</dd>
        <dt>Tindakan</dt>
        <dd>{r.treatment}</dd>
        <dt>Instruksi perawatan</dt>
        <dd>{r.instructions}</dd>
      </dl>
      {r.follow_up && (
        <div className="next-vaccine">
          <CalendarDays size={14} />
          Kontrol berikutnya: {dateLabel(r.follow_up)}
        </div>
      )}
    </article>
  );
}
export function HealthPage() {
  const { data, error, loading, reload } = useQuery<Pet[]>("pets");
  return (
    <>
      <PageTitle
        eyebrow="KESEHATAN MEREKA, KETENANGANMU"
        title="Setiap perawatan punya cerita."
        description="Buka profil hewan untuk melihat pemeriksaan, vaksin, dan dokumen kesehatan."
      />
      {loading ? (
        <Loading />
      ) : error ? (
        <ErrorState error={error} retry={reload} />
      ) : data?.length ? (
        <div className="health-pet-grid">
          {data
            .filter((p) => !Number(p.archived))
            .map((p) => (
              <Link className="health-pet" to={"/pets/" + p.id} key={p.id}>
                <PetImage src={p.image} name={p.name} />
                <div>
                  <h2>{p.name}</h2>
                  <p>
                    {p.breed} · {p.weight} kg
                  </p>
                  <span>
                    <Activity size={14} /> Pemeriksaan <i />{" "}
                    <Syringe size={14} /> Vaksinasi
                  </span>
                </div>
                <ArrowUpRight size={22} />
              </Link>
            ))}
        </div>
      ) : (
        <Empty
          title="Belum ada hewan terdaftar"
          text="Tambahkan hewan atau proses layanan pertama untuk melihat riwayat."
        />
      )}
      <div className="info-note spacious">
        <ShieldCheck size={20} />
        Catatan pemilik dan catatan profesional ditampilkan terpisah. Catatan
        medis profesional diperbarui melalui addendum agar riwayatnya tetap
        dapat ditelusuri.
      </div>
    </>
  );
}
