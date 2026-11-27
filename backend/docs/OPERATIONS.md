# Pengoperasian, pengujian dan rollout

## Lingkungan lokal

`docker compose up -d --build` membangun frontend/backend, menunggu health MySQL, menjalankan migration dan seeder idempotent, lalu menjalankan nginx, worker, Mailpit, dan backup. Port hanya di-bind ke loopback host: UI 5180, API 8180, Mailpit 8125; MySQL tidak diekspos ke host.

```powershell
docker compose ps
docker compose logs --tail 60 backend worker backup
docker compose exec backend php spark migrate:status
docker compose exec backend php spark petcare:reminders
```

Layanan worker memproses hold expired, reminder booking 24 jam, vaksin berdasarkan konfigurasi, dan antrean push. In-app tetap ada saat push skipped/gagal. Retry FCM maksimal tiga; lihat tabel outbox untuk attempts/status/last_error. Backend log: `backend container:/var/www/html/writable/logs`. Heartbeat worker dicek healthcheck.

SEED_DEMO hanya untuk lokal. `.env.example` berisi contoh konfigurasi; jika perlu salin sebagai `.env`, ubah secret, lalu restart Compose. Config aplikasi CI memakai environment dengan underscore, misalnya `database_default_hostname`, supaya tidak dibuang shell entrypoint pada Linux.

## Backup dan restore

Container backup memakai `mysqldump --single-transaction` setiap 24 jam dan retensi tujuh hari. Dump disimpan pada named volume `petcare_backup_data`, tidak di public directory. Ini backup database saja; volume unggahan perlu dibackup bersama di deployment nyata.

```powershell
docker compose logs backup
docker compose exec backup ls -lh /backups

# Uji roundtrip ke database sementara, tidak menimpa petcare:
docker cp backend/scripts/restore-smoke.sh petcare-mysql-1:/tmp/restore-smoke.sh
docker compose exec mysql bash /tmp/restore-smoke.sh
```

Skrip smoke membuat database bernama `petcare_restore_<timestamp>`, mengimpor dump, membandingkan jumlah booking, lalu hanya menghapus database uji tersebut. Jangan mengimpor langsung ke database production tanpa runbook dan backup tervalidasi. Backup terenkripsi/offsite dan uji restore berkala perlu ditambahkan sebelum production.

## Integrasi eksternal

### Email

Demo menggunakan SMTP Mailpit tanpa kredensial; tidak mengirim ke internet. Buka UI Mailpit untuk tautan verify/reset. Untuk production, isi MAIL_HOST/MAIL_PORT dan perluas konfigurasi SMTP dengan username/password/TLS provider yang dipilih; jangan gunakan Mailpit.

### Pembayaran

PAYMENT_MODE=simulation mengaktifkan tombol pembayaran uji untuk customer. PAYMENT_MODE=manual menonaktifkan tombol tersebut; staf/manager mencatat receipt setelah menerima uang. Gateway checkout belum disediakan karena provider dan settlement belum ditetapkan di PRD. HMAC webhook internal sudah dapat diuji dengan integration suite; adapter gateway asli perlu memverifikasi signature resmi, order/amount/currency, status, dan mendaftarkan webhook URL HTTPS.

Pembayaran yang datang terlambat tidak menghidupkan booking expired/cancelled. Audit `payment.requires_review` menjadi dasar peninjauan refund. Refund gateway diblokir secara eksplisit sampai adapter tersedia. Biaya ekstra hotel tidak tergabung pada metrik pembayaran booking awal.

### Firebase

Backend mengimplementasikan FCM HTTP v1 dan OAuth service-account JWT. Agar dapat diaktifkan:

1. Sediakan Firebase project dengan FCM aktif dan service account yang memiliki izin kirim.
2. Mount berkas JSON sebagai `/run/secrets/firebase.json:ro` pada backend/worker; isi FCM_PROJECT_ID. Jangan masukkan secret ke repo/frontend.
3. Tambahkan konfigurasi Firebase browser SDK + service worker pada frontend deployment Anda untuk memperoleh registration token dan izin push. Pada versi lokal, token dapat didaftarkan dari menu Pengaturan → Notifikasi atau POST `/devices`.
4. Aktifkan preferensi push pengguna, jalankan worker dan periksa outbox. Tidak ada klaim push nyata telah terkirim tanpa konfigurasi ini.

## Hasil pemeriksaan lokal

- Build TypeScript dan Vite production.
- PHP syntax check pada service/controller/command/migration/seeder.
- Suite HTTP integrasi dengan MySQL nyata: lihat `tests/results/integration.json` untuk hasil terbaru. Meliputi akun/verifikasi via Mailpit, IDOR, pemesanan concurrent, webhook signature/duplikat/late settlement, refund, approval biaya tambahan, state machine klinik/hotel, catatan medis/addendum/internal visibility, vaksin, laporan dan audit.
- `npm audit --omit=dev` pada saat pengerjaan: 0 vulnerability. Composer install: tidak ada advisory yang dilaporkan.
- Pemeriksaan browser manual pada customer, pencarian/profil, checkout, data hewan, dan navigasi operasional; viewport responsif 390 px dan desktop panel.
- Backup/restore roundtrip database lokal; lihat catatan verifikasi akhir.

Pengujian membuat akun dan provider QA baru, lalu menangguhkan provider QA setelah selesai. Data dan audit tidak dihapus. Gunakan database uji terpisah pada CI; jangan menjalankan suite terhadap production. URL default memakai 127.0.0.1 untuk menghindari fallback IPv6 localhost pada Windows.

## Rencana staging/production

1. Tentukan gateway/settlement/refund, retensi data, aturan jam menginap dan persetujuan provider bersama stakeholder.
2. Buat environment terpisah dengan database dan storage baru; SEED_DEMO=false, CI_ENVIRONMENT=production, random DB/password/webhook secret.
3. Pasang reverse proxy TLS, trusted proxy/host configuration, secret store, SMTP nyata, object storage private dan scanning berkas.
4. Jalankan migration, smoke test, RBAC, pengujian backup/restore, uji beban dan pentest. Hapus panel login demo dari frontend production.
5. Deploy image bertag immutable, simpan versi sebelumnya, observasi error rate, latency, queue failures, database, disk storage dan backup age.
6. Rollback aplikasi dengan image sebelumnya. Untuk perubahan skema, gunakan migration kompatibel dua versi; migration down hanya setelah backup serta peninjauan kehilangan data. Restore database adalah tindakan operasional terpisah.
7. Pilot terbatas dan sign-off product owner sebelum menyatakan Definition of Done PRD production terpenuhi.

Tidak ada hosting publik atau cloud production yang dibuat oleh proyek lokal ini.
