# Bawean Marketplace — Technical Specification

**Version:** 1.0  
**Source baseline:** `PRD_BAWEAN_MARKETPLACE_V1.0(1).docx`, `DATABASE_DESIGN_BAWEAN_MARKETPLACE_V1.0(1).docx`, `STYLE_GUIDE_WIREFRAME_BAWEAN_MARKETPLACE_V1.0(1).docx`  
**Source date:** 4 September 2026  
**Repository status:** Engineering architecture baseline  
**Target application:** Production-oriented Laravel monolith for Bawean Marketplace v1

> **Source fidelity rule:** Dokumen ini menerjemahkan requirement teknis yang sudah ada menjadi struktur implementasi yang dapat dipakai developer. Keputusan yang belum didukung dokumen sumber tidak dianggap final dan harus ditandai sebagai open decision.
>
> **Authority rule:** Gunakan `AGENTS.md` untuk source hierarchy. Perubahan arsitektur, scope, security posture, persistence behavior, atau user-visible behavior setelah baseline harus dicatat di `docs/DECISION_LOG.md`.
>
> **Non-goal:** Dokumen ini tidak mengubah Bawean Marketplace menjadi SPA, microservices, platform payment, escrow, wallet, chat internal, atau sistem order penuh pada v1.

---

## 1. Architecture Summary

Bawean Marketplace v1 dibangun sebagai:

```text
Browser / PWA
    ↓
HTTPS
    ↓
Reverse Proxy
    ↓
Laravel Monolith
    ├── Blade SSR
    ├── Tailwind CSS
    ├── Alpine.js
    ├── Authentication / Session
    ├── Authorization Policy / Gate
    ├── Validation
    ├── Domain Services
    ├── Queue / Scheduler
    ├── Storage
    ├── Logging / Analytics Events
    └── Admin Workflow
          ↓
      MySQL / MariaDB
          ↓
  Object/File Storage
```

### Architectural decisions already supported by source

- Laravel monolith.
- Server-rendered Blade UI.
- Tailwind CSS.
- Alpine.js for lightweight interaction.
- MySQL/MariaDB.
- Database full-text/indexed search for v1.
- S3-compatible object storage where available.
- Separate public/private file storage.
- Redis when available; database queue/cache allowed as pilot fallback.
- Managed VPS/container-style deployment.
- HTTPS.
- Reverse proxy.
- Staging and production environments.
- CI/CD.
- No microservices at initial release.

---

## 2. Architecture Principles

### 2.1 Monolith first

The application stays in one Laravel codebase.

Domain boundaries must still be explicit so the application does not become one large controller/model layer.

```text
Identity
Catalog
Merchant
Trust & Safety
Engagement
Admin
```

Do not split these into networked services for v1.

### 2.2 Server-rendered by default

Critical public pages should use Blade SSR.

Reasons already aligned with the product baseline:

- SEO;
- small JavaScript footprint;
- simpler operational model;
- good mobile performance;
- no unnecessary SPA complexity.

Alpine.js is reserved for interaction such as:

- menu state;
- modal;
- bottom sheet;
- filter interaction;
- upload preview/progress UI;
- dismissible feedback;
- lightweight client-side state.

### 2.3 Domain rule before controller convenience

Controllers must not become the source of truth for business rules.

Critical rules belong in:

```text
Policy
Form Request / Validation
Service / Domain Action
Enum / Status rule
Database constraint
Scheduled command
```

as appropriate.

### 2.4 Authorization is server-side

Hiding a button is not authorization.

Every object mutation must be protected using policy/gate checks.

### 2.5 Privacy by design

Private documents, report evidence, account contact data, moderation notes, and analytics data must stay separated from public catalog data.

---

## 3. Application Domains

## 3.1 Identity

Responsibilities:

- registration;
- login/logout;
- password recovery;
- session security;
- member account state;
- public/basic profile;
- consent;
- role/permission;
- sensitive account changes.

Must not:

- directly mutate listing state outside catalog/domain rules;
- elevate privilege from client-provided values.

### Core model

```text
User
```

Selling capability is not represented by a completely separate account.

---

## 3.2 Seller / Merchant

Responsibilities:

- seller profile;
- personal seller activation;
- merchant upgrade;
- merchant verification lifecycle;
- public seller information;
- merchant publishing eligibility.

Core models:

```text
SellerProfile
VerificationRequest
```

Important rule:

```text
seller_profile exists
→ account can sell

seller_type = merchant
AND verification_status = verified
→ may publish Katalog UMKM
```

---

## 3.3 Catalog

Responsibilities:

- categories;
- products/listings;
- product images;
- Katalog UMKM;
- Pasar Bawean;
- public product detail;
- seller catalog;
- search;
- filter;
- stock/status;
- location;
- fulfillment;
- expiry.

Core models:

```text
Category
Product
ProductImage
```

---

## 3.4 Engagement

Responsibilities:

- favorites;
- WhatsApp contact click;
- permitted analytics;
- lightweight notification trigger.

Core models:

```text
Favorite
ContactClick
```

P1 review behavior also intersects with Trust & Safety.

---

## 3.5 Trust & Safety

Responsibilities:

- ratings/reviews;
- reports;
- report history;
- moderation action;
- merchant verification trust state;
- appeal/review workflow where implemented;
- auditability.

