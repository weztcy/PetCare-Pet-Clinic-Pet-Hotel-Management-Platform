# PetCare — API Documentation

**PetCare** is a multi-provider *Pet Clinic* and *Pet Hotel* management platform. The backend API serves public clinic/pet hotel search, pet profile management, doctor consultation scheduling and kennel availability, bookings with *idempotency keys* and temporary quota *holds*, payments (*simulation*, *manual*, and *gateway webhook*), medical records & vaccinations, daily boarding updates, extra charges, medical file uploads, in-app & FCM push notifications, support tickets, as well as admin panel & audit logs.

- **Language & Runtime:** PHP `8.4` (`^8.2` in `composer.json`) + Apache (`mod_rewrite`, `mod_headers`)
- **Framework:** CodeIgniter `4.7` (`codeigniter4/framework: ^4.7`)
- **Database:** MySQL 8.4 (`MySQLi` driver, `utf8mb4` charset)
- **Background Worker:** CLI Command `php spark petcare:reminders` (executed every 60 seconds by the `worker` service for hold expiration, vaccine/service reminders, and FCM push delivery)
- **Default Port:** `80` (internal Apache container), mapped to `127.0.0.1:8180` in Docker Compose (`backend`), and accessed via the frontend Nginx proxy at `http://localhost:5180`

---

## 1. General Information & Base URL

### 1.1 Base URL
| Environment | Base URL | Notes |
| :--- | :--- | :--- |
| **Backend Direct (Docker)** | `http://localhost:8180` | Port mapping `127.0.0.1:8180:80` in `compose.yaml` |
| **Via Frontend Nginx Proxy (Docker)** | `http://localhost:5180` | Nginx forwards `/api/*` to `http://backend:80` |
| **Via Vite Dev Proxy** | `http://localhost:5173` | `frontend/vite.config.ts` forwards `/api` to `http://127.0.0.1:8180` |
| **API Route Prefix** | `/api` | All endpoints are under `/api/*` (plus `GET /` alias to `health`) |

### 1.2 Request & Response Format
- **Request Content-Type:**
  - General: `application/json` (if `Content-Type` contains `application/json`, payload is parsed via `getJSON(true)`; otherwise reads `getPost()` form-urlencoded/multipart).
  - File upload (`POST /api/files`): `multipart/form-data` with a `file` field and related text fields (`pet_id`, `provider_id`, or `booking_id`).
- **Response Content-Type:**
  - General: `application/json` (all responses from the dispatcher include the `Cache-Control: no-store` header, except `/api/health` and file downloads).
  - File download (`GET /api/files/{id}`): Original binary file stream with download headers from `WRITEPATH . 'uploads/'`.
- **Timestamp & Date Format:**
  - Database timestamps are stored in **UTC** (`YYYY-MM-DD HH:MM:SS`, via `gmdate('Y-m-d H:i:s')`). Specifically, `/api/health` returns ISO 8601 (`gmdate('c')`).
  - Date inputs (`date`, `check_in`, `check_out`, `birth_date`, `administered_at`, `next_due_at`, `follow_up`, `from`, `to`) must use `YYYY-MM-DD` format.
  - Doctor schedule slot and kennel availability calculations convert local dates based on the provider's timezone (`providers.timezone`, default `Asia/Jakarta`) to/from UTC.
- **ID Type:** `BIGINT UNSIGNED` (positive integer).
- **Note on MySQLi Data Types:** MySQLi in PHP returns some numeric/boolean columns as strings or integers depending on the driver; client code should handle types flexibly (or cast to integer/float).

---

## 2. Authentication & Authorization

### 2.1 Authentication Mechanism
PetCare uses an **Opaque Bearer Token** stored as a SHA-256 hash in the `tokens` table (not JWT):
1. Upon `POST /api/auth/login` or `POST /api/auth/register`, the server generates a random 32-byte token (`64` hex characters), stores `SHA256(token)` in the `tokens` table with a **24-hour** expiration (`time() + 86400`), and returns `{ "data": { "token": "...", "user": { ... } } }`.
2. On every authenticated endpoint, send the token in the HTTP header:
   ```http
   Authorization: Bearer <token>
   ```
3. `AuthService::authenticate()` validates `tokens.token_hash = SHA256(token)`, `tokens.expires_at > UTC_TIMESTAMP()`, and `users.status = 'active'`.
4. **Refresh Token:** There is no refresh endpoint; tokens have a fixed 24-hour lifetime.
5. **Logout:** `POST /api/auth/logout` deletes the current token row from the `tokens` table.
6. **Password Reset & Account Verification (`action_tokens`):** Single-use tokens valid for **30 minutes** (`time() + 1800`) are sent via SMTP (`MAIL_HOST`/`MAIL_PORT`, default `mailpit:1025`) with the link `{APP_ORIGIN}/auth?kind={verify|reset}&token={token}`. Upon successful password reset (`POST /api/auth/consume`), all login tokens for that user in `tokens` are deleted. Password length must be **10–72 characters** (`password_hash(..., PASSWORD_DEFAULT)`).

### 2.2 Roles & Permissions (RBAC)
Authorization has two levels:
1. **Global Role (`users.role`):** `customer`, `provider`, `staff`, `doctor`, `admin`, `super_admin`.
2. **Provider Membership (`provider_members.role`):** `manager`, `staff`, `doctor`.

