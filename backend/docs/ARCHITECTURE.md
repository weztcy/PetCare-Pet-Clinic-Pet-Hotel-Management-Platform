# Arsitektur dan keputusan implementasi

## Komponen dan aliran data

Browser → nginx frontend → `/api/*` → CodeIgniter → MySQL. UI tidak memiliki fallback database atau status booking lokal. Form, statistik, katalog, checkout, laporan dan notifikasi menggunakan API. Vite development memakai proxy yang sama. Backend dapat dipisah dari nginx saat deployment dengan reverse proxy HTTPS.

`Api` melakukan routing, pemetaan error, autentikasi bearer, throttle auth, dan verifikasi tanda tangan webhook. Service domain memegang validasi dan otorisasi bisnis:

| Service | Tanggung jawab |
|---|---|
| Store | Akses database, transaksi, validasi dasar, membership, ownership, audit, notification outbox |
| AuthService | Hash password, token, akun, verifikasi, reset, profil |
| CatalogService | Direktori, pet, provider, layanan, dokter, jadwal, pengecualian, kandang, add-on |
| BookingService | Availability, hold, idempotensi, status, reschedule, settlement, refund |
| ClinicalService | Pemeriksaan, vaksin, addendum dan kabar penitipan |
| OperationsService | Dashboard, laporan, pengguna, verifikasi, staf, tiket, review, konfigurasi |
| ExtrasService | Usulan biaya tambahan, persetujuan pemilik, pencatatan pembayaran |
| FileService | Validasi MIME/ukuran, nama acak, metadata dan unduhan berotorisasi |
| PushService | Firebase HTTP v1, service-account JWT, retry terbatas |

Skema menggunakan foreign key dan indeks untuk relasi kritis. Harga dalam `DECIMAL(12,2)` dengan input IDR bilangan bulat. Snapshot nama layanan, harga, kuantitas, add-on, kebijakan dan timezone disimpan pada booking agar perubahan katalog tidak mengubah tagihan lama. Satu tabel `bookings` bertipe clinic/hotel menyatukan alur transaksi; FK nullable membedakan dokter/layanan dari kandang.

## Konsistensi resource

- Seluruh pemesanan, konfigurasi kapasitas, approval, pembayaran dan refund mengunci row provider dengan `SELECT … FOR UPDATE` dalam transaksi InnoDB. Resource untuk satu provider diserialkan. Ini pilihan sederhana dan aman untuk tahap pilot; throughput per provider perlu diukur sebelum skala besar.
- Slot diperoleh dari jadwal aktif, interval, durasi layanan, dokter aktif dan pengecualian tanggal. Kapasitas memeriksa interval `[mulai,selesai)` sehingga layanan bersebelahan tidak berbenturan.
- Hotel memeriksa setiap malam `[check-in,check-out)`. Malam check-out tersedia untuk reservasi berikutnya. Satu hewan memakai satu unit.
- Hold yang lewat tidak dihitung pada availability. Worker mengubah statusnya menjadi expired, mencatat audit, dan mengirim pemberitahuan.
- `UNIQUE(customer_id,idempotency_key)` mencegah booking berulang saat retry. `UNIQUE(payment_events.event_id)` mencegah pemrosesan callback yang sama.
- Callback sah yang tiba setelah booking dibatalkan/expired tetap mencatat uang masuk dan menandai audit `payment.requires_review`. Sistem tidak mengambil kembali kapasitas yang sudah dilepas.
- Refund manual/simulasi diserialkan dan ditolak bila melebihi sisa nominal. Gateway refund sengaja ditolak sampai adapter gateway dan mekanisme rekonsiliasinya dipilih.

## Matriks akses

| Domain | Customer | Manager | Dokter | Staf | Admin | Super Admin |
|---|---|---|---|---|---|---|
| Profil hewan | Milik sendiri | Relasi layanan | Janji ditugaskan | Relasi layanan | Lintas platform | Lintas platform |
| Booking | Milik sendiri | Provider sendiri | Ditugaskan | Provider sendiri | Lintas platform | Lintas platform |
| Katalog/jadwal/kapasitas | Baca publik | Tulis sendiri | Baca | Baca | Tulis | Tulis |
| Rekam pemeriksaan | Baca publikasi | Baca terkait | Tulis sesuai penugasan | Baca terkait | Baca/audit | Baca/audit |
| Vaksin | Baca | Baca | Tulis | Tulis pada kunjungan sah | Baca | Baca |
| Pembayaran manual | Baca sendiri | Catat | Baca relevan | Catat | Catat | Catat |
| Refund | Baca sendiri | Proses manual/simulasi | Tidak | Tidak | Proses | Proses |
| Verifikasi provider/akun | Tidak | Tidak | Tidak | Tidak | Ya, terbatas | Ya |
| Role/config sensitif | Tidak | Tidak | Tidak | Tidak | Baca | Tulis |