Core models:

```text
Review
Report
ReportStatusHistory
ModerationAction
VerificationRequest
```

Must not hard-delete critical decision history through normal admin workflow.

---

## 3.6 Admin

Responsibilities:

- operational dashboard;
- verification queue;
- report queue;
- product/seller moderation;
- category management;
- user management;
- audit inspection;
- content/policy pages where required.

Admin action must respect permissions and produce audit evidence where the source requires it.

---

## 4. Proposed Laravel Repository Structure

This structure is an implementation mapping of the source architecture, not a requirement to use a third-party modular framework.

```text
app/
├── Console/
│   └── Commands/
├── Enums/
├── Http/
│   ├── Controllers/
│   │   ├── Auth/
│   │   ├── Public/
│   │   ├── Seller/
│   │   └── Admin/
│   ├── Middleware/
│   └── Requests/
│       ├── Auth/
│       ├── Product/
│       ├── Merchant/
│       ├── Report/
│       └── Admin/
├── Models/
├── Policies/
├── Services/
│   ├── Identity/
│   ├── Catalog/
│   ├── Merchant/
│   ├── TrustSafety/
│   └── Engagement/
├── Support/
└── View/
    └── Components/

database/
├── factories/
├── migrations/
└── seeders/

resources/
├── css/
├── js/
└── views/
    ├── components/
    ├── layouts/
    ├── public/
    ├── auth/
    ├── account/
    ├── seller/
    └── admin/

routes/
├── web.php
└── console.php

tests/
├── Unit/
└── Feature/
```

Do not create additional abstraction layers unless the actual code needs them.

---

## 5. Request Lifecycle

Normal request path:

```text
Route
  ↓
Middleware
  ↓
Authentication if required
  ↓
Authorization
  ↓
Form Request validation
  ↓
Controller / Action
  ↓
Domain Service
  ↓
Model / Transaction
  ↓
Event / Queue when applicable
  ↓
Blade response / redirect
```

### Public read path

```text
GET
  ↓
query/service
  ↓
eager-load required relations
  ↓
Blade SSR
```

### Sensitive write path

```text
POST/PATCH/DELETE
  ↓
CSRF
  ↓
authentication if required
  ↓
policy/gate
  ↓
validated input
  ↓
transaction where multiple trust records change
  ↓
audit/log if required
```

---

## 6. Route Groups

Exact route names may evolve, but user-facing hierarchy must remain consistent with product documentation.

## 6.1 Public routes

```text
GET  /
GET  /umkm
GET  /pasar
GET  /cari
GET  /produk/{slug}
GET  /penjual/{slug}
POST /produk/{product}/contact
```

Public access:

- homepage;
- catalogs;
- search;
- product detail;
- seller profile;
- WhatsApp contact.

### Public report endpoint

Database Design includes:

```text
POST /laporan
```

for guest-capable reporting with CAPTCHA/rate-limit.

However, PRD/Style Guide describe login-required reporting.

**Status:** unresolved product reconciliation. Keep route architecture flexible until Decision Log locks this behavior.

---

## 6.2 Authentication/account routes

```text
GET/POST /daftar
GET/POST /masuk
POST     /keluar
GET/POST /lupa-password
GET/PATCH /akun
```

Per DEC-P01, primary login uses a WhatsApp-capable mobile phone number + password.
Email is optional; the OTP/phone-verification provider remains pending and configurable.

---

## 6.3 Authenticated buyer routes

```text
GET/POST/DELETE /favorit...
GET/POST/PATCH  /rating...
GET             /laporan-saya
GET             /ulasan-saya
```

P1 review eligibility must be finalized before implementation.

---

## 6.4 Seller routes

Recommended route grouping:

```text
/seller
/seller/produk
/seller/produk/tambah
/seller/produk/{product}/edit
/seller/upgrade-merchant
```

Equivalent `/dashboard/...` paths are acceptable if repository navigation remains consistent.

Seller route middleware must ensure:

- authenticated user;
- active account;
- seller profile where required;
- object ownership.

---

## 6.5 Admin routes

```text
/admin
/admin/verifikasi
/admin/laporan
/admin/produk
/admin/pengguna
/admin/kategori
/admin/audit
```

Admin route access must be permission-based, not only URL-hidden.

---

## 7. Database Layer

`DATABASE.md` remains the persistence source.

### Migration order

```text
1. users
2. seller_profiles
3. categories
4. products
5. product_images
6. favorites
7. reviews
8. verification_requests
9. reports
10. report_status_histories
11. report_evidences
12. contact_clicks
13. moderation_actions
```

Logical dependency grouping may be combined into migration batches, but foreign-key order must remain valid.

### Database conventions

- MySQL 8+ baseline.
- `utf8mb4`.
- application timezone `Asia/Jakarta`.
- bigint unsigned primary keys.
- status fields use varchar + PHP backed enums.
- price uses unsigned integer Rupiah.
- WhatsApp numbers normalized to E.164.
- files stored outside database; database stores path/metadata.
- soft delete: users, seller_profiles, products.
- reports/audit history protected from ordinary deletion.

---

## 8. Eloquent Relationships

Minimum relationship map:

```text
User
├── hasOne SellerProfile
├── hasMany Favorites
├── hasMany Reviews
├── hasMany Reports
└── hasMany admin/moderation relationships as applicable

SellerProfile
├── belongsTo User
├── hasMany Products
├── hasMany Reviews
├── hasMany VerificationRequests
└── hasMany ContactClicks

Category
├── belongsTo parent Category
├── hasMany child Categories
└── hasMany Products

Product
├── belongsTo SellerProfile
├── belongsTo Category
├── hasMany ProductImages
├── hasMany Favorites
├── hasMany ContactClicks
└── mayHave Reports

Report
├── belongsTo optional reporter User
├── belongsTo optional Product
├── belongsTo optional SellerProfile
├── belongsTo optional assigned admin
└── hasMany ReportStatusHistories

VerificationRequest
├── belongsTo SellerProfile
└── belongsTo optional reviewer admin
```

---

## 9. PHP Backed Enums

Source explicitly prefers PHP backed enums over MySQL ENUM.

At minimum, implementation is expected to model status domains such as:

```text
UserStatus
SellerType
VerificationStatus
ListingSpace
ProductCondition
ProductStatus
ReportPriority
ReportStatus
ReviewModerationStatus
```

Enum values must follow `DATABASE.md` and Decision Log.

Do not invent extra states merely for UI convenience.

---

## 10. Domain Services

The database specification explicitly requires several service responsibilities.

## 10.1 PublishProductService

Responsibilities:

- validate publishable listing;
- enforce seller eligibility;
- set `published_at`;
- set `expires_at` for Pasar;
- keep UMKM expiry behavior separate;
- persist state atomically.

Pasar baseline:

```text
published_at = now
expires_at = now + 30 days
```

for normal personal listings after validation.

Risk category rule may divert to review when configured.

---

## 10.2 MerchantPublishingService

Responsibilities:

```text
if listing_space == umkm:
    require seller_type == merchant
    require verification_status == verified
```

Reject otherwise.

Never trust a seller-submitted “verified” field.

---

## 10.3 ReviewService

Responsibilities:

- enforce authenticated reviewer;
- validate rating 1..5;
- enforce uniqueness rule;
- create/update review;
- recalculate rating cache in transaction or trigger reconciliation.

Final review eligibility logic remains an open P1 reconciliation item.

---

## 10.4 ReportWorkflowService

Responsibilities:

- create/update report state;
- prioritize illegal-item reports;
- write status history;
- write moderation action;
- keep multi-record moderation changes transactional.

Important:

```text
reason = illegal_item
→ priority = urgent
```

but system must not automatically declare an item illegal.

Human review remains required.

---

## 10.5 WhatsApp Contact Service / Builder

Recommended responsibility boundary based on source:

- validate product can be contacted;
- obtain normalized seller WhatsApp number;
- build URL-encoded message;
- create `contact_click`;
- avoid storing message/chat content;
- return redirect/deep-link target.

This may be a dedicated service or focused domain action.

---

## 11. Policies and Authorization

### Required ProductPolicy behavior

Only:

- product owner with active access;
- authorized admin

may perform protected product mutations.

Protected actions include:

- update;
- sell;
- renew;
- archive;
- moderation-related state changes where permission allows.

### Other expected policy areas

```text
SellerProfilePolicy
VerificationRequestPolicy
ReportPolicy
ReviewPolicy
AdminPolicy / permission gates
PrivateDocumentPolicy
```

Exact policy class split may follow actual implementation complexity.

### Security acceptance

Direct URL attempts to edit another seller's listing must result in safe denial with no mutation.

---

## 12. Authentication and Session Security

Baseline requirements:

- secure session-based authentication;
- credential error must not reveal account existence unnecessarily;
- session rotation after login;
- logout invalidates session;
- strong framework password hashing;
- one-time expiring password reset token;
- rate-limited login/register/reset;
- secure cookies;
- HttpOnly;
- SameSite;
- HTTPS in production;
- CSRF protection.

### Locked identity and configurable verification

DEC-P01 locks the primary login identifier to a WhatsApp-capable mobile phone
number, normalized to E.164, with password as the credential. Email is optional.
Password recovery uses the verified mobile phone identity.

The OTP/phone-verification provider remains PENDING and configurable. Do not
select a provider or hard-code provider-specific behavior until approved.

---

## 13. Role and Permission Strategy

There is a modeling difference between older PRD terminology and newer Database Design.

Database Design clarifies:

```text
users.role
→ member / admin

seller capability
→ seller_profile

merchant state
→ seller_type + verification_status
```

Therefore authentication role should not duplicate every marketplace identity if the database baseline is followed.

### Recommended engineering interpretation

Use:

- account-level authorization for member/admin and admin permission tiers;
- seller capability derived from seller profile;
- merchant capability derived from verified seller state;
- moderator/super-admin permission separation in the admin domain.

Final role naming must match Decision Log if adjusted.

---

## 14. Search Architecture

### v1

Use:

- MySQL full-text search where applicable;
- structured indexes;
- database filters.

Do not introduce an external search engine unless scale/data justifies it.

### Minimum searchable/filterable dimensions

- title/name;
- description;
- category;
- seller;
- listing space;
- district;
- village;
- price;
- condition;
- verification;
- fulfillment;
- status.

### Query rules

Public catalog queries must:

```text
status = active
deleted_at IS NULL
```

Katalog UMKM additionally requires:

```text
listing_space = umkm
seller verified
```

Pasar additionally requires:

```text
listing_space = pasar
expires_at > now
```

List queries should load only the primary image rather than full galleries.

### Index baseline

Follow `DATABASE.md` for indexes on:

- status/listing_space/category;
- district/village;
- price;
- expires_at;
- report queue;
- verification queue;
- contact metrics.

---

## 15. Pagination and Result Delivery

Large lists must use server-side pagination or another controlled server-driven list pattern.

Admin queries must not fetch entire large datasets into the browser.

Public list pages should avoid loading:

- full product gallery;
- private seller data;
- unnecessary moderation relations.

Use eager loading only for required relations to prevent N+1.

---

## 16. File Storage Architecture

## 16.1 Public files

Examples:

- product photos;
- approved public seller/store imagery;
- generated public derivatives.

May use public object storage/CDN path.

## 16.2 Private files

Examples:

- merchant supporting documents;
- report evidence;
- other sensitive verification evidence.

Requirements:

- private disk/bucket;
- authorization before access;
- short-lived signed URL where applicable;
- access logging for sensitive documents;
- not embedded in public responses;
- never permanent public URL.

---

## 17. Upload Pipeline

Product-image flow:

```text
request
  ↓
file size validation
  ↓
MIME validation
  ↓
file signature validation
  ↓
randomized safe filename
  ↓
image re-encode
  ↓
strip unsafe metadata where applicable
  ↓
store
  ↓
generate/use optimized variant strategy
  ↓
save metadata/path
```

Source target:

- max 6 product photos;
- max 5 MB per file before compression;
- upload progress and retry in UI.

### Malicious upload requirement

A non-image renamed with `.jpg` must be rejected based on MIME/signature and must not be stored publicly.

### Private evidence

Malware scanning should be used when available; exact provider is not locked.

---

## 18. Image Delivery

Frontend should:

- preserve aspect ratio;
- use responsive image sizes;
- lazy-load where appropriate;
- optimize WebP/AVIF when implementation supports it;
- avoid layout shift;
- provide meaningful alt text.

Product-list path should prioritize mobile bandwidth.

---

## 19. Queue Architecture

### Preferred

Redis where available.

### Pilot fallback

Database queue/cache is allowed by source.

Queue should be considered for operations such as:

- image processing;
- notifications;
- heavy non-blocking work.

Do not move user-critical validation into delayed jobs if the user needs immediate correctness.

---

## 20. Scheduler / Commands

Required scheduled commands from Database Design:

### `products:expire-pasar`

Schedule:

```text
daily 00:15 Asia/Jakarta
```

Behavior:

```text
listing_space=pasar
status=active
expires_at<=now
→ expired
```

### `products:expiry-reminder`

Daily.

Notify seller at H-3 before expiry.

### `ratings:recalculate`

Nightly plus event-driven recalculation.

Purpose:

- reconcile `rating_average`;
- reconcile `rating_count`.

### `privacy:purge-session-hashes`

Daily.

Delete report/session hash data beyond configured retention.

---

## 21. Cache Strategy

No aggressive caching rule is specified beyond Redis/database fallback.

Therefore v1 should cache only where measurement shows value.

Safe candidates:

- category/master data;
- selected public catalog fragments/query results where invalidation is clear;
- configuration content.

Avoid caching private/admin responses across users.

Do not let cache return stale authorization-sensitive state.

---

## 22. WhatsApp Integration

### Contact flow

```text
POST /produk/{id}/contact
  ↓
rate limit
  ↓
validate active/contact state
  ↓
write contact_click
  ↓
build encoded message
  ↓
redirect/deep link
```

Message baseline contains:

- product/listing name;
- listing code/reference;
- product URL.

### Privacy requirements

Do not store:

- conversation contents;
- buyer contact list;
- free-form WhatsApp messages.

### Fallback

Provide copy number/link behavior when required by product UX.

---

## 23. Analytics Architecture

Analytics must be replaceable/disable-able without breaking product functionality.

### Event allowlist

```text
search_performed
product_impression
product_detail_viewed
contact_seller_clicked
favorite_toggled
listing_started
listing_published
verification_submitted
report_submitted
moderation_resolved
```

### Allowed properties

Only the allowlisted non-sensitive metadata described in PRD.

### Forbidden analytics data

Never send:

- phone number;
- full address;
- document filename/content;
- report evidence content;
- password;
- token;
- WhatsApp conversation;
- unrestricted free-form sensitive content.

Analytics instrumentation must not become a second source of private user data.

---

## 24. Logging and Audit

### Structured technical logs

Use structured application logging for:

- application errors;
- queue failures;
- scheduled command failures;
- security events;
- operational failures.

Do not log:

- passwords;
- reset tokens;
- private document contents;
- raw report evidence;
- WhatsApp conversation contents;
- secrets.

### Audit records

Trust decisions that require audit must persist actor, target, action, reason, time, and state context where specified.

`moderation_actions` should remain append-only at application level.

Phase 9.1–9.3 menambahkan capability `admin_level` (`moderator`, `super_admin`) di bawah role autentikasi `admin`; gate `moderate-platform` menerima keduanya hanya untuk akun aktif. Tindakan produk dan seller memakai Form Request, Gate server-side, transaksi, `lockForUpdate`, dan satu record audit untuk setiap transisi efektif. `reason_code`, `subject_message`, dan catatan internal dipisahkan; reversal menunjuk record awal melalui `reverses_moderation_action_id`.