| Role | Scope | Primary Permissions |
| :--- | :--- | :--- |
| **Public (Anonymous)** | Global | Health check, verified provider catalog, provider details, clinic slots & kennel availability for verified providers, static content (`/api/content`), register, login, forgot password, consume token, and payment webhook (HMAC validation). |
| **customer** | Own | Profile (`/api/me`), account data export (`/api/account/export`), CRUD pets (`pets`), create booking (requires `verified_at != null`), view & cancel own bookings (`>= 24 hours` before `confirmed`), simulate payment (`PAYMENT_MODE=simulation`), accept/reject `extra_charges`, submit review after `completed`/`checked_out`, upload files for own pets, notifications, register push devices, support tickets. |
| **doctor** | Member provider + assigned bookings (`doctors.user_id`) | View pets & medical history from active/related bookings assigned to them, transition bookings only to `in_progress` and `completed`, create `medical_records` (exclusively `role === 'doctor'` in `users` and `provider_members`), create `vaccinations`, upload examination attachments via `booking_id`. Cannot record payments/refunds/boarding updates/extra charges. |
| **staff** | Provider where they are a `provider_members` member | Manage booking transitions (`awaiting_payment`, `rejected`, `checked_in`, `checked_out`, `no_show`, `cancelled`), record manual payments (`payments/{id}/record`), record `vaccinations`, create `boarding_updates`, propose `extra_charges` and mark `paid`, download related pet/provider files. |
| **provider** (`manager` in `provider_members`) | Managed provider | All `staff` permissions (except writing doctor `medical_records`) + create/update provider profile, manage `services`, `doctors`, `schedules`, `schedule_exceptions`, `kennels`, `addons`, invite/view `staff` & `doctor`, process non-gateway payment `refund`, reply to `reviews`, and upload provider files. *(Note: a `customer` user who creates a new provider is automatically promoted to `provider` and becomes `manager`.)* |
| **admin** | Global | Full read/manage access to providers, view all users, moderate account status (`active`/`inactive` except `super_admin`/`admin`/self), verify providers (`verified`/`rejected`/`suspended`/`pending`), view `audit_logs`, read `admin/settings`, reply to `tickets`. Cannot write `medical_records` or modify system `settings`. |
| **super_admin** | Global | All `admin` permissions + change user `role` in `PATCH /api/admin/users/{id}` and modify platform configuration in `PATCH /api/admin/settings`. |

---

## 3. Standard Response Format & Error Handling

### 3.1 Success Response Pattern
All JSON endpoints (except binary file downloads at `GET /api/files/{id}`) wrap results inside a `data` key:
```json
{
  "data": ...
}
```
- **Single Resource / Action Result:** `{ "data": { "id": 1, ... } }` or `{ "data": { "message": "..." } }`.
- **List / Collection:** `{ "data": [ ... ] }`.
- **Pagination:** No `page`/`limit` pagination; some queries use static SQL limits (e.g., `LIMIT 100` on `providers` and `notifications`).

### 3.2 Error Response Pattern
The `try/catch` block in `Api::dispatch` catches `DomainException` and `\Throwable` and returns a uniform JSON format:
```json
{
  "error": {
    "message": "Error message."
  }
}
```

### 3.3 HTTP Status Code Table
| Status Code | Meaning & Actual Usage in Codebase |
| :--- | :--- |
| `200 OK` | All successful API requests (including creation `POST`s & file downloads). |
| `400 Bad Request` | Handled by `DomainException` if code is set to 400 (most validations in `Store::fail()` use `422` by default). |
| `401 Unauthorized` | Token missing/invalid/expired, login failed, or payment webhook HMAC timestamp/signature verification failed. |
| `403 Forbidden` | Insufficient role or provider membership, unverified email when booking, simulation mode disabled, or not the pet/booking owner or assigned doctor. |
| `404 Not Found` | Endpoint unmatched in `Api::dispatch` router or record (`row()`) not found in table. |
| `409 Conflict` | Email/review already registered, overlapping doctor schedule, kennel capacity below active reservations, slot/kennel full, invalid status transition, hold expired, payment event amount mismatch, or refund on `gateway` payment. |
| `422 Unprocessable Entity` | Default `Store::fail()` / `DomainException` for required field validation, date/email/phone/password format, numeric/text bounds, or payload not being a JSON array/object. |
| `429 Too Many Requests` | Exceeded `throttler` limit on `POST /api/auth/*` endpoints (20 requests/60 seconds per IP + email combination). |
| `500 Internal Server Error` | Unexpected PHP/database error (generic `"A server error occurred. Please try again."` message). |

---

## 4. Endpoint Summary (Quick Reference)

Total documented endpoints: **57** endpoints under `/api/*` (plus `GET /` as an alias for `/api/health`).

