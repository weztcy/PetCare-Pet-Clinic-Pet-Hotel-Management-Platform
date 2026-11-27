# Kontrak REST API PetCare

Base URL lokal: `http://localhost:8180/api` atau `/api` melalui frontend. `Content-Type: application/json`, kecuali upload multipart. Gunakan `Authorization: Bearer <token>` untuk semua endpoint privat. Token tidak disimpan di query URL.

Respons sukses: `{"data": ...}`. Error: `{"error":{"message":"Pesan yang dapat ditampilkan kepada pengguna"}}`.

| Status HTTP | Makna |
|---|---|
| 200 | Berhasil, termasuk create/update |
| 401 | Belum login, token tidak sah/kedaluwarsa, atau signature webhook gagal |
| 403 | Role, kepemilikan atau membership tidak mengizinkan |
| 404 | Endpoint atau resource tidak ditemukan |
| 409 | Resource tidak tersedia, status konflik, duplikat |
| 422 | Validasi data gagal |
| 429 | Batas percobaan auth tercapai |
| 500 | Kesalahan internal; detail hanya di log backend |

## Publik dan autentikasi

| Method | Endpoint | Input / perilaku |
|---|---|---|
| GET | `/health` | Pemeriksaan API dan MySQL |
| POST | `/auth/register` | name, email unik, phone, password ≥10 karakter. Membuat customer, token, dan email verifikasi |
| POST | `/auth/login` | email, password → token dan user |
| POST | `/auth/logout` | Mencabut token yang sedang digunakan |
| POST | `/auth/forgot` | email; respons generik, tautan reset via SMTP |
| POST | `/auth/consume` | kind=`verify`/`reset`, token, password bila reset |
| POST | `/auth/verify` | Login; kirim ulang verifikasi |
| GET/PATCH | `/me` | name, phone, address, photo HTTPS, preferences `{in_app,push,reminders}` |
| GET | `/content` | banner, privacy, terms, help, categories |
| GET | `/providers` | q, type=clinic/hotel, city, facility, max_price; hotel: check_in, check_out, species, kennel_type |
| GET | `/providers/{id}` | Profil, layanan, dokter, jadwal, kandang, addons, ulasan; pending hanya anggota/admin |
| GET | `/providers/{id}/slots` | date (YYYY-MM-DD), doctor_id, service_id → slot mulai/akhir UTC, label waktu lokal, available |
| GET | `/providers/{id}/availability` | check_in, check_out → tiap kandang, total, nights, availability setiap malam |

Throttle auth: 20 request/menit per kombinasi IP dan email. Reset/verifikasi tidak membocorkan token melalui API; baca email lokal pada Mailpit. Password hash tidak dikirim kepada frontend.

## Profil hewan dan file

| Method | Endpoint | Input / perilaku |
|---|---|---|
| GET/POST | `/pets` | List sesuai akses / tambah profil milik customer |
| PATCH | `/pets/{id}` | name, species, breed, birth_date, sex=male/female, weight (0–500], image HTTPS, allergies, conditions, medications, notes, archived=0/1 |
| GET | `/pets/{id}` | pet, records, vaccinations, files; customer tidak melihat internal notes |
| POST | `/files` | multipart `file` + pet_id atau provider_id. Dokter: booking_id untuk lampiran pemeriksaan yang ditugaskan |
| GET | `/files?provider_id={id}` | Metadata berkas verifikasi; anggota provider/admin |
| GET | `/files/{id}` | Download attachment privat setelah otorisasi |
| GET | `/account/export` | Data customer sendiri, hewan, catatan yang dipublikasikan, booking |

Berkas maksimal 5 MB; MIME aktual harus JPEG/PNG/PDF, filename server acak, metadata tersimpan di DB. Upload akun/provider/customer lainnya ditolak.

## Booking, pembayaran, status

| Method | Endpoint | Input / perilaku |
|---|---|---|
| POST | `/bookings` | Umum: kind, provider_id, pet_id, idempotency_key, notes. Klinik: service_id, doctor_id, date, start_at dari slot API. Hotel: kennel_id, check_in, check_out, emergency_contact, addon_ids[] |
| GET | `/bookings` | Filter kind, status, provider_id, from, to; selalu dibatasi role/ownership |
| GET | `/bookings/{id}` | Detail, snapshot, pet/provider, payment, refunds, history, updates, extra_charges, review |
| POST | `/bookings/{id}/status` | status, reason bila cancelled/rejected, note wajib saat check-in/out |
| POST | `/bookings/{id}/reschedule` | date, doctor_id, start_at, reason; clinic ≥24 jam sebelum jadwal |
| POST | `/payments/{id}/simulate` | Customer pemilik; hanya PAYMENT_MODE=simulation |
| POST | `/payments/{id}/record` | Manager/staf/admin, receipt wajib; mencatat pembayaran manual yang sudah diterima |
| POST | `/payments/{id}/refund` | Manager/admin, amount IDR bulat positif ≤sisa, reason; manual/simulation |
| POST | `/webhooks/payment` | Signed HMAC; payment_id, event_id unik, amount, status=paid/pending/failed/expired |
| POST | `/bookings/{id}/updates` | Manager/staf hotel checked_in, type, note |
| POST | `/bookings/{id}/charges` | Manager/staf, amount, reason; usulan biaya hotel saat checked_in/checked_out |
| PATCH | `/charges/{id}` | Customer: status accepted/rejected. Staf/manager: paid + receipt setelah accepted |
| POST | `/bookings/{id}/review` | Customer completed/checked_out: rating 1–5, comment; manager: reply |