`seller_profiles.operational_status` menjadi boundary kemampuan menjual. Query publik mensyaratkan seller aktif, sedangkan policy/service menolak publish, reactivate, renew, serta submit/resubmit verifikasi merchant saat seller suspended. Produk tidak diubah massal. Ledger suspension menghitung penangguhan umum dan report-linked secara independen sehingga satu restore tidak dapat menghapus enforcement lain yang masih aktif.

Phase 9.4–9.6 memakai `AccountModerationService`, merchant revocation service, dan
`ModerationAppealService`. Account enforcement mencabut database sessions dan
menjaga role/admin_level di luar payload. Block/unblock serta enforcement admin
memerlukan super-admin, dengan perlindungan self-action dan super-admin aktif
terakhir. Public catalog tetap menurunkan visibilitas dari account, seller,
merchant, dan product state yang independen.

`moderation_appeals` memberlakukan unique enforcement action, reviewer ownership,
dan keputusan terminal. Self-service hanya melewati route `auth.active`; banding
account dibuat admin tanpa menerima appellant ID. Overturn memeriksa state
terkini dan reversal ledger sebelum mengubah proyeksi domain.

Phase 9.7–9.10 mengunci reason taxonomy sebagai identifier teknis, bukan teks
hukum final. Presentasi subjek hanya memakai kategori ramah dan
`subject_message`; internal note, reporter, serta bukti tetap terbatas pada
admin berwenang. `illegal_item` memengaruhi prioritas report tetapi tidak
membuat enforcement otomatis.

Merchant yang verifikasinya dicabut dapat mengajukan request baru hanya bila
akun dan seller aktif serta ledger memiliki revocation canonical. Service
mengunci user dan seller, mempertahankan `seller_type=merchant`, histori request,
dan audit lama, lalu menetapkan `verification_status=pending`. Semua request
tetap melalui review manual dan tidak memulihkan verifikasi secara otomatis.

---

## 25. Rate Limiting

Minimum protected areas:

- login;
- register;
- password reset;
- WhatsApp contact redirect;
- reports;
- ratings/reviews;
- expensive search endpoints.

Guest reporting, if retained, additionally requires:

- CAPTCHA;
- session/IP-hash based abuse control;
- safe retention.

Exact thresholds are not defined by sources and must be configuration values rather than invented hard-coded policy.

---

## 26. Reporting Architecture

### Authenticated baseline

PRD expects logged-in reporting.

### Newer database clarification

Database Design allows guest reporting for illegal goods.

Reporter remains nullable because DEC-035/DEC-036 lock a guest high-risk reporting path without a public lookup endpoint.

### Data security

- exactly one report target per supported target pattern;
- evidence private;
- reporter identity private;
- admin notes private;
- illegal-item report becomes urgent;
- no automatic guilt/illegal declaration;
- admin review required.

### Transaction boundary

For a moderation decision changing multiple trust records:

```text
DB::transaction:
    update report
    append report status history
    update target if action requires
    append moderation action
```

---

## 27. Merchant Verification Architecture

Flow:

```text
seller submits
→ verification_request pending
→ admin opens/reviews
→ approved/rejected/revision path
```

Approval must atomically update relevant merchant state.

Private documents are never exposed through public seller responses.

DEC-026 requires complete business application data and at least one private
supporting business evidence. NIB and KTP are not mandatory.

---

## 28. Notification Architecture

Source permits in-app/email notifications and operational alerts but does not lock a specific provider.

Initial notification architecture should be provider-agnostic.

Relevant notification cases:

- Pasar expiry H-3;
- merchant verification result/revision;
- moderation result;
- queue SLA alert for admin;
- report status update where required.

Do not block core transactions on external notification delivery.

---

## 29. PWA Architecture

Required:

- web app manifest;
- app icons;
- service worker;
- limited public app-shell/cache behavior;
- installable behavior where supported;
- explicit offline messaging.

### Offline constraint

Sensitive writes must **not** be silently queued offline.

Examples:

- publish listing;
- report;
- review;
- merchant verification;
- account update.

User should be told connection is required.

---

## 30. SEO Architecture

Public product and seller/store pages must support:

- page title;
- meta description;
- canonical URL;
- Open Graph metadata;
- relevant structured data.

### Indexing

Sitemap XML includes active public listings only.

Account/admin areas use `noindex`.

Non-public or inactive content must not be promoted through sitemap generation.

---

## 31. Frontend Architecture

### Blade components

Shared component candidates:

```text
AppHeader
Search
CategoryChip
ProductCard
MarketRow
TrustBlock
PrimaryButton
ReportAction
FormField
Modal
BottomSheet
Toast
Pagination
StatusBadge
```

All variants must consume `DESIGN_SYSTEM.md` tokens.

### Tailwind rule

Do not scatter unrelated arbitrary colors/radii/spacings through templates.

Use project semantic tokens.

### Alpine rule

Use Alpine only where needed.

Do not build a client-side state architecture equivalent to a SPA unless a future Decision Log changes the technical baseline.

---

## 32. Mobile Performance Contract

Target:

```text
LCP mobile p75 <= 2.5s
server browse/search p95 <= 800ms
initial application JS <= 200 KB gzip
```

These are release targets under the conditions described in PRD.

### Engineering implications

- SSR first;
- optimized images;
- lazy loading;
- no unnecessary JS package;
- avoid loading full galleries in list results;
- indexed queries;
- eager loading to avoid N+1;
- pagination;
- cache only where useful.

---

## 33. Reliability and Backup

### Availability

Target after pilot:

```text
99.5% monthly
```

### Database backup

```text
daily backups: retain 14 days
weekly backups: retain 8 weeks
```

### Storage

Use versioning/lifecycle where infrastructure supports it.

### Restore

Restore drill required quarterly after production baseline and at least once before release according to release gate.

A backup is not considered valid until restore is tested.

---

## 34. Observability

Minimum observability:

- structured logs;
- error tracking;
- uptime check;
- queue health;
- disk/storage alert.

Operational monitoring should also expose failures in:

- scheduled expiry;
- notification jobs;
- upload processing;
- database connectivity;
- backup status.

Specific vendor is not defined by source.

---

## 35. Environment Strategy

Minimum environments:

```text
local
staging
production
```

### Local

Purpose:

- development;
- automated tests;
- seed data.

### Staging

Purpose:

- UAT;
- integration;
- backup restore drill;
- migration verification;
- production-like validation;
- demo rehearsal.

Must not casually reuse production PII.

### Production

Requirements:

- HTTPS;
- secure secrets;
- production storage;
- backups;
- monitoring;
- admin security controls;
- real policy/legal content before public release.

---

## 36. Environment Variables

Exact names may follow Laravel conventions.

Expected categories:

```text
APP_*
DB_*
CACHE_*
QUEUE_*
SESSION_*
MAIL_*
FILESYSTEM_*
AWS_/S3-compatible storage config
ADMIN bootstrap credential variables
analytics config
application/domain URLs
```

Secrets must never be committed.

`.env.example` must contain safe placeholders only.

---

## 37. Initial Admin Bootstrap

Database source requires an initial admin from environment-backed seed configuration.

`AdminSeeder` must:

- create the initial admin safely;
- avoid embedding a password in source code;
- require password change at first login according to source expectation.

Production bootstrap credentials must be rotated after provisioning.

---

## 38. Seed Strategy

Required initial seed classes:

```text
AdminSeeder
CategorySeeder
DemoSellerSeeder
DemoProductSeeder
PolicySeeder
```

### Category baseline

Includes categories such as:

- Kuliner;
- Oleh-oleh;
- Kerajinan;
- Hasil Laut;
- Pertanian;
- Jasa;
- Elektronik;
- Kendaraan;
- Rumah Tangga;
- Fashion;
- Lainnya.

### Demo data rule

Demo data must be:

- realistic;
- Bawean-specific;
- clearly labeled when demonstration-only;
- safe from personal-data leakage;
- based on permitted/licensed imagery.

Public production should only display legitimate seller-approved inventory.

---

## 39. CI/CD Requirements

Source requires CI/CD but does not lock a platform.

Pipeline must at least support:

```text
install dependencies
→ environment-safe build
→ automated tests
→ static/security checks configured by repository
→ frontend build
→ deploy staging
→ migration/health verification
→ controlled production deploy
```

Do not automatically deploy production on every commit unless team policy explicitly decides so.

### Migration safety

Production deployment must treat migration failure as a release blocker.

---

## 40. Static Analysis and Dependency Security

PRD requires:

- dependency scanning;
- static analysis;
- security review for auth/upload/admin/object authorization.

Exact tools are not locked.

Tool selection belongs to repository setup / implementation plan, not this baseline unless Product Owner/technical owner approves it.

---

## 41. Testing Strategy

## 41.1 Unit tests

Minimum source coverage:

- policy/permission;
- state transition;
- price/location validation;
- review eligibility;
- report priority;
- WhatsApp message builder.

## 41.2 Feature / integration tests

Minimum:

- registration/auth;
- seller activation;
- CRUD listing;
- search/filter;
- merchant verification;
- report moderation;
- private-file authorization;
- admin actions;
- public contact click;
- Pasar expiry;
- rating authentication.

## 41.3 Security tests

Minimum:

- IDOR/object authorization;
- malicious upload;
- brute force / rate limit;
- XSS;
- CSRF;
- privilege escalation;
- signed URL expiry.

## 41.4 Accessibility tests

Minimum:

- keyboard;
- focus;
- labels/errors;
- modal behavior;
- contrast;
- zoom 200%;
- basic screen-reader smoke test.

## 41.5 Compatibility

Critical flows must support:

- Chrome Android;
- Safari iOS;
- Chrome desktop;
- Edge desktop;

for the two current major desktop versions expected by the product baseline.

---

## 42. Critical Acceptance Test Mapping

### AT-01 Discovery

Guest searches “kerupuk ikan”, filters Tambak and COD, opens product.

Technical coverage:

- search;
- filters;
- query persistence;
- active listing scope;
- mobile rendering.

### AT-02 WhatsApp

Guest contacts active product.

Technical coverage:

- public POST contact;
- rate limiting;
- nullable user_id;
- contact event;
- WhatsApp builder;
- privacy.

### AT-03 Seller publish