| Module | Method | Endpoint | Auth / Role | Description |
| :--- | :--- | :--- | :--- | :--- |
| **System & Content** | `GET` | `/api/health` (also `GET /`) | Public | Check API & MySQL database health |
| **System & Content** | `GET` | `/api/content` | Public | Banner, privacy, terms, help, & pet category list |
| **Auth & Account** | `POST` | `/api/auth/register` | Public (Rate Limit) | Register `customer` account + send verification email |
| **Auth & Account** | `POST` | `/api/auth/login` | Public (Rate Limit) | Login & create 24-hour bearer token |
| **Auth & Account** | `POST` | `/api/auth/forgot` | Public (Rate Limit) | Request password reset link |
| **Auth & Account** | `POST` | `/api/auth/consume` | Public (Rate Limit) | Consume email verification or password reset token |
| **Auth & Account** | `GET` | `/api/me` | Authenticated | Currently signed-in user profile |
| **Auth & Account** | `PATCH` | `/api/me` | Authenticated | Update profile, preferences, and HTTPS photo URL |
| **Auth & Account** | `POST` | `/api/auth/logout` | Authenticated | Delete active session token |
| **Auth & Account** | `POST` | `/api/auth/verify` | Authenticated | Resend email verification link |
| **Auth & Account** | `GET` | `/api/account/export` | `customer` | Export account data, pet history, and booking list |
| **Public Catalog** | `GET` | `/api/providers` | Public | Search & filter `verified` clinics/pet hotels |
| **Public Catalog** | `GET` | `/api/providers/{id}` | Public (or Member if unverified) | Provider details, services, doctors, schedules, kennels, add-ons, reviews |
| **Public Catalog** | `GET` | `/api/providers/{id}/slots` | Public (or Member if unverified) | Available clinic consultation time slots per date |
| **Public Catalog** | `GET` | `/api/providers/{id}/availability` | Public (or Member if unverified) | Pet hotel kennel availability per date range |
| **Pets & Clinical** | `GET` | `/api/pets` | Authenticated | List pets scoped by role |
| **Pets & Clinical** | `POST` | `/api/pets` | `customer` | Add a new pet profile |
| **Pets & Clinical** | `PATCH` | `/api/pets/{id}` | `customer` (owner) | Update pet profile |
| **Pets & Clinical** | `GET` | `/api/pets/{id}` | Owner / Related Provider / Admin | Pet details, medical records, vaccinations, and attachments |
| **Pets & Clinical** | `POST` | `/api/medical-records` | `doctor` (provider member) | Record clinical examination (supports revisions) |
| **Pets & Clinical** | `POST` | `/api/vaccinations` | `doctor` / `staff` (provider member) | Record pet vaccination history |
| **Bookings & Payments** | `GET` | `/api/bookings` | Authenticated | List bookings scoped by role with filters |
| **Bookings & Payments** | `POST` | `/api/bookings` | `customer` (verified) | Create clinic/hotel draft booking (idempotent + hold) |
| **Bookings & Payments** | `GET` | `/api/bookings/{id}` | Owner / Provider Member / Admin | Full booking details, payment, updates, refunds, charges |
| **Bookings & Payments** | `POST` | `/api/bookings/{id}/status` | Owner / Provider Member / Admin | Booking workflow status transition |
| **Bookings & Payments** | `POST` | `/api/bookings/{id}/reschedule` | Owner / Provider Member / Admin | Reschedule clinic booking (`>= 24 hours` before start) |
| **Bookings & Payments** | `POST` | `/api/bookings/{id}/updates` | `manager` / `staff` / Admin | Send daily boarding update (`checked_in`) |
| **Bookings & Payments** | `POST` | `/api/bookings/{id}/charges` | `manager` / `staff` / Admin | Propose extra charges during/after boarding |
| **Bookings & Payments** | `PATCH` | `/api/charges/{id}` | Owner (`accepted`/`rejected`) or Staff (`paid`) | Respond to or settle extra charge |
| **Bookings & Payments** | `POST` | `/api/bookings/{id}/review` | Owner (submit review) / `manager` (reply) | Submit rating & review or reply to review |
| **Bookings & Payments** | `POST` | `/api/payments/{id}/simulate` | `customer` (owner) | Simulate payment (`PAYMENT_MODE=simulation`) |
| **Bookings & Payments** | `POST` | `/api/payments/{id}/record` | `manager` / `staff` / Admin | Record manual payment with receipt/reference |
| **Bookings & Payments** | `POST` | `/api/payments/{id}/refund` | `manager` / Admin | Process non-gateway payment refund |
| **Bookings & Payments** | `POST` | `/api/webhooks/payment` | Public (HMAC-SHA256) | Payment event webhook from payment gateway |
| **Provider Management** | `GET` | `/api/dashboard` | Authenticated | KPI metrics, trends, due vaccines, & kennel occupancy |
| **Provider Management** | `GET` | `/api/my-providers` | Authenticated | List managed/joined providers (all for Admin) |
| **Provider Management** | `POST` | `/api/providers` | `customer` / `provider` / Admin | Register a new provider (`status='pending'`) |
| **Provider Management** | `PATCH` | `/api/providers/{id}` | `manager` / Admin | Update provider profile |
| **Provider Management** | `POST` | `/api/manage/{providerId}/{resource}` | `manager` / Admin | Add catalog resource (`services`/`doctors`/`schedules`/`schedule_exceptions`/`kennels`/`addons`) |
| **Provider Management** | `PATCH` | `/api/manage/{providerId}/{resource}/{id}` | `manager` / Admin | Update provider catalog resource |
| **Provider Management** | `GET` | `/api/manage/{providerId}/staff` | `manager` / Admin | List staff and doctors at provider |
| **Provider Management** | `POST` | `/api/manage/{providerId}/staff` | `manager` / Admin | Invite new staff/doctor & send set-password link |
| **Notifications & Files** | `GET` | `/api/notifications` | Authenticated | List user's latest 100 notifications |
| **Notifications & Files** | `POST` | `/api/notifications/read` | Authenticated | Mark one or all notifications as read |
| **Notifications & Files** | `POST` | `/api/devices` | Authenticated | Register FCM device token for push notifications |
| **Notifications & Files** | `POST` | `/api/files` | Pet owner / `manager` / `doctor` | Upload JPG/PNG/PDF file (max 5 MB) |
| **Notifications & Files** | `GET` | `/api/files` | Provider member / Admin | List files belonging to a `provider_id` |
| **Notifications & Files** | `GET` | `/api/files/{id}` | Pet owner / Related Provider / Admin | Download stored file |
| **Admin & Tickets** | `GET` | `/api/admin/users` | `admin` / `super_admin` | List all platform users |
| **Admin & Tickets** | `PATCH` | `/api/admin/users/{id}` | `admin` / `super_admin` (`role` only `super_admin`) | Update user active status & role |
| **Admin & Tickets** | `PATCH` | `/api/admin/providers/{id}` | `admin` / `super_admin` | Verify/reject/suspend provider |
| **Admin & Tickets** | `GET` | `/api/admin/audit` | `admin` / `super_admin` | Platform audit log history (filter `?q=`) |
| **Admin & Tickets** | `GET` | `/api/admin/settings` | `admin` / `super_admin` | Read global system configuration |
| **Admin & Tickets** | `PATCH` | `/api/admin/settings` | `super_admin` | Update global system configuration |
| **Admin & Tickets** | `GET` | `/api/tickets` | Authenticated | List support tickets (own, or all for Admin) |
| **Admin & Tickets** | `POST` | `/api/tickets` | Authenticated | Create a new support ticket |
| **Admin & Tickets** | `PATCH` | `/api/tickets/{id}` | `admin` / `super_admin` | Update support ticket status & reply |

---

## 5. Endpoint Details by Module

### 5.1 System & Public Content

#### `GET /api/health` (and `GET /`)
- **Description & Business Behavior:** Checks MySQL connectivity (`SELECT 1`) and returns service status in UTC ISO 8601 format.
- **Access:** Public.
- **Success Response (`200 OK`):**
  ```json
  {
    "data": {
      "status": "ok",
      "service": "PetCare API",
      "database": "ok",
      "time": "2026-11-27T07:30:00+00:00"
    }
  }
  ```

#### `GET /api/content`
- **Description & Business Behavior:** Retrieves public content configuration from the `settings` table: `banner`, `privacy`, `terms`, `help`, and `categories` (supported pet species list).
- **Access:** Public.
- **Success Response (`200 OK`):**
  ```json
  {
    "data": {
      "banner": "Best companion for your little friend.",
      "privacy": "...",
      "terms": "...",
      "help": "...",
      "categories": ["Cat", "Dog", "Rabbit", "Bird", "Other"]
    }
  }
  ```

---

### 5.2 Authentication & Account (`AuthService`)

#### `POST /api/auth/register`
- **Description & Business Behavior:** Registers a new `customer` account, sends a verification link email (`kind=verify`), records an audit log, and immediately logs in (returning a 24-hour `token` and `user` object).
- **Access:** Public. Subject to auth rate limiter (20 req/60 sec).
- **Request Body:**

