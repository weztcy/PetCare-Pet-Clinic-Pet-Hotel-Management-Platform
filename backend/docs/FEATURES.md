# Cakupan implementasi terhadap PRD v1.0

Dokumen ini membedakan fitur yang berjalan secara lokal dari integrasi eksternal serta pekerjaan validasi production. PRD sumber disalin utuh sebagai `PRD_PetCare.md`. Fitur di luar MVP pada bagian 4.2 tidak dibangun, kecuali ulasan dasar yang sudah termasuk bagian direktori P2.

| ID PRD | Implementasi lokal | Catatan |
|---|---|---|
| AUTH-01–06,08 | Registrasi, login/logout, verifikasi email, reset sekali pakai, profil termasuk foto URL, role, penonaktifan akun | SMTP lokal Mailpit; email/OTP SMS production belum dikonfigurasi |
| AUTH-07 | Undangan staf/dokter dengan email tautan penetapan password | Akun existing dengan role cocok dapat ditambahkan manager; acceptance invitation terpisah belum ada |
| PET-01–07 | CRUD, birth/sex/weight/species, alergi/kondisi/obat/catatan, foto URL, arsip, file privat dan validasi MIME/ukuran | Tidak ada hard-delete riwayat |
| DIR-01–05,07 | Direktori verified-only; q/nama/layanan/lokasi, harga/fasilitas, rentang tanggal hotel, spesies dan tipe kandang; detail provider | Filter klinik dokter/tanggal tersedia pada detail/booking |
| DIR-06 | Alamat teks | Geocoding/peta interaktif belum dikonfigurasi |
| DIR-08 | Review hanya booking selesai; satu review/booking, rating dan balasan manager | Moderasi review khusus belum tersedia |
| CLN-01–07 | Profil, dokter/akun, layanan, jadwal interval/capacity, penutupan tanggal penuh, penugasan dan anti-overbooking | Jeda dibuat sebagai dua rentang jadwal; belum ada pengecualian jam parsial |
| CLN-08 | Reschedule klinik dengan audit dan notifikasi | Persetujuan proposal reschedule terpisah belum ada; perubahan langsung setelah validasi |
| APT-01–10 | Hold atomik, approval opsional, pembayaran, status, cancel, reschedule, check-in, no-show setelah 30 menit, detail | Draft dibuat saat checkout. Status expired diproses worker |
| HTR-01–07,09,12 | Profil, kandang, capacity/block units, kalender per malam, nights/price server, emergency notes, check-in/out, status | Satu pet per booking; blocked units berlaku per tipe, belum override inventaris per tanggal |
| HTR-08,10,11 | Add-on sekali per reservasi, kabar harian, usulan biaya tambahan termasuk overstay, persetujuan pemilik dan receipt | Biaya tambahan terpisah dari transaksi booking awal; formula overstay belum otomatis |
| MED-01–08 | Pemeriksaan oleh dokter ditugaskan, publikasi/internal, vaksin/batch/due, pengingat, upload hasil, addendum immutable, sumber data terpisah | Lampiran profesional di dokumen pet; belum klasifikasi internal-vs-published per lampiran |
| PAY-01–03,05,06,08 | Snapshot rincian, status pembayaran, simulasi, pencatatan manual ber-referensi, receipt TXT, refund manual/simulasi | Tidak ada uang nyata dipindahkan oleh demo |
| PAY-04 | HMAC timestamp+raw body, nominal diverifikasi, event idempotent, late-payment review | Format webhook internal tersedia; gateway komersial belum dipilih/diintegrasikan |
| PAY-07 | Daftar transaksi ber-referensi, status, refund dan ekspor CSV | Matching laporan gateway otomatis belum ada |
| PAY-09 | Biaya platform ditampilkan 0 | Komisi/settlement tidak ditetapkan; P2 |
| NOT-01–04 | In-app, read/unread, perubahan transaksi, reminder jadwal dan vaksin dari worker | Terjadi di MySQL/outbox; tidak bergantung pada push |
| NOT-05–07 | Adapter FCM HTTP v1, preferences, device token, retry sampai 3 dan failed/skipped status | Firebase project + service account + browser SDK/izin perangkat belum tersedia; pengiriman nyata belum diuji |
| PRO-01–10 | Dashboard, layanan/dokter/jadwal/kandang/add-on, anggota, booking, pet terkait, rekam medis, transaksi, kalender dan laporan | Penulisan klinis tetap khusus dokter/staf yang berhak |
| ADM-01–03,05,07,08 | Ringkasan, pengguna aktif/nonaktif, verifikasi, transaksi/refund, laporan, audit | Admin terbatas tidak dapat ubah super admin/config sensitif |
| ADM-04,06,09,10 | Master spesies, banner/help/privacy/terms, tiket, hold/reminder config | Kategori layanan/atribut fleksibel dan permission kustom belum dibuat |
| NFR keamanan | Hash password/token, owner/member checks, prepared query, auth throttle, secure headers, private file download | Pentest, malware scanner, enterprise SSO dan hardening HTTPS production belum diuji |
| NFR operasi | Docker health, migration/seeder, worker, logs, backup harian 7 hari, restore smoke test, rollback docs | SLA/load test/staging sign-off masih memerlukan environment production/stakeholder |

## Tahapan yang sudah dikerjakan

- **Fase 0:** keputusan sementara, arsitektur, skema, akses, kontrak API dan traceability tersedia. Validasi stakeholder atas pertanyaan terbuka masih diperlukan.
- **Fase 1:** fondasi akun/role, pet, provider dan dashboard berjalan.
- **Fase 2:** booking klinik/hotel, availability, hold, status dan operasional berjalan.
- **Fase 3:** kesehatan, vaksin, reminder, pembayaran lokal/manual, kontrak webhook dan adapter FCM tersedia. Aktivasi layanan eksternal masih menunggu konfigurasi.
- **Fase 4:** laporan dasar, audit, pengujian integrasi dan responsif lokal tersedia. Pilot, uji beban, SLA dan persetujuan staging belum dilaksanakan.

Tidak semua syarat Definition of Done production dapat diklaim selesai tanpa staging dan persetujuan product owner. Aplikasi ini dapat dijalankan, dieksplorasi dan dikembangkan dari fondasi fungsional yang sudah diuji.
