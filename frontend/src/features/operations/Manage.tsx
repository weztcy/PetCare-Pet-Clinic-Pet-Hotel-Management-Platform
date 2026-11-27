import { useState } from "react";
import { useParams } from "react-router-dom";
import {
  Plus,
  Edit3,
  Building2,
  FileText,
  Upload,
  Download,
  Hotel,
  Users,
} from "lucide-react";
import { api, money, dateLabel, day, downloadFile } from "../../lib/api";
import { useApp, useQuery } from "../../lib/context";
import type { Provider, Resource } from "../../lib/types";
import {
  PageTitle,
  Panel,
  DataForm,
  Modal,
  Loading,
  ErrorState,
  Empty,
  Badge,
} from "../../components/UI";
import type { Field } from "../../components/UI";
const options = (items: string[]) => items.map((x) => ({ label: x, value: x }));
export const providerFields: Field[] = [
  { name: "name", label: "Nama penyedia", required: true },
  {
    name: "type",
    label: "Jenis layanan",
    required: true,
    options: [
      { label: "Klinik hewan", value: "clinic" },
      { label: "Pet hotel", value: "hotel" },
      { label: "Klinik & pet hotel", value: "both" },
    ],
  },
  { name: "city", label: "Kota", required: true },
  { name: "phone", label: "Telepon", required: true },
  {
    name: "address",
    label: "Alamat lengkap",
    required: true,
    type: "textarea",
  },
  { name: "description", label: "Deskripsi penyedia", type: "textarea" },
  { name: "image", label: "URL foto", wide: true },
  { name: "hours", label: "Jam operasional / check-in/out", wide: true },
  { name: "facilities", label: "Fasilitas (pisahkan dengan koma)", wide: true },
  {
    name: "policy",
    label: "Kebijakan layanan dan pembatalan",
    type: "textarea",
  },
  {
    name: "timezone",
    label: "Zona waktu",
    options: options(["Asia/Jakarta", "Asia/Makassar", "Asia/Jayapura"]),
  },
  {
    name: "auto_confirm",
    label: "Persetujuan booking",
    options: [
      { label: "Otomatis, lalu pembayaran", value: 1 },
      { label: "Persetujuan penyedia", value: 0 },
    ],
  },
];
export function ManagePage() {
  const { section } = useParams();
  const { user, toast, setUser } = useApp();
  const {
    data: providers,
    error,
    loading,
    reload,
  } = useQuery<Provider[]>("my-providers");
  const [selected, setSelected] = useState(""),
    [modal, setModal] = useState<{ table: string; row?: Resource } | null>(
      null,
    );
  const providerId = selected || String(providers?.[0]?.id || "");
  const { data: p, reload: reloadDetail } = useQuery<Provider>(
    providerId ? "providers/" + providerId : null,
  );
  const manager =
    providers?.find((p) => String(p.id) === providerId)?.member_role ===
      "manager" || ["admin", "super_admin"].includes(user?.role || "");
  const {
    data: staff,
    reload: reloadStaff,
    error: staffError,
  } = useQuery<Resource[]>(
    providerId && section === "staff" && manager
      ? `manage/${providerId}/staff`
      : null,
  );
  const { data: files, reload: reloadFiles } = useQuery<Resource[]>(
    providerId && section === "profile"
      ? "files?provider_id=" + providerId
      : null,
  );
  const [uploading, setUploading] = useState(false);
  if (loading) return <Loading />;
  if (error) return <ErrorState error={error} retry={reload} />;
  const title =
    section === "profile"
      ? "Tempat terbaik dimulai dari sini."
      : section === "services"
        ? "Layanan dan tim profesional."
        : section === "schedules"
          ? "Jadwal yang selalu tertata."
          : section === "kennels"
            ? "Ruang nyaman, kapasitas terjaga."
            : "Tim yang bekerja sepenuh hati.";
  const doctors =
      p?.doctors?.map((d) => ({ label: d.name, value: d.id })) || [],
    active = [
      { label: "Aktif", value: 1 },
      { label: "Nonaktif", value: 0 },
    ];
  const forms: Record<string, Field[]> = {
    addons: [
      { name: "name", label: "Nama add-on", required: true },
      {
        name: "price",
        label: "Harga sekali per reservasi (IDR)",
        type: "number",
        min: 0,
        step: 1,
        required: true,
      },
      { name: "description", label: "Deskripsi", type: "textarea" },
      { name: "active", label: "Status", options: active },
    ],
    services: [
      { name: "name", label: "Nama layanan", required: true },
      {
        name: "price",
        label: "Harga (IDR)",
        type: "number",
        min: 0,
        step: 1,
        required: true,
      },
      {
        name: "duration",
        label: "Durasi (menit)",
        type: "number",
        min: 5,
        max: 240,
        required: true,
      },
      { name: "active", label: "Status", options: active },
      { name: "description", label: "Deskripsi", type: "textarea" },
      { name: "requirements", label: "Persyaratan", type: "textarea" },
    ],
    doctors: [
      { name: "name", label: "Nama dokter", required: true },
      { name: "specialization", label: "Spesialisasi", required: true },
      {
        name: "user_id",
        label: "ID akun dokter (dari daftar staf)",
        type: "number",
        min: 1,
      },
      { name: "image", label: "URL foto" },
      { name: "bio", label: "Biografi", type: "textarea" },
      { name: "active", label: "Status", options: active },
    ],
    schedules: [
      { name: "doctor_id", label: "Dokter", required: true, options: doctors },
      {
        name: "weekday",
        label: "Hari praktik",
        required: true,
        options: [
          "Minggu",
          "Senin",
          "Selasa",
          "Rabu",
          "Kamis",
          "Jumat",
          "Sabtu",
        ].map((label, value) => ({ label, value })),
      },
      { name: "start_time", label: "Jam mulai", required: true, type: "time" },
      { name: "end_time", label: "Jam selesai", required: true, type: "time" },
      {
        name: "slot_duration",
        label: "Interval slot (menit)",
        type: "number",
        required: true,
        min: 5,
        max: 240,
      },
      {
        name: "capacity",
        label: "Kapasitas per slot",
        type: "number",
        required: true,
        min: 1,
        max: 20,
      },
      { name: "active", label: "Status jadwal", options: active },
    ],
    schedule_exceptions: [
      { name: "doctor_id", label: "Dokter", required: true, options: doctors },
      {
        name: "date",
        label: "Tanggal ditutup",
        type: "date",
        required: true,
        min: day(),
      },
      {
        name: "reason",
        label: "Alasan penutupan",
        type: "textarea",
        required: true,
      },
    ],
    kennels: [
      { name: "name", label: "Nama tipe kandang", required: true },
      {
        name: "species",
        label: "Spesies",
        required: true,
        options: options(["Kucing", "Anjing", "Kelinci", "Burung", "Semua"]),
      },
      { name: "size", label: "Ukuran / kelas" },
      {
        name: "price",
        label: "Harga per malam (IDR)",
        required: true,
        type: "number",
        min: 0,
        step: 1,
      },
      {
        name: "capacity",
        label: "Jumlah unit total",
        required: true,
        type: "number",
        min: 1,
      },
      {
        name: "blocked_units",
        label: "Unit diblokir / perawatan",
        type: "number",
        min: 0,
      },
      {
        name: "facilities",
        label: "Fasilitas (pisahkan dengan koma)",
        wide: true,
      },
      {
        name: "minimum_age_months",
        label: "Usia minimum (bulan)",
        type: "number",
        min: 0,
      },
      {
        name: "requires_vaccine",
        label: "Bukti vaksin aktif",
        options: [
          { label: "Tidak diwajibkan", value: 0 },
          { label: "Wajib vaksin tercatat", value: 1 },
        ],
      },
      { name: "active", label: "Status", options: active },
    ],
    staff: [
      { name: "name", label: "Nama lengkap", required: true },
      { name: "email", label: "Email staf", type: "email", required: true },
      {
        name: "role",
        label: "Peran",
        required: true,
        options: [
          { label: "Dokter hewan", value: "doctor" },
          { label: "Staf operasional", value: "staff" },
        ],
      },
    ],
  };
  async function save(table: string, d: Record<string, any>, row?: Resource) {
    const payload = { ...d };
    if (table === "doctors" && !payload.user_id) payload.user_id = null;
    if (table === "kennels")
      payload.facilities = String(d.facilities || "")
        .split(",")
        .map((s) => s.trim())
        .filter(Boolean);
    await api(
      `manage/${providerId}/${table}${row ? "/" + row.id : ""}`,
      row ? "PATCH" : "POST",
      payload,
    );
    toast("Data operasional berhasil disimpan.");
    setModal(null);
    reloadDetail();
    reloadStaff();
  }
  async function upload(file: File) {
    setUploading(true);
    try {
      const fd = new FormData();
      fd.append("file", file);
      fd.append("provider_id", providerId);
      await api("files", "POST", fd);
      toast("Dokumen verifikasi diunggah.");
      reloadFiles();
    } catch (e) {
      toast((e as Error).message, true);
    } finally {
      setUploading(false);
    }
  }
  const open = (table: string, row?: Resource) => setModal({ table, row });
  return (
    <>
      <PageTitle
        eyebrow="RUANG PENYEDIA LAYANAN"
        title={title}
        description="Informasi yang akurat membantu pemilik hewan merencanakan perawatan dengan tenang."
      />
      {providers?.length ? (
        <>
          <div className="provider-selector">
            <Building2 size={20} />
            <select
              aria-label="Pilih penyedia"
              value={providerId}
              onChange={(e) => setSelected(e.target.value)}
            >
              {providers.map((p) => (
                <option key={p.id} value={p.id}>
                  {p.name}
                </option>
              ))}
            </select>
            {p && <Badge status={p.status} />}
          </div>
          {!manager && (
            <div className="info-note spacious">
              Pengaturan ini dikelola manager penyedia. Proses layanan melalui
              menu Pemesanan sesuai peran Anda.
            </div>
          )}
          {p && section === "profile" && (
            <div className="detail-columns">
              <Panel title="Profil penyedia">
                {manager ? (
                  <DataForm
                    key={p.id}
                    fields={providerFields}
                    initial={{ ...p, facilities: p.facilities.join(", ") }}
                    onSubmit={async (d) => {
                      await api("providers/" + p.id, "PATCH", {
                        ...d,
                        facilities: String(d.facilities)
                          .split(",")
                          .map((s) => s.trim()),
                      });
                      toast("Profil penyedia diperbarui.");
                      reloadDetail();
                      reload();
                    }}
                  />
                ) : (
                  <p>{p.description}</p>
                )}
              </Panel>
              <div>
                <Panel
                  title="Dokumen legal / verifikasi"
                  sub="PDF, JPG, PNG · Maksimal 5 MB per berkas."
                >
                  {manager && (
                    <label className="upload-zone">
                      <Upload size={23} />
                      <strong>
                        {uploading ? "Mengunggah…" : "Unggah dokumen penyedia"}
                      </strong>
                      <input
                        accept=".pdf,.jpg,.jpeg,.png"
                        type="file"
                        disabled={uploading}
                        onChange={(e) => {
                          if (e.target.files?.[0]) upload(e.target.files[0]);
                        }}
                      />
                    </label>
                  )}
                  {files?.map((f) => (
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
                        <small>{dateLabel(f.created_at)}</small>
                      </div>
                      <Download size={17} />
                    </button>
                  ))}
                  <p className="info-note">
                    Provider pending belum tampil di direktori dan belum dapat
                    menerima booking.
                  </p>
                </Panel>
                <Panel title="Status verifikasi">
                  <Badge status={p.status} />
                  <p className="body-copy">
                    Admin meninjau kelengkapan profil dan dokumen sebelum
                    mengaktifkan penyedia.
                  </p>
                </Panel>
              </div>
            </div>
          )}
          {p && section === "services" && (
            <>
              {["services", "doctors"].map((t) => (
                <ResourcePanel
                  key={t}
                  title={t === "services" ? "Katalog layanan" : "Dokter hewan"}
                  table={t}
                  rows={p[t as "services"]}
                  canEdit={!!manager}
                  open={open}
                />
              ))}
            </>
          )}
          {p && section === "schedules" && (
            <>
              <Panel
                title="Jadwal praktik mingguan"
                sub="Jam ditampilkan dalam zona waktu penyedia. Untuk jeda, buat dua rentang praktik terpisah."
                action={
                  manager && (
                    <button
                      className="btn primary small"
                      onClick={() => open("schedules")}
                    >
                      <Plus size={16} />
                      Tambah jadwal
                    </button>
                  )
                }
              >
                <div className="table-wrap">
                  <table>
                    <thead>
                      <tr>
                        <th>Dokter</th>
                        <th>Hari</th>
                        <th>Jam praktik</th>
                        <th>Interval</th>
                        <th>Kapasitas</th>
                        <th>Status</th>
                        <th />
                      </tr>
                    </thead>
                    <tbody>
                      {p.schedules.map((s) => (
                        <tr key={s.id}>
                          <td>
                            {
                              p.doctors.find(
                                (d) => Number(d.id) === Number(s.doctor_id),
                              )?.name
                            }
                          </td>
                          <td>
                            {
                              [
                                "Minggu",
                                "Senin",
                                "Selasa",
                                "Rabu",
                                "Kamis",
                                "Jumat",
                                "Sabtu",
                              ][s.weekday]
                            }
                          </td>
                          <td>
                            {s.start_time.slice(0, 5)}–{s.end_time.slice(0, 5)}
                          </td>
                          <td>{s.slot_duration} menit</td>
                          <td>{s.capacity}</td>
                          <td>
                            <Badge
                              status={Number(s.active) ? "active" : "inactive"}
                            />
                          </td>
                          <td>
                            {manager && (
                              <button
                                className="icon-btn"
                                aria-label="Edit jadwal"
                                onClick={() =>
                                  open("schedules", {
                                    ...s,
                                    start_time: s.start_time.slice(0, 5),
                                    end_time: s.end_time.slice(0, 5),
                                  })
                                }
                              >
                                <Edit3 size={16} />
                              </button>
                            )}
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
                {!p.schedules.length && (
                  <Empty
                    title="Belum ada jadwal"
                    text="Tambahkan dokter, lalu tetapkan jam praktik."
                  />
                )}
              </Panel>
              <Panel
                title="Penutupan & pengecualian"
                action={
                  manager && (
                    <button
                      className="btn secondary small"
                      onClick={() => open("schedule_exceptions")}
                    >
                      <Plus size={16} />
                      Tutup tanggal
                    </button>
                  )
                }
              >
                {p.schedule_exceptions?.length ? (
                  <div className="table-wrap">
                    <table>
                      <thead>
                        <tr>
                          <th>Tanggal</th>
                          <th>Dokter</th>
                          <th>Alasan</th>
                          <th />
                        </tr>
                      </thead>
                      <tbody>
                        {p.schedule_exceptions.map((s) => (
                          <tr key={s.id}>
                            <td>{dateLabel(s.date)}</td>
                            <td>
                              {
                                p.doctors.find(
                                  (d) => Number(d.id) === Number(s.doctor_id),
                                )?.name
                              }
                            </td>
                            <td>{s.reason}</td>
                            <td>
                              {manager && (
                                <button
                                  aria-label="Edit penutupan"
                                  className="icon-btn"
                                  onClick={() => open("schedule_exceptions", s)}
                                >
                                  <Edit3 size={16} />
                                </button>
                              )}
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                ) : (
                  <Empty
                    title="Tidak ada tanggal ditutup"
                    text="Catat cuti atau hari libur untuk menghentikan penawaran slot baru."
                  />
                )}
              </Panel>
            </>
          )}
          {p && section === "kennels" && (
            <>
              <ResourcePanel
                title="Tipe kandang & inventaris"
                table="kennels"
                rows={p.kennels}
                canEdit={!!manager}
                open={open}
              />
              <ResourcePanel
                title="Add-on penitipan"
                table="addons"
                rows={p.addons || []}
                canEdit={!!manager}
                open={open}
              />
              <CapacityCalendar provider={providerId} />
            </>
          )}
          {p && section === "staff" && (
            <Panel
              title="Anggota penyedia"
              sub="Undangan email berisi tautan untuk menetapkan kata sandi."
              action={
                manager && (
                  <button
                    className="btn primary small"
                    onClick={() => open("staff")}
                  >
                    <Plus size={16} />
                    Undang anggota
                  </button>
                )
              }
            >
              {staffError ? (
                <ErrorState error={staffError} />
              ) : staff?.length ? (
                <div className="table-wrap">
                  <table>
                    <thead>
                      <tr>
                        <th>Anggota</th>
                        <th>Email</th>
                        <th>ID akun</th>
                        <th>Peran</th>
                        <th>Status</th>
                      </tr>
                    </thead>
                    <tbody>
                      {staff.map((s) => (
                        <tr key={s.id}>
                          <td>
                            <strong>{s.name}</strong>
                          </td>
                          <td>{s.email}</td>
                          <td>#{s.id}</td>
                          <td>{s.role}</td>
                          <td>
                            <Badge status={s.status} />
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              ) : (
                <Empty
                  title="Informasi anggota dikelola manager"
                  text="Akses tim mengikuti izin minimal sesuai tugas."
                />
              )}
            </Panel>
          )}
        </>
      ) : (
        <Panel title="Daftarkan penyedia layanan">
          <p className="modal-intro">
            Lengkapi profil, lalu unggah dokumen verifikasi untuk ditinjau
            admin.
          </p>
          <DataForm
            fields={providerFields}
            initial={{
              type: "clinic",
              timezone: "Asia/Jakarta",
              auto_confirm: 1,
            }}
            onSubmit={async (d) => {
              await api("providers", "POST", d);
              setUser(await api("me"));
              toast("Penyedia didaftarkan. Silakan unggah dokumen.");
              reload();
            }}
            submit="Daftarkan penyedia"
          />
        </Panel>
      )}
      {modal && (
        <Modal
          title={
            (modal.row ? "Edit " : "Tambah ") +
            ({
              services: "layanan",
              doctors: "dokter",
              schedules: "jadwal praktik",
              schedule_exceptions: "penutupan jadwal",
              kennels: "tipe kandang",
              staff: "anggota tim",
            }[modal.table] || "data")
          }
          wide
          onClose={() => setModal(null)}
        >
          <DataForm
            fields={forms[modal.table]}
            initial={
              modal.row
                ? {
                    ...modal.row,
                    facilities: Array.isArray(modal.row.facilities)
                      ? modal.row.facilities.join(", ")
                      : modal.row.facilities,
                  }
                : {
                    active: 1,
                    duration: 30,
                    slot_duration: 30,
                    capacity: 1,
                    blocked_units: 0,
                    minimum_age_months: 3,
                    requires_vaccine: 0,
                  }
            }
            onSubmit={(d) => save(modal.table, d, modal.row)}
            submit={modal.table === "staff" ? "Kirim undangan" : "Simpan data"}
          />
        </Modal>
      )}
    </>
  );
}
function ResourcePanel({
  title,
  table,
  rows,
  canEdit,
  open,
}: {
  title: string;
  table: string;
  rows: Resource[];
  canEdit: boolean;
  open: (table: string, row?: Resource) => void;
}) {
  return (
    <Panel
      title={title}
      action={
        canEdit && (
          <button className="btn primary small" onClick={() => open(table)}>
            <Plus size={16} />
            Tambah data
          </button>
        )
      }
    >
      {rows.length ? (
        <div className="resource-grid">
          {rows.map((r) => (
            <div className="resource-card" key={r.id}>
              <div className="resource-card-top">
                <span className="service-symbol mint">
                  {table === "doctors" ? (
                    <Users size={21} />
                  ) : table === "kennels" ? (
                    <Hotel size={21} />
                  ) : (
                    <FileText size={21} />
                  )}
                </span>
                <Badge status={Number(r.active) ? "active" : "inactive"} />
                {canEdit && (
                  <button
                    aria-label={"Edit " + r.name}
                    className="icon-btn"
                    onClick={() => open(table, r)}
                  >
                    <Edit3 size={17} />
                  </button>
                )}
              </div>
              <h3>{r.name}</h3>
              <p>
                {r.description ||
                  r.specialization ||
                  r.species + " · " + r.size}
              </p>
              {r.price !== undefined && (
                <strong className="resource-price">
                  {money(r.price)}
                  <small>
                    {" "}
                    / {table === "kennels" ? "malam" : r.duration + " menit"}
                  </small>
                </strong>
              )}
              {r.capacity && (
                <div className="resource-facts">
                  {r.capacity} unit total · {r.blocked_units} diblokir
                </div>
              )}
              {r.facilities && (
                <div className="facility-tags">
                  {r.facilities.map((f: string) => (
                    <span key={f}>{f}</span>
                  ))}
                </div>
              )}
            </div>
          ))}
        </div>
      ) : (
        <Empty
          title="Belum ada data"
          text="Tambahkan informasi untuk menawarkan layanan kepada pemilik hewan."
        />
      )}
    </Panel>
  );
}
function CapacityCalendar({ provider }: { provider: string }) {
  const [start, setStart] = useState(day()),
    [end, setEnd] = useState(day(7));
  const { data, error, loading } = useQuery<Resource[]>(
    `providers/${provider}/availability?check_in=${start}&check_out=${end}`,
  );
  return (
    <Panel
      title="Kalender ketersediaan"
      sub="Dihitung per malam. Check-out tidak memakai malam berikutnya."
    >
      <div className="date-filters">
        <label>
          Dari
          <input
            aria-label="Tanggal awal kapasitas"
            type="date"
            value={start}
            onChange={(e) => setStart(e.target.value)}
          />
        </label>
        <label>
          Sampai
          <input
            aria-label="Tanggal akhir kapasitas"
            type="date"
            value={end}
            onChange={(e) => setEnd(e.target.value)}
          />
        </label>
      </div>
      {loading ? (
        <Loading />
      ) : error ? (
        <ErrorState error={error} />
      ) : (
        data?.map((k) => (
          <div className="capacity-row" key={k.id}>
            <strong>{k.name}</strong>
            <div className="room-calendar">
              {k.calendar.map((c: any) => (
                <span
                  className={c.available === 0 ? "full-room" : ""}
                  key={c.date}
                >
                  {dateLabel(c.date, { day: "numeric", month: "short" })}
                  <strong>
                    {c.available}/{Number(k.capacity) - Number(k.blocked_units)}
                  </strong>
                </span>
              ))}
            </div>
          </div>
        ))
      )}
    </Panel>
  );
}
