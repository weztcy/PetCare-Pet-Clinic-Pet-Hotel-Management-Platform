# Portfolio Project Data — PetCare - Pet Clinic & Pet Hotel Management Platform

- **Category:** `web-development` (`Web Development`)
- **Accent Color:** `cyan`
- **Target Assets Folder:** `public/images/projects/petcare_pet_clinic_pet/`
- **Required Local Images:** `banner.webp`, `image01.webp` .. `image51.webp`

## TypeScript Data (`ProjectCaseStudy`)

```typescript
{
  "id": "petcare-pet-clinic-pet-hotel-management-platform",
  "code": "PRO-110 // WEB-31",
  "title": "PetCare - Pet Clinic & Pet Hotel Management Platform",
  "category": "web-development",
  "categoryLabel": "Website",
  "year": "2026",
  "status": "Completed",
  "accentColor": "cyan",
  "repoUrl": "https://github.com/weztcy/PetCare-Pet-Clinic-Pet-Hotel-Management-Platform",
  "license": "MIT License",
  "banner": "/images/projects/petcare_pet_clinic_pet/banner.webp",
  "summary": "Full-stack pet clinic & hotel platform unifying atomic bookings, clinical records, and multi-role operations with React, CodeIgniter & MySQL.",
  "projectDescription": "PetCare is a full-stack web platform unifying veterinary clinic appointments, pet hotel stays, and longitudinal health records. Built with React, TypeScript, CodeIgniter, and MySQL, it enforces InnoDB row locking, idempotent webhooks, immutable clinical addendums, and six-role RBAC.",
  "architectureSummary": "Same-origin Nginx reverse proxy routing a React SPA to a CodeIgniter REST API, MySQL InnoDB transactional core, Spark reminder worker, and automated mysqldump backup pipeline.",
  "techStack": [
    "React",
    "TypeScript",
    "Vite",
    "Tailwind CSS",
    "React Router",
    "Recharts",
    "Lucide React",
    "PHP",
    "CodeIgniter",
    "MySQL",
    "Nginx",
    "Apache",
    "Docker",
    "Docker Compose",
    "Firebase Cloud Messaging",
    "Mailpit",
    "PHPUnit",
    "Python"
  ],
  "telemetryMatrix": {
    "projectType": "Full-Stack Web Platform",
    "targetPlatform": "Web (Docker / Nginx / Linux)",
    "primaryDomain": "Veterinary Clinic & Pet Hotel SaaS",
    "architecturePipeline": "React SPA -> Nginx -> CodeIgniter -> MySQL",
    "testingAndAudit": "Passed (54/54 HTTP Integration)",
    "projectStatus": "Completed",
    "projectYear": "2026"
  },
  "projectInfo": {
    "projectType": "Full-Stack Web Application",
    "developmentStatus": "Completed",
    "developmentYear": "2026",
    "platform": "Web Browser & Containerized Linux Stack",
    "projectCategory": "Web Development"
  },
  "projectBackground": "Pet owners often coordinate veterinary consultations, vaccination reminders, and pet hotel stays across disconnected channels, while clinics and boarding facilities struggle with double bookings, fragmented clinical notes, and unverified manual payments. PetCare centralizes these workflows into one auditable transactional platform.",
  "problemStatements": [
    {
      "title": "Concurrent Slot & Kennel Overbooking",
      "description": "High-demand veterinary time slots and limited pet hotel kennels suffer race conditions when multiple customers attempt simultaneous reservations without transactional serialization.",
      "issueCode": "ISSUE_01"
    },
    {
      "title": "Mutable & Fragmented Clinical History",
      "description": "Mixing owner-entered pet notes with professional veterinary diagnoses compromises medical integrity and lacks an audit trail when clinical corrections are needed.",
      "issueCode": "ISSUE_02"
    },
    {
      "title": "Unverified Payment Callbacks & Late Settlements",
      "description": "Asynchronous payment notifications can arrive out of order, duplicate across retries, or settle after a reservation hold expires, risking phantom capacity allocation.",
      "issueCode": "ISSUE_03"
    },
    {
      "title": "Cross-Tenant Data Exposure & Weak Access Boundaries",
      "description": "Multi-provider healthcare platforms require strict server-side isolation so clinics, doctors, staff, and pet owners only access pets, documents, and financial ledgers linked to their active roles.",
      "issueCode": "ISSUE_04"
    }
  ],
  "projectObjectives": [
    {
      "title": "Guarantee Zero Double-Bookings Under Concurrency",
      "description": "Serialize slot and nightly kennel allocation at the provider level using InnoDB row locks, configurable checkout holds, and client idempotency keys.",
      "targetTag": "TARGET_01"
    },
    {
      "title": "Enforce Immutable Veterinary Records & Vaccination Tracking",
      "description": "Separate owner-managed pet metadata from veterinarian-authored clinical records using append-only revision addendums and automated upcoming vaccine reminders.",
      "targetTag": "TARGET_02"
    },
    {
      "title": "Harden Payment Settlement & Extra Charge Consent",
      "description": "Verify webhook events via HMAC-SHA256 signatures, preserve immutable price snapshots per booking, and require explicit owner approval before paying proposed hotel extra charges.",
      "targetTag": "TARGET_03"
    },
    {
      "title": "Deliver Multi-Role Operational Visibility & Auditability",
      "description": "Provide tailored dashboards, Recharts analytics, CSV ledger exports, and a centralized audit log across six distinct roles backed by automated container backups.",
      "targetTag": "TARGET_04"
    }
  ],
  "coreFeatures": [
    {
      "title": "Verified Provider Directory & Nightly Availability Search",
      "description": "Public and authenticated discovery of admin-verified clinics, pet hotels, and hybrid providers with filters for city, price, facilities, species, kennel type, and check-in/check-out date ranges.",
      "badge": "Discovery"
    },
    {
      "title": "Atomic Clinic & Pet Hotel Reservation Engine",
      "description": "Real-time calculation of doctor intervals, schedule exceptions, and nightly kennel inventories with 15-minute checkout holds, automatic worker expiration, and idempotent booking creation.",
      "badge": "Transactions"
    },
    {
      "title": "Pet Profiles & Private Health Document Vault",
      "description": "Multi-pet profiles capturing breed, weight, allergies, and conditions alongside MIME-validated JPG, PNG, and PDF uploads stored outside the web root with authorized download checks.",
      "badge": "Records"
    },
    {
      "title": "Clinical Examinations, Addendums & Vaccination Reminders",
      "description": "Doctor-restricted examination authoring with internal vs. published visibility, immutable revision addendums, vaccine batch tracking, and automated 24-hour and vaccine due alerts.",
      "badge": "Clinical"
    },
    {
      "title": "Boarding Care Logs & Consensual Extra Charges",
      "description": "End-to-end check-in, daily care notes, and check-out tracking for pet hotels plus provider-proposed extra charges that require customer acceptance prior to settlement.",
      "badge": "Pet Hotel"
    },
    {
      "title": "Multi-Mode Payments, Webhooks & Refund Ledger",
      "description": "Supports simulated checkout, manual staff receipt recording, HMAC-SHA256 gateway webhooks, late-payment audit flagging, and serialized refund processing with CSV export.",
      "badge": "Payments"
    },
    {
      "title": "Six-Role Governance, Analytics & Audit Log",
      "description": "Dedicated portals for customer, provider manager, doctor, staff, admin, and super admin featuring Recharts revenue trends, provider verification queues, support tickets, and audit diffs.",
      "badge": "Operations"
    }
  ],
  "interfaceShowcase": [
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image01.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image02.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image03.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image04.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image05.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image06.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image07.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image08.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image09.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image10.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image11.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image12.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image13.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image14.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image15.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image16.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image17.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image18.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image19.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image20.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image21.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image22.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image23.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image24.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image25.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image26.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image27.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image28.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image29.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image30.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image31.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image32.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image33.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image34.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image35.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image36.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image37.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image38.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image39.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image40.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image41.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image42.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image43.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image44.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image45.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image46.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image47.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image48.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image49.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image50.webp" },
    { "imageUrl": "/images/projects/petcare_pet_clinic_pet/image51.webp" }
  ],
  "userFlow": {
    "summary": "From public verified provider discovery through atomic checkout holds, clinical check-ins, and boarding updates, every interaction flows through authenticated REST APIs backed by server-side availability checks, idempotency keys, and immutable transaction snapshots.",
    "steps": [
      {
        "step": "01",
        "title": "Account Authentication & Pet Onboarding",
        "description": "Users register or sign in to obtain a 24-hour SHA-256 hashed bearer token, verify their email via SMTP link, and create pet profiles with medical notes and private documents.",
        "actorOrNode": "Customer / AuthService / CatalogService"
      },
      {
        "step": "02",
        "title": "Verified Provider & Availability Lookup",
        "description": "Customers filter verified clinics and pet hotels, querying real-time doctor time slots or nightly kennel inventories while excluding expired holds and blocked units.",
        "actorOrNode": "Directory UI / BookingService"
      },
      {
        "step": "03",
        "title": "Atomic Hold Creation & Payment Settlement",
        "description": "Submitting a booking locks the provider row with SELECT FOR UPDATE, creates a 15-minute hold with an idempotency key and price snapshot, and confirms via simulation, manual receipt, or HMAC webhook.",
        "actorOrNode": "BookingService / InnoDB / Payment Webhook"
      },
      {
        "step": "04",
        "title": "Service Execution & Clinical / Boarding Documentation",
        "description": "Provider staff check in the pet, veterinarians record published or internal medical findings and vaccinations, or hotel staff post daily care updates and consensual extra charges.",
        "actorOrNode": "Provider Staff / Doctor / ClinicalService"
      },
      {
        "step": "05",
        "title": "Reminders, Reviews & Platform Auditing",
        "description": "The background worker dispatches 24-hour booking and vaccine reminders, customers submit verified post-visit reviews, and admins inspect analytics and audit logs.",
        "actorOrNode": "Spark Worker / OperationsService / Admin"
      }
    ]
  },
  "systemArchitecture": {
    "summary": "Browser clients load a compiled React SPA from Nginx, which reverse-proxies same-origin API traffic to CodeIgniter on Apache. Domain services coordinate InnoDB row-locked MySQL transactions, private file storage, Mailpit SMTP, and a Spark worker for reminders and FCM push.",
    "layers": [
      {
        "name": "Client Presentation Layer",
        "role": "Delivers responsive role-based portals, interactive booking flows, and Recharts operational analytics.",
        "components": ["React SPA", "React Router", "AppProvider Context", "Recharts", "Tailwind CSS"]
      },
      {
        "name": "Edge Reverse Proxy Layer",
        "role": "Serves compiled static frontend assets, enforces security headers, and proxies same-origin /api requests.",
        "components": ["Nginx Alpine", "API Reverse Proxy", "Security Headers"]
      },
      {
        "name": "API Gateway & Domain Service Layer",
        "role": "Handles bearer authentication, auth throttling, webhook HMAC verification, and modular business rules.",
        "components": ["Api Controller", "AuthService", "CatalogService", "BookingService", "ClinicalService", "OperationsService", "ExtrasService", "FileService"]
      },
      {
        "name": "Persistence, Worker & Infrastructure Layer",
        "role": "Executes ACID InnoDB transactions, background hold/reminder jobs, SMTP delivery, FCM push, and daily backups.",
        "components": ["MySQL InnoDB", "Spark Reminders Worker", "PushService FCM", "Mailpit SMTP", "Backup Container"]
      }
    ]
  },
  "databaseDataFlow": {
    "type": "Database Schema / ERD",
    "summary": "Normalized 28-table MySQL InnoDB relational schema uniting clinic and hotel transactions in a single bookings table with JSON price snapshots, unique idempotency constraints, outbox push queuing, and audit trails.",
    "entitiesOrPipelines": [
      {
        "name": "users & tokens / action_tokens",
        "type": "Table",
        "fields": ["id", "email", "password_hash", "role", "status", "verified_at", "preferences", "token_hash", "expires_at"]
      },
      {
        "name": "providers & provider_members",
        "type": "Table",
        "fields": ["id", "name", "type", "city", "status", "auto_confirm", "timezone", "rating", "provider_id", "user_id", "role"]
      },
      {
        "name": "pets & files",
        "type": "Table",
        "fields": ["id", "owner_id", "name", "species", "breed", "birth_date", "weight", "allergies", "archived", "storage_key", "mime"]
      },
      {
        "name": "doctors, services, schedules & kennels",
        "type": "Table",
        "fields": ["provider_id", "doctor_id", "weekday", "slot_duration", "capacity", "kennel_id", "blocked_units", "price", "requires_vaccine"]
      },
      {
        "name": "bookings",
        "type": "Table",
        "fields": ["id", "code", "kind", "customer_id", "pet_id", "provider_id", "start_at", "end_at", "status", "hold_until", "total", "snapshot", "idempotency_key"]
      },
      {
        "name": "payments, payment_events & refunds",
        "type": "Table",
        "fields": ["booking_id", "amount", "refunded_amount", "method", "status", "reference", "event_id", "actor_id", "reason"]
      },
      {
        "name": "addons & extra_charges",
        "type": "Table",
        "fields": ["provider_id", "name", "price", "booking_id", "author_id", "amount", "reason", "status", "accepted_at", "paid_at"]
      },
      {
        "name": "medical_records, vaccinations & boarding_updates",
        "type": "Table",
        "fields": ["pet_id", "booking_id", "author_id", "revision_of", "diagnosis", "visibility", "vaccine_name", "next_due_at", "note"]
      },
      {
        "name": "notifications, outbox, device_tokens & audit_logs",
        "type": "Table",
        "fields": ["user_id", "dedupe_key", "read_at", "notification_id", "attempts", "status", "actor_id", "action", "entity_type", "before_data", "after_data"]
      }
    ]
  },
  "technicalImplementation": [
    {
      "category": "Concurrency",
      "title": "Provider-Scoped InnoDB Row Locking & Atomic Hold Engine",
      "description": "Booking creation, capacity edits, payment settlement, and refunds acquire SELECT ... FOR UPDATE locks on the target provider row inside InnoDB transactions, preventing double-booking race conditions across concurrent requests.",
      "badge": "InnoDB Lock"
    },
    {
      "category": "Payments",
      "title": "Idempotent Booking & HMAC-SHA256 Webhook Deduplication",
      "description": "Enforces UNIQUE(customer_id, idempotency_key) on bookings and UNIQUE(payment_events.event_id) on webhooks while validating X-PetCare-Timestamp within 300 seconds and flagging post-expiry callbacks with payment.requires_review.",
      "badge": "Webhook Security"
    },
    {
      "category": "Clinical Integrity",
      "title": "Immutable Medical Record Addendums & Visibility Isolation",
      "description": "Clinical examination entries cannot be overwritten once saved; corrections append linked rows via revision_of while filtering internal doctor-only notes from pet owner responses.",
      "badge": "Auditability"
    },
    {
      "category": "Security",
      "title": "SHA-256 Token Hashing, Auth Throttling & Private File Vault",
      "description": "Stores bearer and 30-minute single-use action tokens as SHA-256 digests, throttles auth routes to 20 attempts/minute, validates real MIME headers on uploads up to 5 MB, and enforces server-side RBAC on every endpoint.",
      "badge": "Zero Trust"
    },
    {
      "category": "Background Jobs",
      "title": "Spark Worker Outbox, FCM HTTP v1 & Automated Backups",
      "description": "A dedicated worker loop executes php spark petcare:reminders every 60 seconds to expire holds, enqueue deduplicated reminders, and dispatch RS256 OAuth2 JWT push payloads alongside daily mysqldump backups.",
      "badge": "Worker Pipeline"
    }
  ],
  "primaryTechSpecs": {
    "programmingLanguage": "TypeScript & PHP",
    "framework": "React & CodeIgniter",
    "database": "MySQL"
  },
  "architectureQuality": {
    "badges": [
      "ACID Row Locking",
      "Idempotent Webhook Flow",
      "Role Based Access",
      "Immutable Audit Trail"
    ]
  }
}
```
