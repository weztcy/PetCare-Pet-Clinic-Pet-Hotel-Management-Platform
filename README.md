# PetCare - Pet Clinic & Pet Hotel Management Platform

![Project Banner](screenshots/banner.webp)

![Project Type](https://img.shields.io/badge/Project_Type-Full--Stack-blue)
![Primary Language](https://img.shields.io/badge/Primary_Language-TypeScript_%2F_PHP-blue)
![Framework](https://img.shields.io/badge/Framework-React_%2F_CodeIgniter_4-orange)
![Runtime / Platform](https://img.shields.io/badge/Runtime_%2F_Platform-Node.js_%2F_PHP_8.4-green)
![Package Manager](https://img.shields.io/badge/Package_Manager-npm_%2F_Composer-red)
![Build Tool](https://img.shields.io/badge/Build_Tool-Vite-purple)
![Database](https://img.shields.io/badge/Database-MySQL-informational)
![Project Status](https://img.shields.io/badge/Project_Status-Production--Ready-success)
![Project Year](https://img.shields.io/badge/Project_Year-2026-blue)
![License](https://img.shields.io/badge/License-MIT-yellow)

## Project Overview

PetCare is a full-stack web platform designed to unify veterinary clinic appointment scheduling, pet hotel boarding reservations, longitudinal animal health records, and multi-role operational management within a single transactional system. It addresses the fragmentation pet owners face when coordinating clinic visits, vaccination schedules, and overnight boarding across disconnected providers, while solving critical concurrency, double-booking, and clinical record integrity challenges for veterinary clinics and pet hotels. By combining a React and TypeScript single-page application with a CodeIgniter 4 REST API backed by MySQL 8.4 InnoDB row-level locking, PetCare enforces atomic slot holds, idempotent payment settlement, immutable medical record addendums, and role-scoped operational analytics across six distinct user roles.

## Key Features

- **Verified Provider Discovery & Filtering**: Public and authenticated directory displaying only admin-verified clinics, pet hotels, and hybrid providers with search by name, service, city, price range, facilities, species, kennel type, and nightly check-in/check-out availability.
- **Atomic Clinic Slot & Pet Hotel Reservation Engine**: Server-side availability calculation across doctor schedules, date exceptions, service durations, and nightly kennel inventories with InnoDB `SELECT ... FOR UPDATE` provider serialization, configurable checkout holds (default 15 minutes), and idempotency keys to prevent double bookings.
- **Pet Profiles & Private Health Document Vault**: Multi-pet management tracking species, breed, birth date, weight, allergies, medical conditions, medications, and private MIME-validated JPG/PNG/PDF file uploads (up to 5 MB) stored outside the public web root.
- **Immutable Clinical Records & Vaccination Reminders**: Veterinarian-authored examination notes supporting internal vs. published visibility, immutable revision addendums, vaccine batch/next-due tracking, and automated background reminders.
- **Pet Hotel Daily Updates & Consensual Extra Charges**: Operational check-in/check-out lifecycle, daily boarding care logs, optional reservation add-ons snapshotted at checkout, and provider-proposed extra charges (such as overstay fees) requiring explicit pet owner approval before payment.
- **Multi-Mode Payments, Webhooks & Refund Ledger**: Immutable booking price snapshots in IDR, simulated local checkout, staff-recorded manual receipts, HMAC-SHA256 signed payment webhook ingestion with duplicate event deduplication, late-payment audit flagging, and serialized manual/simulated refunds.
- **Role-Based Dashboards, Analytics & Audit Trail**: Dedicated portals for `customer`, `provider` (manager), `doctor`, `staff`, `admin`, and `super_admin`, featuring Recharts revenue/booking trend charts, CSV report exports, provider verification workflows, support ticketing, and an immutable platform audit log.
- **Background Worker & Automated Database Backups**: CLI worker (`php spark petcare:reminders`) expiring overdue holds, queuing 24-hour booking and vaccine reminders, and dispatching Firebase Cloud Messaging (FCM) HTTP v1 push notifications alongside daily `mysqldump` backups with 7-day retention.

## Tech Stack

| Category | Technology | Purpose |
|---|---|---|
| Frontend Framework | React 19 & TypeScript | Strongly typed single-page interface for customer, provider, and admin portals |
| Build Tool & Styling | Vite & Tailwind CSS v4 | Fast development bundling, chunk splitting, and responsive utility-first styling |
| Routing & Visualization | React Router & Recharts | Client-side protected role routing and interactive operational trend charts |
| Icons | Lucide React | Consistent vector iconography across navigation, cards, and operational controls |
| Backend Framework | CodeIgniter 4 (PHP 8.4) | Modular REST API controller, domain services, CLI commands, and database migrations |
| Relational Database | MySQL 8.4 (InnoDB) | ACID-compliant storage across 28 tables with row-level locking and foreign keys |
| Web Server & Proxy | Nginx & Apache | Static SPA hosting and `/api/*` reverse proxy routing to the PHP backend |
| Background Processing | CodeIgniter Spark CLI Worker | Periodic hold expiration, vaccination/booking reminder generation, and push delivery |
| Notifications & Email | Firebase HTTP v1 & Mailpit | Optional FCM OAuth JWT push delivery and local SMTP verification/reset email capture |
| Containerization & Testing | Docker Compose, PHPUnit & Python | Multi-service orchestration, healthchecks, automated backups, and 54-case API integration suite |

## Application Architecture

PetCare follows a containerized multi-tier architecture where Nginx serves the compiled React SPA and proxies all `/api/*` requests over the same origin to the Apache-hosted CodeIgniter 4 backend. The `Api` controller handles request parsing, SHA-256 bearer token authentication, auth rate throttling, and HMAC webhook signature verification before delegating business rules to specialized domain services (`AuthService`, `CatalogService`, `BookingService`, `ClinicalService`, `OperationsService`, `ExtrasService`, `FileService`, and `PushService`) backed by a shared `Store` transaction layer. MySQL 8.4 persists all transactional, clinical, and audit entities, while a dedicated CLI worker container polls for expired holds, upcoming reminders, and outbox push notifications, and a backup container runs scheduled `mysqldump` snapshots.

```mermaid
flowchart LR
    Browser["Browser SPA (React 19 + Vite)"] -->|"HTTPS / HTTP :5180"| Nginx["Nginx Frontend & Reverse Proxy"]
    Nginx -->|"Static Assets"| SPA["Compiled React Bundle"]
    Nginx -->|"/api/*"| API["CodeIgniter 4 API (PHP 8.4 / Apache)"]
    API --> Services["Domain Services (Auth, Catalog, Booking, Clinical, Operations, Extras, File)"]
    Services -->|"InnoDB Transactions & Row Locks"| MySQL[("MySQL 8.4 Database")]
    Services -->|"Private Documents"| Uploads[("Uploads Volume")]
    Services -->|"Verify & Reset Emails"| Mailpit["Mailpit SMTP (:8125)"]
    Worker["Spark CLI Worker (petcare:reminders)"] -->|"Expire Holds & Enqueue Outbox"| MySQL
    Worker -->|"OAuth2 JWT HTTP v1"| FCM["Firebase Cloud Messaging"]
    Backup["MySQL Backup Container"] -->|"Daily mysqldump (7d retention)"| Backups[("Backup Volume")]
    Backup --> MySQL
```

## Screenshots / Preview

### 1. User Login & Demo Role Switcher
![User Login & Demo Role Switcher](screenshots/image1.webp)
Split-screen authentication view presenting PetCare's editorial branding alongside email and password sign-in fields, registration navigation, password reset trigger, and a one-click demo credential selector covering Owner, Provider, Doctor, Staff, Admin, and Super Admin roles.

### 2. Customer Portal Dashboard
![Customer Portal Dashboard](screenshots/image2.webp)
Authenticated pet owner overview displaying a hero call-to-action for clinic or pet hotel discovery, four live KPI summary cards (Registered Pets, Upcoming Schedules, Vaccine Reminders, and Total Care), quick-access pet cards, and an upcoming vaccination alert sidebar.

### 3. Verified Veterinary Clinic Directory
![Verified Veterinary Clinic Directory](screenshots/image3.webp)
Searchable clinic directory filtered to verified veterinary providers, featuring keyword search, city/location filtering, price and facility dropdowns, and provider cards displaying starting service rates and verified status badges.

### 4. Veterinary Clinic Profile & Services
![Veterinary Clinic Profile & Services](screenshots/image4.webp)
Detailed clinic profile for Pawfect Veterinary Clinic showcasing verified metadata, operating hours, tabbed navigation across services/facilities, medical team, and reviews, plus a sticky appointment booking panel with cancellation policies.

### 5. Pet Hotel Directory & Nightly Availability Search
![Pet Hotel Directory & Nightly Availability Search](screenshots/image5.webp)
Pet hotel catalog view extending the directory toolbar with check-in/check-out date pickers, species filtering, and kennel type search to check nightly room availability across verified boarding facilities.

### 6. Hybrid Clinic & Pet Hotel Provider Profile
![Hybrid Clinic & Pet Hotel Provider Profile](screenshots/image6.webp)
Unified provider detail page for Griya Satwa Pajajaran illustrating support for hybrid providers that offer both veterinary consultations and overnight pet hotel reservations from a single facility profile.

### 7. Customer Pets Management Grid
![Customer Pets Management Grid](screenshots/image7.webp)
Pet roster management page displaying registered animal cards (Momo, Milo, Luna) with species, breed, sex indicator, weight, birth date, search and archive filters, and a primary action button to register a new pet.

### 8. Pet Detail — Medical Examination History
![Pet Detail — Medical Examination History](screenshots/image8.webp)
Pet profile examination tab displaying veterinarian-authored clinical findings, complaints, treatments, and care instructions in a read-only professional card alongside owner-managed allergies, conditions, and medications.

### 9. Pet Detail — Vaccination & Reminder Schedule
![Pet Detail — Vaccination & Reminder Schedule](screenshots/image9.webp)
Vaccination log tab recording administered vaccines (such as Feline Tricat), administering veterinarian, clinic name, batch identifier, and the scheduled next due date monitored by the reminder worker.

### 10. Pet Detail — Health Documents & Private Uploads
![Pet Detail — Health Documents & Private Uploads](screenshots/image10.webp)
Private pet document vault featuring a drag-and-drop upload interface supporting JPG, PNG, and PDF files up to 5 MB alongside authorized download links for stored vaccination books and lab results.

### 11. Customer Bookings List
![Customer Bookings List](screenshots/image11.webp)
Chronological list of clinic appointments and pet hotel stays with unique booking codes, provider names, scheduled dates/times, IDR totals, payment status pills, and search/status filtering controls.

### 12. Customer Booking Detail & Payment Summary
![Customer Booking Detail & Payment Summary](screenshots/image12.webp)
Detailed reservation view (`PC-261122-D4AB89DFA1`) displaying assigned veterinarian, immutable price snapshot breakdown, downloadable transaction receipt, chronological status timeline (`Held`, `Awaiting Payment`, `Confirmed`), and self-service reschedule/cancel actions.

### 13. Health History Hub
![Health History Hub](screenshots/image13.webp)
Centralized pet health index listing all registered pets with direct links to each animal's clinical records and vaccinations, highlighting the strict separation between owner notes and immutable veterinary records.

### 14. Customer Notifications Center
![Customer Notifications Center](screenshots/image14.webp)
In-app notification inbox with `All` and `Unread` filter tabs, bulk mark-as-read action, and real-time updates for expired booking holds, clinical summaries, and confirmed payments.

### 15. Customer Account Settings & Data Privacy
![Customer Account Settings & Data Privacy](screenshots/image15.webp)
Three-tab account preferences screen (`Profile`, `Notifications`, `Become a Provider`) allowing users to update contact details, verify email security, trigger password reset links, and export personal account and pet data in JSON format.

### 16. Customer Help Center & Support Tickets
![Customer Help Center & Support Tickets](screenshots/image16.webp)
Self-service help portal presenting booking, payment, terms of service, and privacy policy guides alongside the customer's support ticket history with admin responses and a ticket creation modal trigger.

### 17. Provider Operational Dashboard
![Provider Operational Dashboard](screenshots/image17.webp)
Provider manager workspace displaying real-time operational KPIs (59 bookings, Rp 12,550,000 net payments, active stays, 41 served pets), a Recharts booking activity trend curve, actionable attention items, and recent bookings.

### 18. Provider Bookings Management Queue
![Provider Bookings Management Queue](screenshots/image18.webp)
Provider-scoped reservation list enabling managers and staff to search by booking code, pet, or service and filter incoming consultations and boarding stays by service type and status.

### 19. Provider Booking Operational Detail
![Provider Booking Operational Detail](screenshots/image19.webp)
Operational booking console (`PC-261121-E83FE721FA`) providing server-validated state transition controls (`Process Check-In`, `Mark No-Show`, `Cancel Booking`), direct health record navigation, receipt download, and refund processing.

### 20. Operational Booking Calendar
![Operational Booking Calendar](screenshots/image20.webp)
Interactive monthly calendar view mapping daily clinic visits and hotel stays across the provider's schedule, paired with a day-level agenda inspector on the right panel.

### 21. Provider Served Pets Directory
![Provider Served Pets Directory](screenshots/image21.webp)
Provider-authorized roster of 41 pets connected via service bookings, allowing clinicians and staff to search animals by name, breed, or species and jump directly into their clinical histories.

### 22. Provider View — Pet Clinical Examination Record
![Provider View — Pet Clinical Examination Record](screenshots/image22.webp)
Authorized provider perspective of Momo's medical examination history showing verified veterinary entries and owner-supplied care notes without exposing unauthorized cross-provider records.

### 23. Provider View — Pet Vaccination History
![Provider View — Pet Vaccination History](screenshots/image23.webp)
Provider view of pet immunization records showing vaccine batch numbers, administering clinicians, and upcoming booster reminders for scheduled care continuity.

### 24. Provider View — Pet Health Documents
![Provider View — Pet Health Documents](screenshots/image24.webp)
Provider-accessible view of private pet health documents uploaded by the owner or assigned veterinarian, enforcing server-side membership and booking relationship checks on download.

### 25. Provider Health Records Index
![Provider Health Records Index](screenshots/image25.webp)
Two-column clinical index listing all pets served by the provider for rapid navigation to examination addendums and vaccination logging during clinic hours.

### 26. Provider Profile & Legal Verification Documents
![Provider Profile & Legal Verification Documents](screenshots/image26.webp)
Provider management view for editing facility profile details, operating hours, facilities, and cancellation policies while uploading legal verification PDFs and monitoring admin approval status.

### 27. Services & Veterinarian Team Management
![Services & Veterinarian Team Management](screenshots/image27.webp)
Catalog administration screen where clinic managers add, edit, or deactivate consultation services with custom durations and IDR pricing alongside the clinic's registered veterinarian roster.

### 28. Doctor Weekly Practice Schedules
![Doctor Weekly Practice Schedules](screenshots/image28.webp)
Structured schedule table defining per-doctor weekly practice hours, slot intervals (30 minutes), concurrent slot capacities, and active toggles for automated clinic slot generation.

### 29. Kennels & Pet Hotel Capacity Management
![Kennels & Pet Hotel Capacity Management](screenshots/image29.webp)
Pet hotel inventory workspace for configuring kennel types, capacities, blocked maintenance units, nightly rates, optional boarding add-ons, and availability calendars.

### 30. Doctors & Staff Membership Directory
![Doctors & Staff Membership Directory](screenshots/image30.webp)
Team membership management view displaying provider managers, clinic/hotel staff, and veterinarians with account IDs, role assignments, active status, and an email-based member invitation workflow.

### 31. Provider Transactions & Settlement Ledger
![Provider Transactions & Settlement Ledger](screenshots/image31.webp)
Financial ledger summarizing net payments, recorded refunds, and pending settlements with search, status filtering, CSV export, and detailed transaction rows linked to booking references.

### 32. Provider Operational & Occupancy Reports
![Provider Operational & Occupancy Reports](screenshots/image32.webp)
Analytics dashboard featuring date-range, provider, service, and status filters, net payment trend visualization, top-booked services horizontal bar chart, cancellation ratio metrics, and full booking status distribution.

### 33. Provider Notifications Feed
![Provider Notifications Feed](screenshots/image33.webp)
Provider-specific notification stream alerting managers and staff to newly confirmed bookings, schedule updates, and operational events with unread badge counts.

### 34. Provider Account Settings
![Provider Account Settings](screenshots/image34.webp)
Provider manager profile and notification preference settings screen including account verification status and one-time password reset token dispatch.

### 35. Pet Hotel Manager Operational Dashboard
![Pet Hotel Manager Operational Dashboard](screenshots/image35.webp)
Manager dashboard scoped to The Cat House Hotel highlighting boarding-specific metrics such as active check-ins (`Menginap sekarang`), Rp 16,021,000 net payments, and pending hotel payments.

### 36. Veterinarian Operational Dashboard
![Veterinarian Operational Dashboard](screenshots/image36.webp)
Role-scoped clinical dashboard for `drh. Amelia Putri` summarizing 63 assigned consultations, net revenue, served patients, and upcoming or completed appointments.

### 37. Clinic Staff Operational Dashboard
![Clinic Staff Operational Dashboard](screenshots/image37.webp)
Front-desk clinic staff workspace for Pawfect Veterinary Clinic displaying active bookings, unpaid appointment alerts, and daily scheduling summaries.

### 38. Pet Hotel Staff Operational Dashboard
![Pet Hotel Staff Operational Dashboard](screenshots/image38.webp)
Pet hotel staff view for The Cat House Hotel tracking current overnight guests, recent kennel reservations, and pending payment follow-ups.

### 39. Platform Admin Dashboard
![Platform Admin Dashboard](screenshots/image39.webp)
Platform-wide administrative overview aggregating 1,610 total bookings, Rp 546,619,000 net payments, 14 active stays, 22 active providers, and 3 pending provider verifications with a multi-month activity chart.

### 40. Super Admin Platform Dashboard
![Super Admin Platform Dashboard](screenshots/image40.webp)
Super administrator workspace mirroring global platform telemetry while unlocking privileged configuration controls and cross-admin governance capabilities.

### 41. Platform User & Access Management
![Platform User & Access Management](screenshots/image41.webp)
Searchable directory of 388 platform accounts displaying user IDs, contact details, assigned roles, active/suspended status, email verification badges, and account management modal triggers.

### 42. Provider Verification Queue
![Provider Verification Queue](screenshots/image42.webp)
Administrative review grid of 34 clinic and hotel providers allowing admins to inspect uploaded legal documents and approve or suspend provider listings before public visibility.

### 43. Platform-Wide Bookings Explorer
![Platform-Wide Bookings Explorer](screenshots/image43.webp)
Global reservation monitor listing clinic and pet hotel bookings across all providers with unified filtering by service category, status, and booking code.

### 44. Pet Hotel Booking Operational Detail
![Pet Hotel Booking Operational Detail](screenshots/image44.webp)
Detailed hotel stay record (`PC-261116-FDB07B`) displaying check-in/check-out dates, 2-night duration, snapshotted add-on pricing, emergency contact info, and chronological boarding care updates (`Checked_in`, `Daily`, `Checked_out`).

### 45. Platform Transactions & Refund Ledger
![Platform Transactions & Refund Ledger](screenshots/image45.webp)
Global financial audit table displaying simulation and gateway payment transactions, net settled revenue (Rp 546,619,000), recorded refunds (Rp 21,672,000), and one-click CSV export.

### 46. Platform Analytics & Operational Reports
![Platform Analytics & Operational Reports](screenshots/image46.webp)
Platform-wide reporting console rendering gross booking value (Rp 609,575,000), 6% cancellation ratio, daily net payment trends, most-booked services/rooms bar chart, and cross-status volume cards.

### 47. Platform Audit Log
![Platform Audit Log](screenshots/image47.webp)
Immutable administrative audit trail recording 10,051 system events with timestamps, actor names, action keys (`auth.login`, `medical.viewed`, etc.), target entity IDs, and change payload inspection.

### 48. Super Admin Platform Configuration
![Super Admin Platform Configuration](screenshots/image48.webp)
Privileged super-admin settings panel controlling global checkout hold duration (`15` minutes), vaccine reminder lead time (`7` days), platform banner copy, master species list, privacy policy, terms of service, and help center text.

### 49. Admin Notifications Inbox
![Admin Notifications Inbox](screenshots/image49.webp)
Administrative notification center highlighting support tickets requiring staff response and newly submitted provider verification documents awaiting review.

### 50. Admin Account Settings
![Admin Account Settings](screenshots/image50.webp)
Account profile editor and verification security panel for the platform super administrator.

### 51. Admin Help Center & Platform Support Tickets
![Admin Help Center & Platform Support Tickets](screenshots/image51.webp)
Administrative view of the help center featuring platform policy cards and the `Keluhan & tiket platform` queue with ticket follow-up actions (`Tindak lanjuti tiket`).

## Prerequisites

- **Docker & Docker Compose** (recommended for full-stack execution with MySQL 8.4, PHP 8.4, Nginx, Spark worker, Mailpit, and automated backups)
- **Node.js 22+** and **npm** (required only for standalone frontend development or local `vite build`)
- **PHP 8.2+**, **Composer 2**, and **Python 3.10+** (required only if running backend tools or `backend/tests/integration.py` directly on the host)

## Installation & Setup

1. **Clone the repository** and navigate to the project root:
   ```bash
   git clone https://github.com/weztcy/PetCare-Pet-Clinic-Pet-Hotel-Management-Platform.git
   cd "PetCare - Pet Clinic & Pet Hotel Management Platform"
   ```

2. **Prepare environment configuration** (optional if using the default local Compose values):
   ```bash
   cp .env.example .env
   ```
   Update `DB_PASSWORD`, `DB_ROOT_PASSWORD`, and `PAYMENT_WEBHOOK_SECRET` in `.env` if needed before starting the containers.

3. **Build and launch the full containerized stack**:
   ```bash
   docker compose up -d --build
   ```
   On Windows PowerShell, you can also run the provided launcher script:
   ```powershell
   .\Start-PetCare.ps1
   ```
   The backend entrypoint automatically waits for MySQL health, runs all three database migrations (`php spark migrate --all`), and seeds the demo dataset (`DemoSeeder` and `DemoExtrasSeeder`) when `SEED_DEMO=true`.

4. **(Optional) Local frontend hot-reload setup**:
   ```bash
   cd frontend
   npm ci
   npm run dev
   ```
   Vite serves on `http://localhost:5173` and proxies `/api` requests to the Docker backend at `http://127.0.0.1:8180`.

## Usage

Once `docker compose up -d --build` reports all containers healthy, access the platform services on loopback ports:

1. **Web Application UI**: Open `http://localhost:5180` in your browser.
2. **Sign In with Demo Accounts**: Use the quick-select buttons on `/login` or sign in with password `PetCare2026!` using any seeded role account:
   - Customer: `customer@petcare.test`
   - Provider Manager: `provider@petcare.test`
   - Veterinarian: `doctor@petcare.test`
   - Provider Staff: `staff@petcare.test`
   - Platform Admin: `admin@petcare.test`
   - Super Admin: `superadmin@petcare.test`
3. **Inspect Verification & Reset Emails**: Open Mailpit at `http://localhost:8125` to view local verification links, password reset tokens, and staff invitation emails.
4. **Verify Health & Run Worker Manually**:
   ```bash
   docker compose ps
   docker compose exec backend php spark migrate:status
   docker compose exec backend php spark petcare:reminders
   ```

## Environment Variables

Containerized backend and database services are configured via `.env` and `compose.yaml`. Underscore-delimited CodeIgniter variables (such as `database_default_hostname`) are mapped in `compose.yaml` for container entrypoint compatibility.

| Variable | Description | Example |
|---|---|---|
| `DB_PASSWORD` | MySQL application user password for the `petcare` database | `petcare_local_2026` |
| `DB_ROOT_PASSWORD` | MySQL root user password | `petcare_root_local_2026` |
| `SEED_DEMO` | Automatically runs `DemoSeeder` and `DemoExtrasSeeder` on container startup | `true` |
| `PAYMENT_MODE` | Controls customer checkout payment mode (`simulation` or `manual`) | `simulation` |
| `PAYMENT_WEBHOOK_SECRET` | HMAC-SHA256 shared secret for verifying `POST /api/webhooks/payment` signatures | `replace-with-random-secret` |
| `MAIL_HOST` | SMTP hostname used by `AuthService` for verification, reset, and invite emails | `mailpit` |
| `MAIL_PORT` | SMTP port for outgoing transactional email | `1025` |
| `APP_ORIGIN` | Allowed base origin used when generating verification and reset links | `http://localhost:5180` |
| `FCM_PROJECT_ID` | Optional Firebase project ID for FCM HTTP v1 push notifications | `my-petcare-firebase-id` |
| `FCM_SERVICE_ACCOUNT` | Container path to mounted Firebase service-account JSON credentials | `/run/secrets/firebase.json` |

```env
DB_PASSWORD=petcare_local_2026
DB_ROOT_PASSWORD=petcare_root_local_2026
SEED_DEMO=true
PAYMENT_MODE=simulation
PAYMENT_WEBHOOK_SECRET=replace-with-random-secret-for-real-environment
FCM_PROJECT_ID=
```

## API Documentation

All backend endpoints are routed through `backend/app/Controllers/Api.php` under the `/api` prefix and return standardized JSON payloads (`{"data": ...}` or `{"error": {"message": ...}}`) with `Cache-Control: no-store`. Full endpoint contracts are documented in [API.md](API.md) and [backend/docs/API.md](backend/docs/API.md).

| Method | Endpoint | Description | Authentication |
|---|---|---|---|
| `GET` | `/api/health` | Verifies API and MySQL database connectivity | Public |
| `POST` | `/api/auth/login` | Authenticates user credentials and issues a 24-hour bearer token | Public (Throttled) |
| `POST` | `/api/auth/register` | Registers a customer account and dispatches an email verification token | Public (Throttled) |
| `POST` | `/api/auth/forgot` | Sends a 30-minute single-use password reset token via SMTP | Public (Throttled) |
| `POST` | `/api/auth/consume` | Consumes a verification or password reset token | Public (Throttled) |
| `GET` | `/api/providers` | Lists verified providers with clinic/hotel, city, price, and date filters | Public |
| `GET` | `/api/providers/{id}/slots` | Computes real-time clinic time slots by doctor, service, and date | Public |
| `GET` | `/api/providers/{id}/availability` | Computes nightly pet hotel kennel availability and price totals | Public |
| `GET` / `POST` | `/api/pets` | Lists accessible pets or creates a new pet profile | Bearer Token |
| `GET` / `POST` | `/api/bookings` | Lists role-scoped bookings or creates an atomic clinic/hotel hold | Bearer Token |
| `POST` | `/api/bookings/{id}/status` | Executes validated booking state transitions (`confirm`, `check_in`, `complete`, `cancel`, `no_show`) | Bearer Token |
| `POST` | `/api/bookings/{id}/charges` | Proposes an extra hotel charge (e.g., overstay) for customer approval | Bearer Token (Provider) |
| `PATCH` | `/api/charges/{id}` | Approves, rejects, or marks a proposed extra charge as paid | Bearer Token |
| `POST` | `/api/payments/{id}/simulate` | Simulates full booking payment and confirms the reservation | Bearer Token (Customer) |
| `POST` | `/api/payments/{id}/refund` | Records a serialized manual or simulated refund up to remaining balance | Bearer Token (Manager/Admin) |
| `POST` | `/api/webhooks/payment` | Processes HMAC-SHA256 signed payment gateway events idempotently | HMAC Signature |
| `POST` | `/api/medical-records` | Creates an immutable clinical examination record or revision addendum | Bearer Token (Doctor) |
| `POST` | `/api/vaccinations` | Logs an immunization record with batch number and next due date | Bearer Token (Doctor/Staff) |
| `POST` / `GET` | `/api/files` | Uploads or lists private MIME-validated JPG/PNG/PDF health/legal files | Bearer Token |
| `GET` | `/api/dashboard` | Returns role-scoped operational KPIs, trend series, and recent bookings | Bearer Token |
| `GET` | `/api/admin/audit` | Queries the immutable platform audit log with action filters | Bearer Token (Admin/Super Admin) |

Example atomic clinic booking request:

```http
POST /api/bookings HTTP/1.1
Host: localhost:8180
Authorization: Bearer <token>
Content-Type: application/json

{
  "kind": "clinic",
  "provider_id": 1,
  "pet_id": 1,
  "service_id": 1,
  "doctor_id": 1,
  "date": "2026-12-15",
  "start_at": "2026-12-15 02:00:00",
  "idempotency_key": "checkout-clinic-001",
  "notes": "Please handle gently in the waiting area."
}
```

## API Integration

PetCare's backend integrates with internal and external messaging/payment protocols through dedicated adapters while keeping core transactional state independent of external downtime.

| API / Service | Purpose | Usage |
|---|---|---|
| Firebase Cloud Messaging (FCM) HTTP v1 | Optional browser/mobile push delivery | `PushService` signs RS256 OAuth2 JWT assertions against Google OAuth2 using `/run/secrets/firebase.json` and dispatches pending `outbox` rows with up to 3 retries |
| SMTP Mailer (Mailpit / Production SMTP) | Transactional verification, password reset, and staff invite emails | `AuthService::sendAction()` sends single-use 30-minute action URLs via configured `MAIL_HOST` and `MAIL_PORT` |
| Payment Gateway Webhook Contract | Asynchronous payment settlement synchronization | `POST /api/webhooks/payment` validates `X-PetCare-Timestamp` (300s window) and `X-PetCare-Signature` (`HMAC-SHA256`) with `payment_events.event_id` deduplication |

## Database Configuration

PetCare uses **MySQL 8.4 (InnoDB)** with UTF8MB4 encoding across 28 tables defined in three CodeIgniter migrations (`2026-11-17-000001_CreatePetCare.php`, `2026-11-17-000002_AddHotelExtras.php`, and `2026-11-17-000003_AddAccountPhoto.php`). A unified `bookings` table handles both clinic consultations and hotel stays using nullable foreign keys (`service_id`, `doctor_id`, `kennel_id`), immutable JSON price/policy snapshots, and composite availability indexes.

1. **Apply all database migrations**:
   ```bash
   docker compose exec backend php spark migrate --all
   ```

2. **Seed the demo dataset (idempotent; skips if users already exist)**:
   ```bash
   docker compose exec backend php spark db:seed DemoSeeder
   docker compose exec backend php spark db:seed DemoExtrasSeeder
   ```

3. **Verify automated daily backups and run the non-destructive restore smoke test**:
   ```bash
   docker compose exec backup ls -lh /backups
   docker cp backend/scripts/restore-smoke.sh petcare-mysql-1:/tmp/restore-smoke.sh
   docker compose exec mysql bash /tmp/restore-smoke.sh
   ```

## Authentication & Authorization

Security controls are enforced server-side across every API route without relying on client-side state or cookie-based sessions.

- **Credential & Token Security**: Passwords are hashed using `password_hash(..., PASSWORD_DEFAULT)`. Login issues 256-bit random bearer tokens stored as SHA-256 hashes in `tokens` with a 24-hour TTL; logout, password reset, and account suspension immediately revoke active tokens.
- **Single-Use Action Tokens & Throttling**: Email verification, password reset, and staff invitation links use SHA-256 hashed `action_tokens` expiring in 30 minutes (`FOR UPDATE` locked on consumption). All `/api/auth/*` endpoints enforce IP + email throttling (20 requests per 60 seconds).
- **Six-Role RBAC & Resource Ownership**: Every service validates both global role (`customer`, `provider`, `doctor`, `staff`, `admin`, `super_admin`) and relational ownership (`pets.owner_id`, `provider_members`, or assigned `bookings.doctor_id`), preventing IDOR across bookings, private documents, clinical notes, and reports.
- **Private File Storage & Security Headers**: Uploaded JPG/PNG/PDF documents (max 5 MB) are validated by real MIME type, renamed to random 48-char hex keys outside `public/`, and served via authorized download endpoints. Nginx enforces `X-Content-Type-Options: nosniff` and `Referrer-Policy: strict-origin-when-cross-origin`.

## Testing

PetCare includes a live HTTP integration suite (`backend/tests/integration.py`) verified against the containerized Nginx + CodeIgniter + MySQL stack (`backend/tests/results/integration.json`), alongside PHPUnit configuration (`backend/phpunit.dist.xml`) and strict TypeScript compilation checks.

- **API HTTP Integration Suite (`backend/tests/integration.py`)**: 54/54 tests recorded passing in `backend/tests/results/integration.json`, covering Mailpit email verification, cross-customer IDOR prevention, concurrent final clinic slot and hotel kennel race conditions, HMAC webhook validation/deduplication/late settlement, double-refund rejection, immutable medical addendums, internal clinical note hiding, extra-charge approval gating, and RBAC boundaries.
- **PHPUnit Unit & Support Tests (`backend/tests/unit/HealthTest.php`)**: Basic framework and environment health tests.
- **Frontend Type Check & Production Bundle**: `tsc -b` and `vite build` validation in `frontend/`.

```bash
# Run the full 54-case live HTTP integration suite against the running stack
python backend/tests/integration.py

# Run PHPUnit unit tests inside the backend container
docker compose exec backend vendor/bin/phpunit

# Run frontend TypeScript check and Vite production build
cd frontend && npm run build
```

## Build & Deployment

The repository ships with production-oriented multi-stage Dockerfiles (`frontend/Dockerfile` building Node 22 Vite assets into `nginx:alpine`, and `backend/Dockerfile` running `php:8.4-apache` with `intl`, `mysqli`, `pdo_mysql`, and `zip` extensions) orchestrated by `compose.yaml`.

1. **Build immutable production images and start all six services** (`mysql`, `backend`, `worker`, `frontend`, `mailpit`, `backup`):
   ```bash
   docker compose up -d --build
   ```

2. **Development live-reload override** (mounts `./backend/app` into `backend` and `worker` containers):
   ```bash
   docker compose -f compose.yaml -f compose.dev.yaml up -d --build
   ```

3. **Production hardening checklist** (per [backend/docs/OPERATIONS.md](backend/docs/OPERATIONS.md)):
   - Set `CI_ENVIRONMENT=production`, `SEED_DEMO=false`, strong random database credentials, and a unique `PAYMENT_WEBHOOK_SECRET`.
   - Place the application behind an HTTPS/TLS reverse proxy, configure production SMTP credentials instead of Mailpit, mount Firebase credentials if enabling FCM push, and remove the demo credential selector from the login screen.

## Contributing

Contributions are welcome to extend provider capabilities, gateway adapters, or test coverage. Please follow this standard workflow:

1. Fork the repository.
2. Create a feature or fix branch (`git checkout -b feat/your-feature`).
3. Implement and test your changes against the local Compose stack and integration suite.
4. Commit and push your branch with clear, descriptive commit messages.
5. Open a pull request explaining the motivation, changes, and verification steps.

## License

This project is licensed under the MIT License.
See the [LICENSE](LICENSE) file for details.

## Author & Contact

**Yohanes Dimas Pratama**

- GitHub: [github.com/weztcy](https://github.com/weztcy)
- Portfolio: [yohanesdimas.com](https://yohanesdimas.com)
- LinkedIn: [linkedin.com/in/yohanes-dimas](https://www.linkedin.com/in/yohanes-dimas)