New seller publishes used listing.

Technical coverage:

- auth;
- seller profile;
- image validation;
- condition validation;
- Pasar publish service;
- 30-day expiry.

### AT-04 Sold

Seller marks product sold.

Technical coverage:

- ownership policy;
- state transition;
- query exclusion;
- CTA state.

### AT-05 Merchant application

Technical coverage:

- private upload;
- verification request;
- admin queue;
- authorization.

### AT-06 Revision

Technical coverage:

- verification workflow;
- actionable reason;
- audit.

### AT-07 Report

Technical coverage:

- report form;
- private evidence;
- report number;
- status;
- admin workflow.

### AT-08 Privilege escalation

Technical coverage:

- server-side permission;
- moderator/super-admin separation;
- security event.

### AT-09 IDOR

Technical coverage:

- ProductPolicy;
- object ownership.

### AT-10 Spoofed image

Technical coverage:

- MIME/signature validation;
- safe storage.

### AT-11 Connection interrupted

Technical coverage:

- draft persistence;
- recoverable frontend state.

### AT-12 No result

Technical coverage:

- no-result state;
- preserved query/filter.

### AT-13 Keyboard flow

Technical coverage:

- keyboard navigation;
- focus visibility;
- accessible labels.

### AT-14 Social share

Technical coverage:

- canonical/OG metadata;
- active listing data.

### AT-15 Restore

Technical coverage:

- backup;
- media references;
- staging restore.

---

## 43. Security Baseline

Production must include:

- HTTPS;
- secure/HttpOnly/SameSite cookies;
- CSRF;
- session rotation;
- secure password hashing;
- expiring reset tokens;
- server-side authorization;
- input validation;
- output escaping;
- ORM/prepared queries;
- MIME/signature validation;
- private signed URLs;
- rate limiting;
- clickjacking protection;
- staged CSP;
- admin MFA before public launch;
- separate moderator/super-admin permissions;
- encrypted backups;
- secret isolation;
- dependency/security review.

---

## 44. Admin MFA

PRD requires MFA for admin before public launch.

Exact MFA technology is not selected in source.

Architecture must therefore avoid coupling admin identity to an MFA implementation that cannot later be changed.

This is a production release gate, not necessarily a requirement for first local bootstrap.

---

## 45. Content Security Policy

PRD calls for CSP incrementally.

Recommended implementation approach:

```text
start in report-only where needed
→ inventory required sources
→ remove unsafe inline dependencies where practical
→ enforce
```

Exact policy directives must be based on actual frontend integrations, not guessed before implementation.

---

## 46. Error Handling

### Public/user errors

Use human-readable messages.

Never expose:

- stack trace;
- SQL;
- server paths;
- private identifiers;
- secret configuration.

### Logging

Generate a support/reference context where useful without exposing internals.

### Validation

Field validation errors must map clearly to the affected form fields.

---

## 47. Transaction Boundaries

Use database transactions for operations where partial completion would corrupt trust or state.

Examples:

- merchant approval + seller verification state;
- report resolution + history + moderation action;
- rating update + rating cache recalculation where done synchronously;
- product publish state/time fields.

Do not wrap pure read operations in unnecessary transactions.

---

## 48. Concurrency Considerations

Source does not define high-volume concurrency behavior, but state-changing services must avoid obvious double-submit corruption.

At minimum:

- uniqueness constraints remain authoritative;
- service writes should be transaction-safe where multiple records change;
- UI disable/loading states reduce accidental duplicate submissions;
- database constraints must reject duplicate favorite/review records as designed.

Do not add distributed locking infrastructure without evidence it is required.

---

## 49. Data Retention

Technical implementation must support configured retention.

Examples from source:

- contact-click details around 12 months before aggregation can replace raw detail;
- reporter/session hash limited retention;
- private evidence/documents reviewed and deleted when no longer needed;
- audit/history retained while needed for audit.

Where PRD and Database Design specify different durations for specific sensitive records, do not silently choose one. Resolve in Decision Log before production retention jobs are finalized.

---

## 50. Privacy Boundaries

### Public

May include:

- seller display name;
- district/village;
- product;
- approved badge;
- community rating/reputation;
- public seller content.

### Restricted

Examples:

- login phone/email;
- precise/private address;
- merchant evidence;
- report evidence;
- reporter identity;
- internal moderation notes;
- security logs.

Public API/Blade view-models must not accidentally serialize unrestricted model attributes.

---

## 51. View Data / DTO Discipline

Source explicitly calls for whitelist-style input control to reduce mass assignment risk.

Similarly, public output should use deliberate view data.

Recommended principle:

```text
Model
≠ automatically public response
```

Public templates should receive only needed fields.

This is especially important for:

- SellerProfile;
- Report;
- VerificationRequest;
- User.

---

## 52. Public Catalog Query Contract

Product-card queries should retrieve only information needed for scanning:

```text
product id/slug
title
price
condition/status where relevant
district/village
primary image
seller display name
seller verification status
rating summary
```

Do not load:

- private seller address;
- verification documents;
- report history;
- full gallery;
- internal moderation note.

---

## 53. Admin Query Contract

Admin queues require server-side pagination and filters.

### Verification queue

Filter/sort:

- status;
- submission time;
- SLA proximity;
- assigned reviewer if added by implementation.