| Name | Type | Required | Validation / Rules | Description |
| :--- | :--- | :--- | :--- | :--- |
| `name` | string | Yes | Trimmed, max 150 characters | Full name |
| `email` | string | Yes | `FILTER_VALIDATE_EMAIL`, lowercase, unique | Email address |
| `password` | string | Yes | 10–72 characters | Password |
| `phone` | string | Yes | Regex `/^[+0-9 ()-]{7,30}$/` | Phone number |

- **Success Response (`200 OK`):** `{ "data": { "token": "...", "user": { "id": 1, "name": "...", "email": "...", "role": "customer", ... } } }`.
- **Error Response:** `409` (email already registered), `422` (validation), `429`.

#### `POST /api/auth/login`
- **Description & Business Behavior:** Verifies email and password on an account with `status='active'`, creates a 24-hour session token, and records an `auth.login` audit log.
- **Access:** Public. Subject to auth rate limiter.
- **Request Body:** `email` (string, required), `password` (string, required).
- **Success Response (`200 OK`):** `{ "data": { "token": "...", "user": { ... } } }`.
- **Error Response:** `401` (email or password mismatch), `422`, `429`.
- **Example `curl`:**
  ```bash
  curl -X POST http://localhost:8180/api/auth/login \
    -H "Content-Type: application/json" \
    -d '{"email":"customer@petcare.test","password":"PetCare2026!"}'
  ```

#### `POST /api/auth/forgot`
- **Description & Business Behavior:** If the email is registered, creates an `action_tokens` entry with `kind='reset'` (valid for 30 minutes) and sends a recovery link email.
- **Access:** Public. Subject to auth rate limiter.
- **Request Body:** `{ "email": "customer@petcare.test" }`.
- **Success Response (`200 OK`):** `{ "data": { "message": "..." } }`.

#### `POST /api/auth/consume`
- **Description & Business Behavior:** Redeems an active `action_tokens` record (`expires_at > now`) with `FOR UPDATE` row locking:
  - If `kind === 'reset'`: validates `password` (10–72 characters), updates the password, and deletes all `tokens` sessions for that user.
  - If `kind !== 'reset'` (e.g., `'verify'`): sets `users.verified_at = now`.
- **Access:** Public. Subject to auth rate limiter.
- **Request Body:** `token` (string, required), `kind` (`"verify"` | `"reset"`, required), `password` (string, required if `kind === "reset"`, 10–72 characters).
- **Success Response (`200 OK`):** `{ "data": { "message": "..." } }`.
- **Error Response:** `422` (invalid/expired token or password length not met), `429`.

#### `GET /api/me`
- **Description & Business Behavior:** Returns the current user's profile object (without `password_hash`, with decoded `preferences`).
- **Access:** Authenticated.
- **Success Response (`200 OK`):** `{ "data": { "id": 1, "name": "...", "role": "customer", ... } }`.

#### `PATCH /api/me`
- **Description & Business Behavior:** Updates `name`, `phone`, `address`, `preferences` (`in_app`, `push`, `reminders`), and `photo` (must be an `https://` URL, max 2000 characters).
- **Access:** Authenticated.
- **Request Body:** Optional fields (`name` max 150 & non-empty if sent; `phone` regex `/^[+0-9 ()-]{7,30}$/`; `address` max 500; `preferences` object; `photo` HTTPS URL max 2000).
- **Success Response (`200 OK`):** `{ "data": { ...updatedUser } }`.

#### `POST /api/auth/logout`
- **Description & Business Behavior:** Deletes the current Bearer token from the `tokens` table.
- **Access:** Authenticated.
- **Success Response (`200 OK`):** `{ "data": { "message": "..." } }`.

#### `POST /api/auth/verify`
- **Description & Business Behavior:** Resends the account verification link email (`kind=verify`) to the currently signed-in user's email address.
- **Access:** Authenticated.
- **Success Response (`200 OK`):** `{ "data": { "message": "..." } }`.

#### `GET /api/account/export`
- **Description & Business Behavior:** Exports all customer account data: profile (`account`), all pets with their medical/vaccination/file history (`pets`), and booking list (`bookings`).
- **Access:** `customer`.
- **Success Response (`200 OK`):** `{ "data": { "account": {...}, "pets": [...], "bookings": [...] } }`.

---

### 5.3 Provider Catalog & Availability (`CatalogService`, `BookingService`)

#### `GET /api/providers`
- **Description & Business Behavior:** Searches up to 100 `verified` providers (sorted `rating DESC, id ASC`). If hotel filters are included (`check_in` + `check_out`, `species`, or `kennel_type`), automatically filters `hotel`/`both` types and calculates real-time availability. Each item includes `min_price`.
- **Access:** Public.
- **Query Parameters:**

| Parameter | Type | Required | Description |
| :--- | :--- | :--- | :--- |
| `q` | string | No | Search on provider name, city, description, or service name |
| `type` | string | No | `clinic` or `hotel` (`both` providers are also included) |
| `city` | string | No | City substring filter |
| `facility` | string | No | Facility substring filter |
| `check_in` | string (`YYYY-MM-DD`) | No | Stay start date (must be paired with `check_out`) |
| `check_out` | string (`YYYY-MM-DD`) | No | Stay end date (1–90 nights) |
| `species` | string | No | Kennel species filter (also matches `'All'` kennels) |
| `kennel_type` | string | No | Kennel type name filter |
| `max_price` | number | No | Upper bound for `min_price` |

- **Success Response (`200 OK`):** `{ "data": [ { "id": 1, "name": "...", "min_price": 150000, ... } ] }`.

#### `GET /api/providers/{id}`
- **Description & Business Behavior:** Retrieves provider details along with `services`, `doctors` (without `user_id` field), `kennels`, `schedules`, `schedule_exceptions`, `addons`, and `published` `reviews`. If the provider's status is not yet `verified`, only provider members or admins can access it.
- **Access:** Public (for `verified` providers); Provider member / Admin (if not yet `verified`).
- **Success Response (`200 OK`):** `{ "data": { ...provider, "services": [...], "doctors": [...], "kennels": [...], "schedules": [...], "schedule_exceptions": [...], "addons": [...], "reviews": [...] } }`.

