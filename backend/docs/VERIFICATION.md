# Verifikasi lokal — 17 November 2026

Status hasil yang diamati:

| Pemeriksaan | Hasil |
|---|---|
| Docker build frontend/backend/worker | Berhasil |
| TypeScript + Vite production | Berhasil; bundle dipisah untuk React dan Recharts |
| PHP syntax | Seluruh service, controller, command, migration dan seeder lulus |
| API HTTP integration | **54/54 lulus**, terakhir melalui nginx `http://127.0.0.1:5180/api/` |
| Audit dependency frontend production | 0 vulnerability pada saat pengerjaan |
| MySQL migration | Tiga migration terpasang |
| Health backend/MySQL/worker | Healthy |
| Backup harian | Dump pertama berhasil dibuat pada volume backup |
| Restore roundtrip | Berhasil; snapshot berisi 212 booking dipulihkan dan jumlahnya sesuai |
| Browser customer | Login → profil klinik → pilih Momo/slot → checkout → konfirmasi → simulasi pembayaran → confirmed/paid |
| Browser admin | Login dan daftar pengguna berdasarkan data MySQL tampil |
| Browser provider | Login, katalog layanan serta dokter provider sendiri tampil |
| Browser mobile | Diperiksa pada viewport 390 × 844; tidak ada overflow horizontal |
| Console versi Docker | Tidak ada error saat pemeriksaan akhir dashboard |

Hasil mesin terbaru: `backend/tests/results/integration.json`. Dataset QA disimpan untuk audit, provider QA ditangguhkan. Jumlah data runtime bertambah karena pengujian; angka pada README adalah ukuran dataset seeder awal.

Tangkapan antarmuka: `frontend/docs/dashboard-preview.jpg` dan `frontend/docs/mobile-preview.jpg`. Source PRD disalin tanpa perubahan.

Belum diverifikasi: pembayaran/settlement/refund komersial, email internet, Firebase delivery nyata, object storage, scanning malware, uji beban/SLA, pentest eksternal, deployment staging/production dan sign-off stakeholder. Cakupan rinci ada di FEATURES.md.