### Report queue

Filter/sort:

- priority;
- status;
- created time;
- target;
- category/reason;
- SLA proximity.

Do not load every private file automatically into queue list views.

Private evidence should be fetched only on authorized case detail.

---

## 54. Accessibility Engineering

Frontend implementation must preserve:

- semantic HTML;
- keyboard navigation;
- persistent labels;
- visible focus;
- form error associations;
- modal/bottom-sheet focus management;
- 44×44 touch targets;
- reduced motion;
- alt text.

Do not use Alpine interaction patterns that break keyboard navigation.

---

## 55. Design System Enforcement

`DESIGN_SYSTEM.md` is the frontend implementation baseline.

Requirements:

- shared color tokens;
- shared typography;
- shared spacing/radius;
- Lucide icons;
- responsive behavior;
- product card contract;
- Pasar list-row contract;
- component states;
- anti-AI guardrails.

No ad-hoc visual redesign during backend feature implementation.

---

## 56. Performance Testing

Test at minimum:

- homepage;
- search;
- catalog;
- product detail;
- admin queue;
- image upload.

Use realistic pilot-sized dataset and concurrent load appropriate to pilot.

Performance test results should be recorded before production release.

---

## 57. Release Severity Policy

```text
S0 Critical
→ NO-GO

S1 High
→ NO-GO unless safely disabled and explicitly approved

S2 Medium
→ release only with workaround + owner + scheduled fix

S3 Low
→ backlog allowed
```

Security/data leaks/auth bypass are S0-level examples.

---

## 58. Technical Definition of Done

A feature is technically done only when applicable items are complete:

### Code

- implementation follows domain boundary;
- no unnecessary architecture deviation;
- validation exists;
- policy/authorization exists;
- state changes are valid.

### Data

- migration works from clean DB;
- rollback works;
- constraints/indexes are tested;
- no accidental N+1.

### Security

- sensitive actions server-authorized;
- uploads verified;
- private files remain private;
- no secret/PII logs.

### UX

- mobile and desktop work;
- loading/empty/error/success states exist;
- accessibility behavior is covered.

### Test

- unit/feature/security coverage passes;
- affected AT scenarios pass.

### Operations

- logs/alerts exist where required;
- scheduler/queue implications handled;
- deployment/migration impact understood.

### Documentation

- affected PRD/Database/Design/User Flow/Decision Log updated if product behavior changed.

---

## 59. Technical Release Gate

Before public v1:

- no open S0/S1 defects;
- all P0 critical scenarios pass;
- admin can process verification/report without developer intervention;
- WhatsApp contact works from production;
- backup and restore tested;
- private documents verified inaccessible publicly;
- rate limiting active;
- HTTPS active;
- admin MFA active;
- production monitoring active;
- legal/help URLs functional;
- sitemap/SEO behavior verified;
- seed/demo content replaced or clearly marked appropriately;
- staging and production are operationally separated.

---

## 60. Open Technical Decisions

The following should **not** be guessed before `IMPLEMENTATION_PLAN.md` / `DECISION_LOG.md` review.

| ID | Decision | Why it matters |
| --- | --- | --- |
| TS-01 | Exact Laravel major/minor version | dependency/runtime baseline |
| TS-02 | PHP version | runtime compatibility |
| TS-03 | OTP/phone-verification provider; phone + password login is locked by DEC-P01 | verification infrastructure |
| TS-04 | Exact admin permission/MFA implementation | security |
| TS-05 | Hosting provider/domain | deployment |
| TS-06 | S3-compatible storage provider | file architecture |
| TS-07 | Redis availability in pilot/production | queue/cache |
| TS-08 | Email/notification provider | notifications |
| TS-09 | Guest reporting final rule | route/auth/report model |
| TS-10 | Review eligibility final rule | P1 trust flow |
| TS-12 | Prohibited/restricted goods policy | moderation/category rules |
| TS-13 | Pasar renewal limit/frequency | lifecycle |
| TS-14 | Analytics/error-monitoring providers | observability/privacy |
| TS-15 | Exact CI/CD platform | deployment automation |
| TS-16 | Malware scanning solution availability | private evidence security |

These decisions should be made deliberately and recorded.

---

## 61. Recommended Next Document

After this Technical Specification is reviewed and accepted:

```text
DECISION_LOG.md
```

should be created **before or together with** the final implementation plan so unresolved P0 decisions are visible.

Then:

```text
IMPLEMENTATION_PLAN.md
```

can translate the architecture into:

- phases;
- epics;
- tasks;
- dependencies;
- release gates;
- test requirements;
- implementation order.

The implementation plan must not quietly resolve any open technical/product decision listed above.

---

## 62. Engineering Handoff Status

At this point the documentation chain becomes:

```text
AGENTS.md
    ↓
PRD.md
    ↓
DATABASE.md
    ↓
DESIGN_SYSTEM.md
    ↓
USER_FLOW.md
    ↓
TECHNICAL_SPEC.md
    ↓
DECISION_LOG.md
    ↓
IMPLEMENTATION_PLAN.md
    ↓
Laravel project bootstrap
    ↓
implementation
    ↓
testing / UAT
    ↓
staging
    ↓
production
```

This sequence is intended to reduce scope drift and prevent vibe-coding assumptions from becoming production behavior.