#### `GET /api/providers/{id}/slots`
- **Description & Business Behavior:** Generates available clinic consultation time slots on `date` (in the provider's timezone), excluding past slots, inactive doctors, dates in `schedule_exceptions`, and calculating remaining capacity (`available`) based on active bookings.
- **Access:** Public (or provider member if not yet `verified`).
- **Query Parameters:** `date` (`YYYY-MM-DD`, **required**), `doctor_id` (optional), `service_id` (optional, determines service duration, default 30 minutes), `exclude` (optional, booking ID excluded during reschedule).
- **Success Response (`200 OK`):** `{ "data": [ { "doctor_id": 1, "doctor_name": "drh. Amelia Putri", "start_at": "2026-12-01 01:00:00", "end_at": "2026-12-01 01:30:00", "label": "08:00", "available": 1, "timezone": "Asia/Jakarta" } ] }`.

#### `GET /api/providers/{id}/availability`
- **Description & Business Behavior:** Retrieves availability of all active kennels (`kennels`) for the `check_in` to `check_out` range (1–90 nights), including total price `nights * price`, minimum `available` count, and daily breakdown in `calendar`.
- **Access:** Public (or provider member if not yet `verified`).
- **Query Parameters:** `check_in` (`YYYY-MM-DD`, **required**), `check_out` (`YYYY-MM-DD`, **required**), `exclude` (optional).
- **Success Response (`200 OK`):** `{ "data": [ { "id": 1, "name": "Cozy Cat Suite", "nights": 2, "total": 250000, "available": 8, "calendar": [ ... ] } ] }`.

---

### 5.4 Pets & Clinical Records (`CatalogService`, `ClinicalService`)

#### `GET /api/pets`
- **Description & Business Behavior:** Returns pets scoped by role: `customer` sees their own; `admin`/`super_admin` sees all; provider staff/doctors only see pets with active/historical bookings (excluding `draft`/`cancelled`/`rejected`/`expired`) at their provider (`doctor` only sees those assigned to them).
- **Access:** Authenticated.
- **Success Response (`200 OK`):** `{ "data": [ ... ] }`.

#### `POST /api/pets` & `PATCH /api/pets/{id}`
- **Description & Business Behavior:** Creates (`POST`) or updates (`PATCH`) a customer's pet profile.
- **Access:** `customer` (`PATCH` is restricted to `owner_id`).
- **Request Body:** `name` (required, max 100), `species` (required, must exist in `settings.categories`), `breed` (required, max 100), `birth_date` (required, `YYYY-MM-DD`, `<= today` Asia/Jakarta), `sex` (required, `"male"` | `"female"`), `weight` (required, numeric `> 0` up to `500`), plus optional `image` (`https://...` or `/assets/[a-z0-9]+.jpg`), `allergies`, `conditions`, `medications`, `notes` (max 2000), `archived` (`0` | `1`).
- **Success Response (`200 OK`):** `{ "data": { ...pet } }`.

#### `GET /api/pets/{id}`
- **Description & Business Behavior:** Retrieves pet details along with `records` (`medical_records`), `vaccinations`, and `files`, and records a `medical.viewed` audit log. Owners only see `'published'` medical records; provider doctors/staff only see records/vaccinations from providers they belong to.
- **Access:** Pet owner, Provider with related booking, or Admin.
- **Success Response (`200 OK`):** `{ "data": { "pet": {...}, "records": [...], "vaccinations": [...], "files": [...] } }`.

#### `POST /api/medical-records`
- **Description & Business Behavior:** Records a clinical examination on a clinic visit in `checked_in`, `in_progress`, or `completed` status. Strictly requires `actor.role === 'doctor'` and `member.role === 'doctor'` (admin/manager cannot impersonate a doctor). Supports `revision_of` to revise a record on the same `booking_id`. If `visibility === 'published'` (default), sends a notification to the pet owner.
- **Access:** `doctor` who is a provider member and assigned to the booking.
- **Request Body:** `booking_id` (required), `complaint` (required), `findings` (required), `diagnosis` (required), `treatment` (required), `instructions` (required), `follow_up` (optional, `YYYY-MM-DD`), `visibility` (optional, `"published"` | `"internal"`), `revision_of` (optional, `medical_records` ID).
- **Success Response (`200 OK`):** `{ "data": { ...medicalRecord } }`.
- **Error Response:** `403`, `422`.

#### `POST /api/vaccinations`
- **Description & Business Behavior:** Records pet vaccination history on a clinic visit in `checked_in`, `in_progress`, or `completed` status, and sends a notification to the owner.
- **Access:** `doctor` or `staff` provider member on the associated booking.
- **Request Body:** `booking_id` (required), `vaccine_name` (required), `administered_at` (required, `YYYY-MM-DD`, `<= today` provider timezone), `next_due_at` (required, `YYYY-MM-DD`, `> administered_at`), `batch` (optional).
- **Success Response (`200 OK`):** `{ "data": { ...vaccination } }`.

---

### 5.5 Bookings, Transitions, Payments & Extra Charges (`BookingService`, `ClinicalService`, `ExtrasService`, `OperationsService`)

#### `GET /api/bookings`
- **Description & Business Behavior:** Runs `expire()` for overdue holds, then returns the booking list scoped by role (customer: own; staff/doctor: their provider's; admin: all).
- **Access:** Authenticated.
- **Query Parameters:** `kind` (`clinic` | `hotel`), `status`, `provider_id`, `from` (`YYYY-MM-DD`), `to` (`YYYY-MM-DD`, filtered by local service date per `snapshot.timezone`).
- **Success Response (`200 OK`):** `{ "data": [ ... ] }`.

#### `POST /api/bookings`
- **Description & Business Behavior:** Creates a new booking (`status = 'draft'`) along with a `payments` row (`status = 'unpaid'`, `reference = 'PAY-...'`). Supports idempotency via `(customer_id, idempotency_key)`: if the same `idempotency_key` is resent, returns the existing booking details without duplicating quota. Locks the provider row (`FOR UPDATE`), checks customer `verified_at`, sets `hold_until = now + hold_minutes` (default 15 minutes), and stores the pricing/policy `snapshot`.
- **Access:** `customer` with verified email (`verified_at != null`).
- **Request Body:**
  - General: `kind` (`"clinic"` | `"hotel"`, required), `provider_id` (required), `pet_id` (required, owned by customer & unarchived), `idempotency_key` (required, max 100), `notes` (optional), `emergency_contact` (required for `hotel`, max 150).
  - `kind === "clinic"` specific: `service_id`, `doctor_id`, `date` (`YYYY-MM-DD`), `start_at` (`YYYY-MM-DD HH:MM:SS` UTC per `/slots` result).
  - `kind === "hotel"` specific: `kennel_id`, `check_in` (`YYYY-MM-DD`, `>= today`), `check_out` (`YYYY-MM-DD`), `addon_ids` (optional array of active provider add-on IDs, max 20 items). Validates `species`, `minimum_age_months`, and `requires_vaccine` (valid vaccine `next_due_at >= check_out`).
- **Success Response (`200 OK`):** `{ "data": { ...fullBookingDetails } }`.
- **Error Response:** `403` (email unverified / not customer), `404`, `409` (slot or kennel full), `422` (species/age/vaccine/input validation).
- **Example `curl`:**
  ```bash
  curl -X POST http://localhost:8180/api/bookings \
    -H "Authorization: Bearer <TOKEN>" \
    -H "Content-Type: application/json" \
    -d '{"kind":"clinic","provider_id":1,"pet_id":1,"service_id":1,"doctor_id":1,"date":"2026-12-01","start_at":"2026-12-01 01:00:00","idempotency_key":"req-001"}'
  ```

#### `GET /api/bookings/{id}`
- **Description & Business Behavior:** Retrieves full booking details: `pet`, `provider`, `payment`, `updates`, `history` (booking audit log), `refunds`, `review`, `extra_charges`, and `payment_mode`.
- **Access:** Booking owner, related provider member (doctors only for bookings assigned to them), or Admin.

#### `POST /api/bookings/{id}/status`
- **Description & Business Behavior:** Executes a booking status transition with role validation, re-checking availability on `submitted`/`awaiting_payment`, and business rules:
  - `customer` may only send `status: "submitted"` (from `draft`, transitions to `awaiting_payment` if `provider.auto_confirm = 1` or `pending_confirmation` if `0`) or `"cancelled"` (if from `confirmed`, at least `24 hours` before `start_at`).
  - `doctor` may only transition to `"in_progress"` (from `checked_in` on clinic) or `"completed"` (from `in_progress`).
  - `staff` / `manager` / `admin` may perform all valid transitions: `pending_confirmation -> awaiting_payment | rejected | cancelled`, `awaiting_payment -> cancelled`, `confirmed -> checked_in | cancelled | no_show` (`no_show` at least 30 minutes after `start_at`), `checked_in -> checked_out` (hotel) or `in_progress` (clinic).
  - Transitions to `cancelled`/`rejected` require `reason`; transitions to `checked_in`/`checked_out` require `note`.
- **Access:** Per the transition rules above.
- **Request Body:** `status` (string, required), `reason` (required for `cancelled`/`rejected`), `note` (required for `checked_in`/`checked_out`, optional for others).
- **Success Response (`200 OK`):** `{ "data": { ...updatedBookingDetails } }`.

#### `POST /api/bookings/{id}/reschedule`
- **Description & Business Behavior:** Reschedules a `clinic` booking in `confirmed` or `awaiting_payment` status at least **24 hours** before the current `start_at`. Updates `start_at`, `end_at`, `doctor_id`, and `snapshot`.
- **Access:** Booking owner, related provider member, or Admin.
- **Request Body:** `date` (`YYYY-MM-DD`, required), `start_at` (`YYYY-MM-DD HH:MM:SS` UTC, required), `doctor_id` (required), `reason` (required).
- **Success Response (`200 OK`):** `{ "data": { ...updatedBookingDetails } }`.

#### `POST /api/bookings/{id}/updates`
- **Description & Business Behavior:** Adds a daily boarding update on a `hotel` booking currently in `checked_in` status, and sends a notification to the pet owner.
- **Access:** `manager`, `staff`, or Admin (not `doctor`).
- **Request Body:** `type` (string, required, max 30 characters, e.g., `"daily"`), `note` (string, required, max 5000 characters).
- **Success Response (`200 OK`):** `{ "data": { ...boardingUpdate } }`.

#### `POST /api/bookings/{id}/charges` & `PATCH /api/charges/{id}`
- **Description & Business Behavior:** Proposes an extra charge (`POST`) on a `hotel` booking in `checked_in`/`checked_out` status (`status = 'proposed'`), then the owner accepts/rejects (`PATCH` with `status: "accepted" | "rejected"`), and staff records settlement (`PATCH` with `status: "paid"` and required `receipt` after `accepted`).
- **Access:** `POST`: `manager`/`staff`/Admin; `PATCH` (`accepted`/`rejected`): booking owner; `PATCH` (`paid`): `manager`/`staff`/Admin.
- **Request Body (`POST`):** `amount` (integer `1–100000000`, required), `reason` (string, required).
- **Request Body (`PATCH`):** `status` (`"accepted"` | `"rejected"` | `"paid"`, required), `receipt` (required if `status === "paid"`).
- **Success Response (`200 OK`):** `{ "data": { ...extraCharge } }`.

#### `POST /api/bookings/{id}/review`
- **Description & Business Behavior:** If the body contains `reply`, the provider manager replies to an existing review. Otherwise, the booking owner submits a review (once per booking) after `completed` or `checked_out` status, and updates the `providers.rating` average.
- **Access:** Booking owner Customer (submit review) or provider `manager`/Admin (reply to review via `reply`).
- **Request Body:** `rating` (integer `1–5`, required when creating a review) & `comment` (optional, max 2000), OR `reply` (string max 2000, when replying).
- **Success Response (`200 OK`):** `{ "data": { "message": "..." } }`.

#### `POST /api/payments/{id}/simulate` & `POST /api/payments/{id}/record`
- **Description & Business Behavior:** Completes a payment (`id` = ID in `payments` table) for an `awaiting_payment` booking whose slot/kennel is still valid & hold has not expired. Updates `payments.status = 'paid'` and `bookings.status = 'confirmed'`.
  - `/simulate`: only active when `PAYMENT_MODE=simulation` and called by the booking owner customer.
  - `/record`: called by `manager`/`staff`/Admin for manual payments and requires `receipt`.
- **Request Body:** `{}` on `/simulate`; `{ "receipt": "TRF-BCA-001" }` (`receipt` required) on `/record`.
- **Success Response (`200 OK`):** `{ "data": { "status": "paid", "requires_review": false } }`.

#### `POST /api/payments/{id}/refund`
- **Description & Business Behavior:** Records a full or partial refund by the provider manager for a `paid` or `partially_refunded` payment with a non-`gateway` method (`simulation`/`manual`).
- **Access:** Provider `manager` or Admin.
- **Request Body:** `amount` (integer `> 0` and `<= amount - refunded_amount`, required), `reason` (string, required).
- **Success Response (`200 OK`):** `{ "data": { ...updatedPayment } }`.
- **Error Response:** `409` if `method === 'gateway'` (gateway refunds must be processed on the gateway), `422` if amount is invalid.

#### `POST /api/webhooks/payment`
- **Description & Business Behavior:** Webhook endpoint from an external payment gateway. Verifies `X-PetCare-Timestamp` header (numeric unix timestamp, ±300 seconds tolerance) and `X-PetCare-Signature` (`hash_hmac('sha256', "$timestamp.$rawBody", getenv('PAYMENT_WEBHOOK_SECRET'))`). Processes idempotently via `payment_events.event_id`.
- **Access:** Public (authenticated via HMAC-SHA256).
- **Request Headers:** `X-PetCare-Timestamp`, `X-PetCare-Signature`.
- **Request Body:** `payment_id` (int, required), `event_id` (string max 150, required), `amount` (int, required, must match `payments.amount`), `status` (`"paid"` | `"pending"` | `"failed"` | `"expired"`, required).
- **Success Response (`200 OK`):** `{ "data": { "status": "paid", "requires_review": false } }` (or `{ "data": { "duplicate": true, "status": "..." } }`).
- **Error Response:** `401` (invalid signature/timestamp), `409` (amount mismatch or `event_id` used by another payment), `422`.

---

### 5.6 Provider, Staff & Dashboard Management (`OperationsService`, `CatalogService`)

#### `GET /api/dashboard`
- **Description & Business Behavior:** Returns a dashboard summary scoped to the user's role: `stats` (`bookings`, `pets`, `revenue`, `refunds`, `booking_value`, `upcoming`, `today`, `active_hotel`, `cancelled`, `no_show`, `pending_payments`, plus `users`, `providers`, `pending_providers` for Admin), `bookings`, `payments`, daily `trend`, `status` counts, `popular` services/kennels, `vaccines` (due `-7` to `+45` days), and `occupancy` (next 7 days for hotel/both providers).
- **Access:** Authenticated.
- **Query Parameters:** Same as `GET /api/bookings` (`kind`, `status`, `provider_id`, `from`, `to`).

#### `GET /api/my-providers`
- **Description & Business Behavior:** Returns the list of providers where the user is registered in `provider_members` (with `member_role`), or all providers if Admin.
- **Access:** Authenticated.

#### `POST /api/providers` & `PATCH /api/providers/{id}`
- **Description & Business Behavior:** Registers a new provider (`POST`, with `'pending'` status, automatically adding the creator as `'manager'` and promoting `'customer'` role to `'provider'`) or updates a provider profile (`PATCH`).
- **Access:** `POST`: `customer`, `provider`, `admin`, `super_admin`; `PATCH`: provider `manager` or Admin.
- **Request Body:** `name` (required, max 150), `type` (`"clinic"` | `"hotel"` | `"both"`, required), `city` (required, max 100), `address` (required), `phone` (required, max 30), plus optional `description`, `image`, `facilities` (array or comma-separated string), `hours` (max 180), `policy`, `auto_confirm` (`0` | `1`), `timezone` (valid `DateTimeZone`).
- **Success Response (`200 OK`):** `{ "data": { ...provider } }`.

#### `POST /api/manage/{providerId}/{resource}` & `PATCH /api/manage/{providerId}/{resource}/{id}`
- **Description & Business Behavior:** Creates (`POST`) or updates (`PATCH`) catalog entities under a specific provider with `providers FOR UPDATE` transaction locking. Valid `:resource` values:
  - `services`: required `name`, `price` (int IDR `0–100000000`), `duration` (`5–480` minutes); optional `description`, `active` (`0|1`), `requirements`.
  - `addons`: required `name`, `price` (int `0–100000000`); optional `description`, `active` (`0|1`).
  - `doctors`: required `name`, `specialization`; optional `bio`, `image`, `active` (`0|1`), `user_id` (must be a provider member with `doctor` role).
  - `schedules`: required `doctor_id`, `weekday` (`0–6`), `start_time`, `end_time` (`HH:MM` / `HH:MM:SS`, `end_time > start_time`), `slot_duration` (`5–480`), `capacity` (`1–1000`); optional `active` (`0|1`). Rejects if overlapping with an active schedule for the same doctor on the same day (`409`).
  - `schedule_exceptions`: required `doctor_id`, `date` (`YYYY-MM-DD`), `reason`.
  - `kennels`: required `name`, `species`, `capacity` (`1–1000`), `price` (int); optional `size`, `blocked_units` (`<= capacity`), `facilities`, `active` (`0|1`), `minimum_age_months`, `requires_vaccine` (`0|1`). On `PATCH`, ensures `capacity - blocked_units` is not less than peak active reservations (`409`).
- **Access:** Provider `manager` or Admin.
- **Success Response (`200 OK`):** `{ "data": { ...resource } }`.

#### `GET /api/manage/{providerId}/staff` & `POST /api/manage/{providerId}/staff`
- **Description & Business Behavior:** `GET` lists provider members (`id`, `name`, `email`, `role`, `status`). `POST` adds staff/doctor (`role`: `"doctor"` | `"staff"`) to `provider_members` (creates a new `users` account with `verified_at` populated if the email does not exist) and sends a password setup link email (`kind=reset`).
- **Access:** Provider `manager` or Admin.
- **Request Body (`POST`):** `name` (required, max 150), `email` (required, valid email), `role` (`"doctor"` | `"staff"`, required).

---

### 5.7 Notifications, Push Devices & Files (`Api.php`, `FileService`)

#### `GET /api/notifications`
- **Description & Business Behavior:** Retrieves up to 100 latest in-app notifications belonging to the user (`ORDER BY id DESC`).
- **Access:** Authenticated.

#### `POST /api/notifications/read`
- **Description & Business Behavior:** Sets `read_at` on a single notification (if `id` is sent) or all notifications belonging to the currently logged-in user.
- **Access:** Authenticated.
- **Request Body:** `{}` or `{ "id": 12 }`.
- **Success Response (`200 OK`):** `{ "data": { "message": "..." } }`.

#### `POST /api/devices`
- **Description & Business Behavior:** Registers the user's device FCM token into `device_tokens` (removing `(user_id, token)` duplicates first).
- **Access:** Authenticated.
- **Request Body:** `{ "token": "<fcm_device_token>" }` (`token` required, max 512 characters).
- **Success Response (`200 OK`):** `{ "data": { "message": "..." } }`.

#### `POST /api/files`, `GET /api/files` & `GET /api/files/{id}`
- **Description & Business Behavior:**
  - `POST /api/files`: Uploads an attachment (`multipart/form-data`, `file` field, max **5 MB**, MIME `image/jpeg`, `image/png`, `application/pdf`). Must include one relation: `booking_id` (only assigned `doctor` on `checked_in`/`in_progress`/`completed` booking), `pet_id` (pet owner), or `provider_id` (provider `manager`/Admin).
  - `GET /api/files?provider_id={id}`: Lists file metadata belonging to a provider (requires `membership($provider_id)` / Admin).
  - `GET /api/files/{id}`: Downloads the raw binary file (access checked via `petAccess` or `membership`, except Admin).
- **Success Response:** `POST` -> `{ "data": { "id": 1, "filename": "hasil-lab.pdf" } }`; `GET /files` -> `{ "data": [...] }`; `GET /files/{id}` -> Binary file download.

---

### 5.8 Platform Administration & Support Tickets (`OperationsService`, `Api.php`)

#### `GET /api/admin/users` & `PATCH /api/admin/users/{id}`
- **Description & Business Behavior:** `GET` lists all users (`id`, `name`, `email`, `phone`, `role`, `status`, `verified_at`, `created_at`). `PATCH` updates `status` (`"active"` | `"inactive"`) with required `reason`, and optional `role` (`"customer"` | `"provider"` | `"doctor"` | `"staff"` | `"admin"`, **`super_admin` only**). Cannot modify self or `super_admin`; only `super_admin` can modify `admin` accounts. When modified, all session tokens for that user in `tokens` are deleted.
- **Access:** `admin`, `super_admin`.

#### `PATCH /api/admin/providers/{id}`
- **Description & Business Behavior:** Verifies or moderates provider status to `"verified"`, `"rejected"`, `"suspended"`, or `"pending"`, with required `reason`, and sends notifications to all `manager` members of that provider.
- **Access:** `admin`, `super_admin`.
- **Request Body:** `status` (`"verified"` | `"rejected"` | `"suspended"` | `"pending"`), `reason` (required).

#### `GET /api/admin/audit`
- **Description & Business Behavior:** Returns all `audit_logs` entries (`ORDER BY created_at DESC, id DESC`) along with `actor` name, with optional `?q=` filter on `action`.
- **Access:** `admin`, `super_admin`.

#### `GET /api/admin/settings` & `PATCH /api/admin/settings`
- **Description & Business Behavior:** Reads (`admin`/`super_admin`) or updates (**`super_admin` only**) global settings in the `settings` table. Keys accepted by `PATCH`: `hold_minutes` (`5–60`), `reminder_days` (`1–30`), `privacy`, `terms`, `help`, `categories`, `banner`.
- **Access:** `GET`: `admin`, `super_admin`; `PATCH`: `super_admin`.

#### `GET /api/tickets`, `POST /api/tickets` & `PATCH /api/tickets/{id}`
- **Description & Business Behavior:** `GET` lists own tickets (or all tickets for `admin`/`super_admin`). `POST` creates a new support ticket (`subject` max 180, `message` required). `PATCH` is used by admins to update `status` (`"open"` | `"in_progress"` | `"resolved"`) and `response`.
- **Access:** `GET`/`POST`: Authenticated; `PATCH`: `admin`, `super_admin`.

---

## 6. Real-Time / WebSocket / SSE / Webhooks

- **WebSocket / SSE:** The PetCare API **does not use** WebSockets or Server-Sent Events (SSE); client-server interaction is entirely **HTTP REST**.
- **Push Notifications (Outbound):** The background worker (`php spark petcare:reminders`) processes the `outbox` queue to send push notifications to Firebase Cloud Messaging HTTP v1 (`https://fcm.googleapis.com/v1/projects/{project}/messages:send`) when `FCM_PROJECT_ID`, `FCM_SERVICE_ACCOUNT`, device tokens (`device_tokens`), and `push: true` preference are met.
- **Inbound Webhook:** 1 HTTP POST webhook endpoint is available:
  - `POST /api/webhooks/payment` — Verifies the `X-PetCare-Timestamp` replay window (max 300-second difference) and `X-PetCare-Signature` (`HMAC-SHA256` over `"$timestamp.$rawBody"` with `PAYMENT_WEBHOOK_SECRET`), and guarantees idempotency via `payment_events.event_id`.

---

## 7. Rate Limiting, Security & Operational Notes

- **Rate Limiting:**
  - Every `POST` request to routes prefixed with `/api/auth/` is subject to `Services::throttler()` at a maximum of **20 requests per 60 seconds** per `SHA256(IP | email)` combination, returning HTTP `429`.
- **CORS:**
  - `Config\Cors` is left empty by default (`allowedOrigins: []`) and the `'cors'` filter is not enabled globally in `Config\Filters`; same-origin browser access is routed through the Nginx proxy (`frontend/nginx.conf`) or Vite dev proxy (`frontend/vite.config.ts`).
- **Security Headers:**
  - Global `after` filter in `Config\Filters` enables CodeIgniter 4 `secureheaders` on every response.
- **File Upload Limits:**
  - `POST /api/files` limits file size to a maximum of **5 MB** (`5 * 1024 * 1024` bytes) and only accepts `image/jpeg`, `image/png`, and `application/pdf` MIME types. In the Docker Nginx proxy, `client_max_body_size` is set to `6m`.
- **Query Limits / Pagination:**
  - Endpoints do not use `page`/`limit` parameters; `GET /api/providers` and `GET /api/notifications` cap results at a maximum of **100 rows** by default in SQL.
- **Background Worker (`worker`):**
  - Runs `php spark petcare:reminders` every 60 seconds to: (1) expire `draft`/`pending_confirmation`/`awaiting_payment` bookings past `hold_until` (max 100 per cycle), (2) send vaccine reminders within `reminder_days` (default 7 days), (3) send reminders 24 hours before `confirmed` service schedules, and (4) send up to 20 `outbox` queue messages to FCM.