Transisi utama:

```text
draft --submitted--> awaiting_payment              (auto-confirm)
draft --submitted--> pending_confirmation          (persetujuan penyedia)
pending_confirmation --> awaiting_payment / rejected
awaiting_payment --payment verified--> confirmed
confirmed --> checked_in / cancelled / no_show
clinic: checked_in --> in_progress --> completed
hotel: checked_in --> checked_out
unpaid hold expired --> expired
```

Booking confirmed tidak dapat dibuat hanya dengan request `status=confirmed`; status tersebut dihasilkan backend setelah pembayaran sah. Customer hanya dapat submit/cancel; provider/dokter/staf dibatasi sesuai peran.

### Signature webhook

Headers:

```text
X-PetCare-Timestamp: <unix seconds>
X-PetCare-Signature: <hex HMAC-SHA256(secret, timestamp + "." + raw_request_body)>
```

Selisih waktu maksimal 300 detik. Tanda tangan menggunakan **byte body mentah**, bukan JSON yang diserialisasi ulang. Webhook dengan event_id yang sama tidak memproses ulang nominal. Event dengan amount berbeda ditolak. Paid/refunded tidak dapat diturunkan oleh event gagal terlambat. Adapter ini kontrak internal; integrasi Midtrans/Xendit/provider lainnya harus memverifikasi format signature resmi mereka dan memetakan event ke kontrak domain ini.

## Kesehatan dan notifikasi

| Method | Endpoint | Input / perilaku |
|---|---|---|
| POST | `/medical-records` | Dokter yang ditugaskan; booking_id, complaint, findings, diagnosis, treatment, instructions, follow_up opsional, visibility published/internal; revision_of opsional untuk addendum |
| POST | `/vaccinations` | Dokter/staf; booking_id, vaccine_name, batch opsional, administered_at, next_due_at |
| GET | `/notifications` | Notifikasi user sendiri, 100 terbaru |
| POST | `/notifications/read` | id opsional; tanpa id tandai semua milik user |
| POST | `/devices` | token registration Firebase milik perangkat pengguna |
| GET | `/dashboard` | stats, bookings, payments, trend, status, popular, vaccines, occupancy; filter from/to/provider_id/kind/status |

Tidak ada endpoint PATCH/DELETE rekam medis. Addendum membuat row baru dengan referensi ke catatan sebelumnya, author dan timestamp. Internal notes tidak termasuk ekspor customer.

## Operasional provider dan admin

| Method | Endpoint | Input / perilaku |
|---|---|---|
| GET | `/my-providers` | Provider anggota user; admin melihat semua status |
| POST/PATCH | `/providers[/{id}]` | name, type, city, address, phone, description, image, facilities[], hours, policy, timezone, auto_confirm |
| POST/PATCH | `/manage/{provider}/{resource}[/{id}]` | resource=services, doctors, schedules, schedule_exceptions, kennels, addons; manager provider/admin |
| GET/POST | `/manage/{provider}/staff` | List anggota / invite name,email,role doctor/staff. Email tautan reset ke Mailpit |
| GET | `/admin/users` | List pengguna tanpa password |
| PATCH | `/admin/users/{id}` | status active/inactive, reason wajib; role hanya Super Admin. Tidak dapat menonaktifkan diri atau Super Admin |
| PATCH | `/admin/providers/{id}` | status verified/pending/rejected/suspended + reason |
| GET | `/admin/audit?q=...` | Jejak audit 300 terbaru; read-only |
| GET/PATCH | `/admin/settings` | Admin baca; Super Admin tulis hold_minutes, reminder_days, banner, categories, privacy, terms, help |
| GET/POST | `/tickets` | List sesuai akses / subject,message |
| PATCH | `/tickets/{id}` | Admin: status open/in_progress/resolved, response |

Field resource:

- services: name, price, duration, description, requirements, active.
- doctors: name, specialization, bio, image, active, user_id (harus akun doctor anggota provider).
- schedules: doctor_id, weekday 0–6 (Minggu=0), start_time, end_time, slot_duration, capacity, active.
- schedule_exceptions: doctor_id, date, reason. Tutup satu tanggal penuh.
- kennels: name, species, size, capacity, blocked_units, price, facilities[], active, minimum_age_months, requires_vaccine.
- addons: name, price (sekali per booking), description, active.

Laporan CSV dan bukti transaksi TXT dihasilkan frontend dari data API yang sudah diotorisasi. Bukti transaksi menyatakan metode simulation/manual/gateway secara eksplisit. Biaya tambahan dicatat terpisah; nilai tersebut belum termasuk metrik pembayaran awal dalam laporan.