Setiap controller/service menguji akses pada server. ID resource bukan kontrol keamanan. Token API di-hash SHA-256 di database; password memakai `password_hash(PASSWORD_DEFAULT)`. Token reset/verifikasi di-hash, sekali pakai, kedaluwarsa 30 menit. Session bearer berlaku 24 jam; logout, reset password dan perubahan status akun mencabut token. CORS tidak dibuka: frontend dan API diakses melalui origin yang sama. Tidak ada autentikasi cookie sehingga API tidak mengandalkan token CSRF cookie.

## Keputusan bisnis sementara

1. Provider wajib verified untuk tampil dan menerima booking; profil baru pending.
2. Auto-confirm dapat diatur provider. Tanpa auto-confirm, provider menyetujui sebelum customer membayar.
3. Pembayaran penuh. Tidak ada komisi, pajak, diskon, deposit, atau settlement otomatis pada demo.
4. Hold default 15 menit, dapat diubah Super Admin menjadi 5–60 menit. Pending approval yang belum dibayar juga mengikuti hold; kebijakan durasi approval perlu divalidasi stakeholder.
5. Satu booking satu hewan, satu hewan satu kandang. Batas penitipan 90 malam.
6. Pembatalan/reschedule mandiri minimal 24 jam sebelum jadwal. Refund ditinjau manager/admin; tanpa aturan potongan otomatis yang belum disepakati.
7. Hotel memakai batas malam pada tengah malam timezone lokal. Jam kedatangan 14.00/check-out 12.00 merupakan kebijakan operasional; waktu aktual dicatat dalam catatan check-in/out. Persetujuan overstay dicatat sebagai biaya terpisah.
8. Dokter dapat menjadi anggota beberapa provider; janji dan catatan tetap dibatasi penugasannya. Multi-cabang lanjutan tidak dibuat.
9. Penutupan jadwal berupa satu tanggal penuh. Jeda dibuat dengan dua jadwal praktik yang tidak bertumpang tindih.
10. In-app adalah kanal utama. Email lokal melalui Mailpit; push opsional via Firebase service account dan registration token.
11. Berkas disimpan dalam named volume terkelola, di luar public directory; metadata di MySQL. Object storage dan malware scanning merupakan kebutuhan sebelum production.
12. Ekspor akun tersedia; permintaan penghapusan melalui tiket agar retensi transaksi/rekam profesional dapat ditinjau. Tidak ada hard-delete otomatis.

## Batas teknis yang perlu diperhatikan

- Availability klinik memakai perhitungan overlap konservatif. Pada slot berkapasitas >1 dan durasi layanan berbeda, sebagian slot dapat ditolak meskipun secara penjadwalan rinci masih muat; kapasitas tidak dilebihkan.
- Laporan membatasi 500 booking terbaru; direktori 100 provider; audit 300 tindakan; notifikasi 100 terbaru. Pagination server, agregasi laporan SQL, performance profiling dan retensi audit diperlukan untuk skala besar.
- Konfigurasi hanya menyediakan role baku. Permission per-individu yang dapat disusun sendiri belum ada.
- Photos menggunakan URL HTTPS; avatar initial menjadi fallback. Dokumen privat dibatasi JPG/PNG/PDF 5 MB. Tidak ada validasi isi klinis atau antivirus.
- Tidak ada klaim telah mencapai SLA 99,5%, target p95 <2 detik, uji beban, audit keamanan eksternal, atau persetujuan staging/product owner.

Referensi teknis yang diperiksa saat implementasi: [CodeIgniter transactions](https://www.codeigniter.com/user_guide/database/transactions.html), [migrations](https://codeigniter.com/user_guide/dbmgmt/migration.html), [Vite guide](https://vite.dev/guide/). Dokumen PRD diperlakukan sebagai spesifikasi produk; instruksi operasional agen tetap berasal dari permintaan pengguna.
