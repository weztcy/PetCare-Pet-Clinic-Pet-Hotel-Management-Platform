# PetCare Frontend

React 19, TypeScript, Vite, Tailwind CSS v4, React Router, Lucide, dan Recharts.

```powershell
npm.cmd ci
npm.cmd run dev
```

Jalankan backend/MySQL dari Compose utama terlebih dahulu. Dev server: `http://localhost:5173`, proxy `/api` menuju `http://127.0.0.1:8180`. Build: `npm.cmd run build`. Skrip memakai Node langsung agar nama direktori dengan spasi dan `&` tetap berfungsi pada Windows.

- `src/components`: komponen UI bersama, form, modal dengan focus trap, navigasi berdasarkan role.
- `src/features/auth`: login, registrasi, reset, verifikasi email.
- `src/features/dashboard`: ringkasan customer/provider/admin dari API.
- `src/features/providers`: direktori, profil, dokter, pilihan slot/kamar, formulir booking.
- `src/features/pets`: CRUD, arsip, rekam medis/vaksin dan dokumen privat.
- `src/features/bookings`: checkout, status, pembayaran, kalender, riwayat, biaya tambahan, ulasan.
- `src/features/operations`: katalog operasional, kapasitas, admin, laporan, transaksi.
- `src/features/account`: profil, preferensi, tiket, privasi dan ekspor data.
- `src/lib`: HTTP client, tipe domain, authentication context dan data hooks.
- `public/assets`: foto contoh lokal; tidak membutuhkan koneksi gambar saat aplikasi dijalankan.

Semua data bisnis datang dari backend. Token bearer berlaku 24 jam dan disimpan dalam sessionStorage; tidak ada kredensial backend dalam bundle. Mode demo memang menyediakan password akun contoh pada halaman login. Untuk production, hilangkan panel akun demo dan deploy dengan HTTPS.

Foto demo berasal dari Unsplash Images, ID sumber: `photo-1573865526739-10659fec78a5`, `photo-1514888286974-6c03e2ca1dba`, `photo-1511044568932-338cba0ad803`, `photo-1552053831-71594a27632d`, `photo-1585110396000-c9ffd4e4b308`, `photo-1628009368231-7bb7cfcb0def`, `photo-1548767797-d8c844163c4c`, `photo-1559839734-2b71ea197ec2`. Semua identitas bisnis, ulasan dan akun merupakan data fiktif. Google Fonts menggunakan DM Sans dan Manrope, dengan fallback sans-serif.
