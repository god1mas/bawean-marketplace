# Bawean Marketplace — Implementation Plan

**Version:** 1.0  
**Baseline date:** 5 September 2026  
**Last synchronized:** 9 September 2026 — Phase 8 implementation validated and closed
**Repository status:** Execution plan for development  
**Primary references:** `AGENTS.md`, `PRD.md`, `DATABASE.md`, `DESIGN_SYSTEM.md`, `USER_FLOW.md`, `TECHNICAL_SPEC.md`, `DECISION_LOG.md`

> **Purpose:** File ini menerjemahkan seluruh baseline produk dan engineering menjadi urutan implementasi yang dapat dikerjakan oleh developer/coding agent tanpa mengarang requirement.
>
> **Rule:** Jika task menyentuh keputusan yang masih `PENDING` di `DECISION_LOG.md`, task tersebut harus diberi status `BLOCKED` atau hanya membangun struktur fleksibel tanpa mengunci behavior final.
>
> **Scope:** Bawean Marketplace v1 adalah web marketplace lokal yang production-oriented, bukan mockup. Fokus utama adalah discovery, trust, seller workflow, merchant verification, reporting/moderation, WhatsApp contact, mobile-first UX, dan operasi admin.

---

# 1. Execution Principles

## 1.1 Work in vertical slices

Jangan membangun seluruh database dulu lalu seluruh frontend belakangan.

Prefer:

```text
migration
→ model
→ enum
→ request validation
→ policy
→ service/domain rule
→ controller
→ Blade UI
→ test
→ acceptance check
```

Satu vertical slice harus cukup lengkap untuk diverifikasi.

---

## 1.2 P0 before P1

Priority:

```text
P0 = release-critical
P1 = same-release only after P0 stable
P2 = future candidate
```

Do not implement P1 reviews/favorites sophistication before P0 auth/catalog/listing/report/admin paths are stable.

---

## 1.3 No hidden scope expansion

Do not add:

- checkout;
- cart;
- payment gateway;
- wallet;
- escrow;
- internal chat;
- native mobile app;
- AI recommendation;
- automatic paid ranking.

---

## 1.4 Product decisions before irreversible implementation

Examples of decisions that still require deliberate handling:

```text
Prohibited/restricted goods
Official operator / SLA
Hosting / domain
Production storage provider
OTP provider
Admin MFA implementation
CI/CD provider
```

The following formerly blocking decisions are now locked in `DECISION_LOG.md`:

```text
Laravel 13.x
PHP 8.4.x
Node.js 24 LTS + npm + Vite
MySQL 8.4 LTS
phone + password account identity
hybrid guest reporting
seller-level review eligibility model
separate product lifecycle/moderation states
Pasar renewal timing
```

Architecture may remain flexible, but migration/business rule must not freeze an unapproved assumption.

---

# 2. Status Labels

| Status | Meaning |
| --- | --- |
| `READY` | Can be implemented now from locked baseline. |
| `READY-CONFIGURABLE` | Can be implemented now if unresolved values remain config-driven. |
| `BLOCKED` | Needs Product Owner / technical decision first. |
| `DEFERRED` | Explicitly outside current phase or v1 scope. |
| `DONE` | Implemented, tested, and acceptance evidence exists. |

---

# 2A. Synchronization Result

This plan is synchronized with the latest `DECISION_LOG.md`.

Newly unblocked implementation areas:

```text
Phase 0 runtime bootstrap
Phase 1 phone + password auth structure
Phase 3 products status schema
Phase 5 Pasar renewal
Phase 8 report access behavior
Phase 10 review/rating model
```

Still blocked only where a genuinely open decision remains:

```text
prohibited/restricted goods policy
official operator / verification SLA
production hosting/domain/storage provider
OTP vendor integration
admin MFA implementation
CI/CD provider selection
```

These remaining decisions do not block repository bootstrap or the first core vertical slices.

---

# 2B. Current Delivery Progress

Phase 8 delivery is **DONE** for the approved reporting and report-linked temporary product moderation scope. Phases 6 and 7 remain closed.

Phase 7 includes:

- merchant application with private supporting evidence;
- seller correction and resubmission after a revision request;
- authorized admin queue, evidence access, review claim, approval, revision, and rejection;
- canonical request/seller state synchronization, append-oriented audit records, and concurrency protection;
- verified-merchant integration with UMKM product creation and publishing.

Phase 6 includes:

- public WhatsApp contact and contact-click tracking;
- favorites;
- seller-level review eligibility, reviews, and reputation aggregates;
- guest high-risk and authenticated reporting, initial status history, and Laporan Saya;
- canonical category master-data seeding required by the seller product form.

Phase 8 delivered report administration and the narrowly defined report-linked temporary product suspension/restoration workflow. General independent product moderation and the operational `/admin` dashboard remain Phase 9. Open production decisions in `DECISION_LOG.md` remain open, including admin MFA, production hosting/domain/storage, operator/SLA, final legal and prohibited-goods policies, production OTP provider, CI/CD, and monitoring/analytics.

---

# 3. Delivery Strategy

Recommended delivery sequence:

```text
Phase 0  Foundation
Phase 1  Identity & Access
Phase 2  Design System & Shared UI
Phase 3  Seller Profile & Core Catalog
Phase 4  Public Marketplace
Phase 5  Seller Workspace & Pasar Listing
Phase 6  WhatsApp Contact
Phase 7  Merchant Verification
Phase 8  Reporting & Moderation
Phase 9  Admin Operations
Phase 10 P1 Engagement
Phase 11 PWA / SEO / Accessibility / Performance
Phase 12 Seed Content & Demo Readiness
Phase 13 Security / QA / Release
Phase 14 Staging / Pilot / Production
```

---

# 4. Phase 0 — Project Foundation

**Goal:** repository, runtime, environments, quality gates, and skeleton architecture exist before feature coding.

## 4.1 Repository baseline

**Status:** `READY`

Tasks:

- initialize Laravel project;
- commit `AGENTS.md`;
- create `docs/` folder;
- add:
  - `PRD.md`
  - `DATABASE.md`
  - `DESIGN_SYSTEM.md`
  - `USER_FLOW.md`
  - `TECHNICAL_SPEC.md`
  - `DECISION_LOG.md`
  - `IMPLEMENTATION_PLAN.md`
- configure `.gitignore`;
- create `.env.example`;
- create `README.md`;
- document local setup;
- establish coding conventions.

Exit criteria:

- clean clone can be installed;
- docs exist in repo;
- no secrets committed.

---

## 4.2 Runtime selection

**Status:** `READY`

Locked baseline:

```text
Laravel 13.x (^13.0)
PHP 8.4.x
Node.js 24 LTS
npm
Vite
MySQL 8.4 LTS
```

Tasks:

- pin PHP/runtime version;
- pin Laravel dependency;
- configure Node/npm/Vite build;
- use MySQL 8.4 for normal local development;
- record versions in README;
- update CI and deployment runtime.

Exit criteria:

- application boots on the locked runtime;
- frontend build succeeds;
- database connection uses MySQL 8.4 baseline.

---

## 4.3 Environment structure

**Status:** `READY-CONFIGURABLE`

Create:

```text
local
staging
production
```

Tasks:

- environment-specific config;
- `.env.example`;
- safe defaults;
- no production secrets in repository;
- staging separate from production database/storage.

---

## 4.3A Initial queue/cache baseline

**Status:** `READY`

Locked initial baseline:

```text
QUEUE_CONNECTION=database
CACHE_STORE=database
```

Redis is not required for bootstrap or pilot.

Tasks:

- create queue tables;
- create cache table if required by framework setup;
- verify queued job execution locally;
- keep implementation compatible with later Redis adoption.

---

## 4.4 CI baseline

**Status:** `READY-CONFIGURABLE`

Provider may remain undecided.

Required pipeline stages:

```text
install
→ lint/format
→ tests
→ static analysis
→ frontend build
→ artifact/deploy readiness
```

Do not auto-deploy production until deployment policy is approved.

---

## 4.5 Application skeleton

**Status:** `READY`

Create domain-oriented folders:

```text
app/
├── Enums/
├── Http/
├── Models/
├── Policies/
├── Services/
│   ├── Identity/
│   ├── Catalog/
│   ├── Merchant/
│   ├── TrustSafety/
│   └── Engagement/
└── Support/
```

Do not install modular monolith packages unless actually necessary.

---

## 4.6 Logging baseline

**Status:** `READY`

Tasks:

- structured Laravel logging;
- environment-aware log levels;
- ensure no password/token/private evidence in logs;
- error reference id strategy where useful.

---

# 5. Phase 1 — Identity & Access

**Goal:** secure member authentication and account state.

## 5.1 `users` migration

**Status:** `READY`

Implement according to `DATABASE.md`.

Minimum:

- id;
- name;
- email nullable unique;
- phone nullable unique;
- password;
- role;
- status;
- verified timestamps;
- last login;
- remember token;
- timestamps;
- soft delete.

Primary identity is locked by DEC-P01: WhatsApp-capable mobile phone number +
password, with optional email. The OTP/phone-verification provider remains
pending and configurable.

---

## 5.2 User model

**Status:** `READY`

Tasks:

- casts;
- hidden fields;
- soft delete;
- relationships;
- status enum;
- role enum/capability helper.

---

## 5.3 Registration flow

**Status:** `READY`

Locked account baseline:

```text
primary identifier = WhatsApp-capable mobile phone number
credential = password
email = optional
```

Registration fields:

- name;
- mobile phone;
- optional email;
- password;
- district;
- village;
- policy consent.

Tasks:

- normalize phone to E.164;
- enforce uniqueness;
- persist consent;
- keep phone-verification provider behind replaceable service boundary.

Phone ownership verification is required before identity-sensitive actions, but the exact OTP vendor remains configurable.

Tests:

- duplicate phone/email;
- invalid normalized phone;
- consent timestamp;
- session behavior.

---

## 5.4 Login/logout

**Status:** `READY`

Requirements:

- session rotation after login;
- safe credential error;
- logout invalidates session;
- suspended/blocked user behavior.

---

## 5.5 Password recovery

**Status:** `READY-CONFIGURABLE`

Primary recovery identity is now the verified mobile phone.

Tasks:

- build provider-agnostic recovery flow;
- use expiring one-time recovery token/code;
- rate limit requests;
- avoid account-enumeration leaks;
- keep OTP/notification provider replaceable.

Production provider selection remains open, but it no longer blocks the application structure.

---

## 5.6 Account profile

**Status:** `READY-CONFIGURABLE`

Tasks:

- update name/public basics;
- update contact;
- sensitive-change confirmation;
- audit if required.

Phone re-verification is required for sensitive phone changes. The OTP provider remains configurable; optional email changes follow their own verification rule if enabled.

---

## 5.7 Authorization baseline

**Status:** `READY`

Implement:

- account status middleware;
- admin access gate;
- member capability helpers;
- server-side policy infrastructure.

Acceptance:

- inactive account cannot perform protected actions;
- role changes cannot be client-controlled.

---

# 6. Phase 2 — Design System & Shared UI

**Goal:** lock visual implementation before many pages diverge.

## 6.1 Tailwind token mapping

**Status:** `READY`

Map:

```text
primary-800 #145A3B
primary-700 #176B46
primary-600 #1F7A50
primary-100 #DDF3E7
primary-50  #F0F9F4
teal-700    #0F6B72
gold-600    #B7791F
ink         #17211D
muted       #5F6B66
border      #D9E2DD
surface     #F6F8F7
danger      #B42318
```

No ad-hoc palette drift.

---

## 6.2 Typography

**Status:** `READY`

Implement:

- Plus Jakarta Sans;
- Inter/system fallback;
- documented size/line-height scale;
- tabular numeral utility for prices.

---

## 6.3 Shared Blade components

**Status:** `READY`

Build:

```text
AppHeader
Search
CategoryChip
ProductCard
MarketRow
TrustBlock
PrimaryButton
SecondaryButton
ReportAction
FormField
StatusBadge
Modal
BottomSheet
Toast
Pagination
EmptyState
ErrorState
Skeleton
```

Each component must include relevant states.

---

## 6.4 Responsive shell

**Status:** `READY`

Breakpoints:

```text
360–639
640–767
768–1023
1024–1279
>=1280
```

Rules:

- mobile baseline;
- bottom nav below 768;
- max 1200px container;
- no horizontal overflow.

---

## 6.5 Accessibility baseline

**Status:** `READY`

Build into components:

- focus ring;
- keyboard controls;
- aria labels;
- form label/error association;
- modal focus trap;
- Escape behavior;
- reduced motion.

---

# 7. Phase 3 — Seller Profile & Core Catalog Data

**Goal:** create core persistence before public listing pages.

## 7.1 `seller_profiles`

**Status:** `READY`

Migration/model:

- one profile per user;
- display name;
- slug;
- seller type;
- public WhatsApp;
- district/village;
- optional safe address;
- verification status;
- rating cache;
- timestamps;
- soft delete.

---

## 7.2 `categories`

**Status:** `READY`

Migration/model:

- parent;
- name;
- slug;
- marketplace scope;
- Lucide icon key;
- sort order;
- active flag.

---

## 7.3 Category policy behavior

**Status:** `READY-CONFIGURABLE`

Can implement generic:

- active/inactive;
- marketplace scope;
- parent hierarchy.

Risk review fields remain dependent on `DEC-P04` prohibited/restricted goods policy. Product lifecycle/moderation status modeling is already resolved.

---

## 7.4 `products`

**Status:** `READY`

Schema can now be finalized.

Implement columns:

- owner;
- category;
- listing space;
- title;
- slug;
- description;
- price;
- condition;
- stock;
- unit;
- location;
- fulfillment;
- timestamps;
- expiry;
- featured;
- view count;
- soft delete.

Locked state model:

Commercial lifecycle:

```text
draft
active
out_of_stock
sold
expired
archived
```

Moderation state:

```text
none
pending_review
revision_required
suspended
rejected
```

Public discoverability requires both a publishable commercial state and an allowed moderation state.

---

## 7.5 `product_images`

**Status:** `READY`

Implement:

- product FK;
- disk;
- path;
- alt text;
- primary flag;
- sort order.

---

## 7.6 Core relationships

**Status:** `READY`

Add and test Eloquent relationships.

---

## 7.7 Database indexes

**Status:** `READY`

Implement indexes from `DATABASE.md`.

---

# 8. Phase 4 — Public Marketplace

**Goal:** buyers can discover and inspect products.

## 8.1 Homepage

**Status:** `READY`

Sections:

- compact hero;
- dominant search;
- categories;
- UMKM products;
- latest Pasar products;
- trust/safety strip;
- seller CTA.

Mobile:

- 2-column UMKM grid;
- bottom nav.

Desktop:

- max 4 columns.

---

## 8.2 Katalog UMKM

**Status:** `READY`

Query:

```text
status=active
listing_space=umkm
seller verified
deleted_at IS NULL
```

Display:

- photo;
- name;
- price;
- location;
- rating/reputation;
- verification state.

---

## 8.3 Pasar Bawean

**Status:** `READY`

Query:

```text
status=active
listing_space=pasar
expires_at > now
deleted_at IS NULL
```

UI:

- vertical list;
- condition;
- location;
- posting/update time;
- reputation;
- price.

---

## 8.4 Search

**Status:** `READY`

Implement database search:

- title;
- description;
- seller where feasible;
- category.

Support:

- empty query → browse;
- safe special characters;
- indexed query path.

---

## 8.5 Filters

**Status:** `READY`

Filters:

- category;
- listing space;
- district;
- village;
- price range;
- condition;
- verified seller;
- COD;
- pickup;
- delivery.

Mobile:

- common chips;
- complex filters in bottom sheet.

---

## 8.6 Sorting

**Status:** `READY`

Required:

- latest;
- price low → high;
- price high → low;
- relevance.

---

## 8.7 Product detail

**Status:** `READY`

Show:

- gallery;
- title;
- price;
- condition;
- stock;
- description;
- location;
- fulfillment;
- seller trust block;
- rating/reputation;
- reporting access;
- WhatsApp CTA.

---

## 8.8 Seller profile

**Status:** `READY`

Show only public-safe data:

- display name;
- type;
- badge;
- district/village;
- account age where available;
- rating;
- active products;
- last activity where appropriate.

Do not expose login phone/private address.

---

## 8.9 Public states

**Status:** `READY`

Implement:

- loading;
- empty;
- no-result;
- error;
- unavailable;
- sold;
- out-of-stock.

---

# 9. Phase 5 — Seller Workspace & Pasar Listing

**Goal:** personal seller can create and manage real listings.

## 9.1 Seller activation

**Status:** `READY`

Flow:

```text
member
→ create seller_profile
→ seller_type=personal
```

No second account.

Activation requires explicit seller-policy acceptance. Persist it separately
as server-controlled `seller_policy_accepted_at` and `seller_policy_version`;
do not reuse registration `users.consent_at`. Development copy/version remains
explicitly non-final until DEC-P09 is resolved.

---

## 9.2 Seller dashboard

**Status:** `READY`

Show:

- listing counts;
- required actions;
- expiry warning;
- moderation notice;
- recent products.

No decorative chart requirement.

---

## 9.3 Listing draft

**Status:** `READY`

Requirements:

- mobile-first form;
- single-page create/edit form;
- explicit save draft and explicit publish actions;
- server-side validation;
- validation persistence;
- upload failure must not clear other fields.

---

## 9.4 Product creation form

**Status:** `READY`

Use a single-page, mobile-first create/edit form. Select marketplace space
before category. Draft and publish remain separate explicit actions.

---

## 9.5 Product image upload

**Status:** `READY`

Requirements:

- 1–6 images;
- cover required;
- max 5MB/file;
- real MIME/signature validation;
- randomized filename;
- image re-encode;
- private/public storage decision based on file type;
- progress/retry.

---

## 9.6 Publish normal Pasar listing

**Status:** `READY`

Business rule:

```text
validate
→ active
→ published_at=now
→ expires_at=now+30 days
```

Risk-category branch is configurable and may be blocked pending policy decisions.

---

## 9.7 Edit listing

**Status:** `READY`

Protected by ProductPolicy.

---

## 9.8 Mark sold

**Status:** `READY`

Expected:

- status update;
- removed from default active search;
- direct detail shows sold;
- contact CTA disabled/warned.

---

## 9.9 Stock update

**Status:** `READY`

Support:

- active;
- out_of_stock;
- restore active where valid.

---

## 9.10 Archive

**Status:** `READY`

Archive hides without hard deleting.

---

## 9.11 Pasar expiry scheduler

**Status:** `READY`

Command:

```text
products:expire-pasar
```

Schedule:

```text
00:15 Asia/Jakarta daily
```

---

## 9.12 Expiry reminder

**Status:** `READY-CONFIGURABLE`

Command:

```text
products:expiry-reminder
```

Notification provider can be swapped later.

---

## 9.13 Renewal

**Status:** `READY`

Locked rule:

Renewal is allowed when:

```text
listing is expired
OR
listing is within final 3 days before expiry
```

Normal renewal:

```text
renewed_at = now
expires_at = now + 30 days
status = active where otherwise eligible
```

No lifetime renewal-count limit in v1.

Cannot renew directly when:

- moderation is pending/revision/suspended/rejected;
- product is sold;
- product is archived.

Risk categories may still require re-review according to the future prohibited/restricted goods policy.

---

# 10. Phase 6 — WhatsApp Contact

**Goal:** guest can move from product intent to seller contact safely.

## 10.1 Public contact endpoint

**Status:** `READY`

```text
POST /produk/{product}/contact
```

Responsibilities:

- validate product contactability;
- rate limit;
- identify source;
- create `contact_click`;
- `user_id` nullable;
- build WhatsApp URL.

---

## 10.2 WhatsApp builder

**Status:** `READY`

Message context:

- product name;
- listing reference;
- product URL.

Do not persist chat content.

---

## 10.3 Anti-scraping/basic abuse

**Status:** `READY-CONFIGURABLE`

Implement:

- server-side redirect;
- rate limiting;
- do not expose seller number in list HTML.

Exact thresholds remain config.

---

## 10.4 Acceptance

Must pass:

- AT-02 guest contact;
- event stored;
- no conversation stored.

---

# 11. Phase 7 — Merchant Verification

**Goal:** personal seller can apply and admin can manually verify.

**Status:** `DONE` — closed after Phase 7.10 full regression, migration lifecycle, formatting, build, route, security, and integration audits.

## 11.1 `verification_requests`

**Status:** `DONE` for Phase 7.1 foundation

Schema, canonical lifecycle enum, relationships, and one-active-request
constraint follow DEC-026 through DEC-028.

---

## 11.2 Merchant application UI

**Status:** `DONE` for initial submission

Can implement generic business profile fields:

- business name;
- category;
- description;
- district/village;
- service area;
- contact.

Submission requires at least one supporting business evidence. NIB and KTP are
not mandatory. Review and decision actions are implemented in Sections 11.4–11.6.

---

## 11.3 Private document upload

**Status:** `DONE` for seller-owned evidence

Implement private storage abstraction.

Do not expose permanent public URL.

---

## 11.4 Verification queue

**Status:** `DONE` for admin queue and review detail

Admin sees:

- pending;
- reviewing;
- approved;
- rejected;
- revision state if retained.

The queue uses server-side status filtering and pagination. Active admins can
open request details and retrieve evidence only through the authorized private
download route; evidence storage paths are never rendered.

---

## 11.5 Approval workflow

**Status:** `DONE` for claim and atomic approval

Atomic transaction:

```text
verification request approved
seller_type=merchant
verification_status=verified
verified_by
verified_at
moderation/audit record
```

Starting review performs `pending -> reviewing` under a row lock and preserves
the first authenticated reviewer. Approval is restricted to that reviewer,
requires explicit confirmation and an audit note, then changes the request,
seller verification fields, and moderation action in one transaction.

---

## 11.6 Rejection/revision

**Status:** `DONE`

Implemented using the locked DEC-027 transitions: the recorded reviewer may
move a reviewing request to `revision_required` or `rejected` with an explicit
reason and append-only moderation action. A revision keeps the same active
request; its owner may correct application data, add or remove authorized
private evidence, and explicitly resubmit it to `pending` when at least one
valid evidence remains. Rejection is terminal for the v1 flow and exposes no
reapplication action. Seller type and verification metadata remain unchanged
until atomic approval.

---

## 11.7 UMKM publish permission

**Status:** `DONE` for verified-merchant integration

`MerchantPublishingService` enforces eligibility.

Pending, reviewing, revision-required, and rejected applicants remain unable to
create or publish UMKM listings. Listing space cannot be changed through product
update. A successfully approved merchant may publish only after the existing
product, category, image, and authorization rules also pass.

---

## 11.8 Merchant verification integration audit

**Status:** `DONE` for Phase 7.9

The canonical state machine, seller-profile synchronization, one-active-request
constraint, reviewer ownership, private evidence lifecycle, privileged payload
boundaries, and create/update/publish UMKM integration were audited together.
Concrete consistency checks are enforced at initial submission and review claim;
approval replay remains restricted to the recorded reviewer. This audit does not
close Phase 7 or introduce Phase 7.10 work.

---

# 12. Phase 8 — Reporting & Moderation

**Goal:** risk can be reported, prioritized, and audited.

**Status:** `DONE` — closed on 9 September 2026 after security, privacy, concurrency, migration, full regression, formatting, build, route, responsive-structure, accessibility, and documentation audits.

Locked boundaries:

- a submitted report never automatically moderates its target;
- report and target-moderation decisions remain separate;
- report-linked actions are limited to no action, temporary product suspension, and eligible restoration;
- general independent product moderation and `/admin` dashboard remain Phase 9;
- product and seller are supported report targets; review reporting is deferred;
- guest reporters receive a report number without a public lookup endpoint;
- no public SLA promise or persisted IP fingerprinting is introduced in Phase 8.

## 12.1 Report workflow foundation and state-machine hardening

**Status:** `COMPLETE` — implemented and validated on 8 September 2026.

Preserve the canonical statuses and only these v1 transitions:

```text
pending -> reviewing
reviewing -> resolved
reviewing -> rejected
```

There is no reopen path. `resolved` means supported and/or handled; it may have no target action. `rejected` means dismissed as unsupported, insufficient, irrelevant, or otherwise not actionable. Keep initial history append-only and preserve the exactly-one-target invariant for product/seller reports.

Implemented foundation: the status enum owns the canonical transition map and terminal-state semantics; `ReportWorkflowService` provides the transaction- and row-lock-protected reviewer claim used by the future admin flow. The first active admin is preserved, same-reviewer replay is idempotent, competing claims are rejected, and the claim appends one status history plus one moderation audit record atomically. Report state/target consistency and append-only history are enforced at the domain model boundary. Resolve/reject commands and their UI remain Phase 8.4.

---

## 12.2 Private report evidence

**Status:** `COMPLETE` — implemented and validated on 8 September 2026.

Add a dedicated `report_evidences` table/model without rewriting the existing reports migration. Allow zero to three private evidence files, including for existing reports. Reuse secure upload/storage conventions: validated MIME and size, server-generated paths, authorized access only, rollback cleanup, and no public storage URL. The older single `reports.evidence_path` column is not used for new evidence persistence.

---

## 12.3 Admin report queue, detail, and reviewer claim

**Status:** `COMPLETE` — implemented and validated on 8 September 2026.

Add `/admin/laporan` queue/detail routes under `auth`, `auth.active`, and `can:access-admin`. Support server-side status, priority, reason, target, and age sorting/filtering with pagination. The first active admin claiming a pending report becomes `assigned_admin_id`; use a transaction and row lock and forbid silent takeover. Evidence is loaded only on an authorized detail request.

---

## 12.4 Resolve and reject workflow

**Status:** `COMPLETE` — implemented and validated on 8 September 2026.

Only the assigned reviewer may resolve or reject a reviewing report. Require an explicit reason/resolution, confirmation, transaction, row lock, appended status history, and moderation audit. Replay must reject safely or remain idempotent without duplicate history/audit. Internal admin notes never become reporter- or seller-visible copy.

---

## 12.5 Report-linked temporary product suspension and restoration

**Status:** `COMPLETE` — implemented and validated on 9 September 2026.

Support only no target action, temporary product suspension, and restoration of an eligible product. Keep report resolution and target moderation as separate domain actions, even when committed in one transaction. Do not add permanent product rejection, punitive archive, account ban, seller suspension, or policy-specific enforcement. Those remain outside Phase 8.

Report-linked suspension reuses `products.moderation_status=suspended` and append-only `moderation_actions`. Each report may create one suspension/restoration pair; restoration clears the canonical moderation state only after no other active report-linked suspension remains, and never changes the commercial lifecycle state.

---

## 12.6 Reporter and seller-facing status/moderation presentation

**Status:** `COMPLETE` — implemented and validated on 9 September 2026.

Authenticated reporters continue to use `Laporan Saya`; guests receive only the submission confirmation and report number. A seller affected by report-linked product suspension receives a concise actionable reason stored/presented separately from internal notes and all reporter data. Reporter identity/contact must never be exposed to the reported seller.

---

## 12.7 Minimal admin navigation integration

**Status:** `COMPLETE` — implemented and validated on 9 September 2026.

Add a restrained reports entry beside the existing merchant-verification admin entry. Do not create the general `/admin` dashboard in Phase 8.

---

## 12.8 Security, privacy, and concurrency audit

**Status:** `COMPLETE` — audited and hardened on 9 September 2026. Moderation actions are append-only at the model boundary, and restore writes final before/after metadata once.

Verify admin authorization, object access, payload boundaries, private evidence, CSRF, IDOR, replay/idempotency, conflicting decisions, and atomic report/target updates. Do not persist IP fingerprints or replace the current CAPTCHA/rate-limit foundation with a production provider merely for this phase.

---

## 12.9 Responsive, accessibility, and manual QA

**Status:** `COMPLETE` — structural responsive and accessibility audit completed on 9 September 2026; manual multi-browser verification remains a release-readiness activity.

Audit report/admin flows at 360, 768, and 1280 px, including keyboard operation, focus, labels/errors, touch targets, long evidence names/reasons, queue filters, confirmation, empty/error states, and private-data isolation. Queues may show age and urgent priority but no SLA promise or breach alert.

---

## 12.10 Full regression and Phase 8 closure

**Status:** `COMPLETE` — test-database migration lifecycle, 313-test full regression, Pint, Vite, route/security audit, and documentation synchronization passed on 9 September 2026.

Run migration lifecycle on the test database, full application regression, Pint, Vite build, route/security audit, documentation synchronization, and final Git scope check. Do not mark Phase 8 complete until all applicable gates pass.

---
# 13. Phase 9 — Admin Operations

**Goal:** platform is operable without direct DB edits.

## 13.0 Phase 9.0 — Scope and policy lock

**Status:** `COMPLETE` — Product Owner locked the Phase 9 account, seller,
product, appeal, merchant revocation, admin-tier, reason-taxonomy,
subject-message, audit, and out-of-scope decisions on 9 September 2026. See
`DEC-039` through `DEC-048`.

No application code, route, migration, or dependency change belongs to this
planning checkpoint.

---

## 13.1 Phase 9.1 — Admin permission tier, audit/schema foundation, and minimal dashboard

**Status:** `COMPLETE`

Introduce moderator/super-admin capability separation beneath the existing
`admin` authentication role, extend the append-only audit foundation for Phase 9
targets/reasons/messages/reversals, and provide a compact `/admin` operational
summary.

Dashboard queues may include open reports, merchant verification, products
needing moderation, suspended sellers, and suspended or blocked accounts. Each
number links to a filtered server-paginated queue. Do not add decorative charts
or SLA promises before operator/SLA decisions are locked. Phase 9.1 is not
started by this plan update.

---

## 13.2 Phase 9.2 — General product moderation

**Status:** `COMPLETE`

Implement independent product search/review and canonical transitions for
revision required, suspension, restoration, rejection, and admin reopen. Keep
commercial lifecycle separate. Adverse actions require a reason code, safe
seller-facing message, optional report source, internal note, row locking, and
append-only audit.

Seller cannot directly resubmit a rejected product, and archive must not be used
as punishment. General and report-linked suspension must coexist without an
unsafe restore.

---

## 13.3 Phase 9.3 — Seller moderation

**Status:** `COMPLETE`

Add the distinct seller operational state and manual suspend/restore workflow.
A suspended seller keeps buyer and private remediation access but cannot publish,
reactivate, renew, submit merchant verification, or expose seller products,
profile, or contact publicly. Enforce this through policy/query boundaries; do
not bulk-mutate product records.

---

## 13.4 Phase 9.4 — Account management

**Status:** `COMPLETE`

Provide server-paginated user search/history plus ordinary-member suspension and
restoration for moderators. Super-admin additionally handles block/unblock and
admin-account enforcement. Revoke sessions immediately and hide related public
seller content without hard delete or product mutation.

Self-enforcement, moderator-on-admin enforcement, role/admin-level payload
mutation, and removal of the last active super-admin must be rejected.

---

## 13.5 Phase 9.5 — Merchant revocation and enforcement hardening

**Status:** `COMPLETE`

Implement audited verification revocation to `unverified` while retaining
`seller_type=merchant`. Remove verified presentation and UMKM
publishing/visibility through canonical eligibility rules while retaining Pasar
capability where otherwise allowed.

Harden all Phase 9 transitions for concurrency, replay/idempotency, independent
enforcement sources, reversal linkage, and invariant-preserving transactions.

---

## 13.6 Phase 9.6 — Appeal

**Status:** `COMPLETE`

Implement one in-app appeal per moderation action using `pending`, `reviewing`,
`upheld`, and `overturned`. Use first-reviewer ownership and prefer a reviewer
different from the original enforcement actor when staffing permits. Appeal
must not reopen or reuse the Phase 8 report workflow.

---

## 13.7 Phase 9.7 — Restricted/prohibited-goods integration

**Status:** `COMPLETE`

Wire the locked technical reason codes into validation, moderation presentation,
and audit. Human review remains mandatory. Final legal definitions, escalation,
and public copy remain blocked by `DEC-P04`; do not invent them or make automatic
violation judgments.

---

## 13.8 Phase 9.8 — Security, privacy, responsive, and accessibility audit

**Status:** `COMPLETE`

Audit authorization, IDOR, actor integrity, CSRF, confirmation, session
revocation, concurrency, append-only history, privacy boundaries, seller-facing
messages, keyboard use, focus, touch targets, and 360/768/1280 px layouts.

---

## 13.9 Phase 9.9 — Migration lifecycle and full regression

**Status:** `COMPLETE`

Run migration fresh/rollback/migrate only on the verified test database, then run
the complete application suite, Pint, Vite, and route/security audit. Phase 1-8
critical behavior must remain intact.

---

## 13.10 Phase 9.10 — Documentation and closure

**Status:** `COMPLETE`

Synchronize database, flow, technical, decision, and implementation documents
with the validated implementation and record remaining production blockers.
Close Phase 9 only after all applicable quality gates pass and there are no open
S0/S1 defects.

Admin MFA provider, final legal prohibited/restricted-goods copy, and SLA/operator
details remain separate production decisions and must not be silently invented.

**PHASE 9 — CLOSED**

Closure validation: the canonical test database migration lifecycle passed;
331 tests with 3057 assertions passed; Pint and the production Vite build
passed; and 89 routes were audited. Merchant reapplication after a canonical
revocation follows DEC-050. Final legal prohibited/restricted-goods definitions,
admin MFA, and operator/SLA decisions remain production blockers rather than
Phase 9 implementation scope.

---

# 14. Phase 10 — Final Product Integration & Manual E2E QA

**Goal:** validate the implemented application as one integrated product before
additional feature or production-readiness work. See DEC-051 and
`docs/QA_PLAN.md`.

## 14.0 Phase 10.0–10.0A — QA plan and scope reconciliation

**Status:** `COMPLETE`

The role-based 100-case QA matrix is prepared and the historical Phase 10 label
is reconciled. Missing v1 requirements and production blockers remain explicit;
they are not treated as implemented or silently waived.

### Phase 10.0B — Railway staging deployment preparation

**Status:** `COMPLETE` (configuration prepared; deployment not executed)

The Railpack, MySQL, persistent storage, scheduler, environment, migration, and
rollback runbook is documented in `docs/STAGING_DEPLOYMENT.md`. Phase 10.1 starts
only after its staging smoke gate has been executed successfully.

## 14.1 Phase 10.1–10.10 — Manual QA execution and closure

**Status:** `READY`

Execute guest, buyer, personal seller, merchant, moderator/super-admin,
moderation/appeal, responsive/accessibility, integration-fix, final regression,
and closure stages in the order defined by `docs/QA_PLAN.md`. Missing features
require separate scope authorization.

## Historical P1 Engagement disposition

The entries below retain their historical planning record but are not Phase 10
execution scope under DEC-051. Favorites and reviews were delivered earlier;
remaining items require explicit future scheduling.

### Historical: Favorites

**Status:** `COMPLETE` (delivered before Phase 10 scope reconciliation)

Migration:

```text
unique(user_id, product_id)
```

UI:

- save/remove;
- sync state;
- inactive listing visibly labeled.

---

### Historical: Reviews / rating

**Status:** `COMPLETE` (delivered before Phase 10 scope reconciliation)

Locked model:

Eligibility:

```text
authenticated user
AND qualifying recorded contact_click
AND at least 24 hours elapsed
```

Uniqueness:

```text
one active review per reviewer + seller
```

Behavior:

- rating 1–5;
- seller-level aggregate reputation;
- optional product context from the qualifying interaction;
- later eligible interaction may update the existing reviewer/seller review;
- moderation remains available.

---

### Historical: Rating recalculation

**Status:** `DEFERRED` (future scheduling required)

Command:

```text
ratings:recalculate
```

---

### Historical: Basic seller analytics

**Status:** `DEFERRED` (future scheduling required)

Aggregate only:

- views;
- WhatsApp clicks;
- favorites.

Do not reveal visitor identity.

---

# 15. Phase 11 — PWA, SEO, Accessibility, Performance

## 15.1 PWA manifest

**Status:** `READY`

Need final brand assets before visual polish.

---

## 15.2 Service worker

**Status:** `READY`

Cache only public/app-shell-safe resources.

No silent offline queue for sensitive writes.

---

## 15.3 Offline states

**Status:** `READY`

Explain connection requirements.

---

## 15.4 SEO metadata

**Status:** `READY`

For public product/store pages:

- title;
- description;
- canonical;
- OG;
- structured data.

---

## 15.5 Sitemap

**Status:** `READY`

Only active public listings.

---

## 15.6 Noindex

**Status:** `READY`

For:

- account;
- seller dashboard;
- admin.

---

## 15.7 Accessibility audit

**Status:** `READY`

Check:

- WCAG 2.2 AA;
- keyboard;
- focus;
- labels;
- modal;
- screen reader smoke test;
- zoom 200%.

---

## 15.8 Performance optimization

**Status:** `READY`

Targets:

```text
LCP p75 <= 2.5s
browse/search p95 <= 800ms
initial JS <= 200KB gzip
```

Tasks:

- image optimization;
- lazy loading;
- eager loading;
- N+1 review;
- pagination;
- query indexing;
- bundle review.

---

# 16. Phase 12 — Seed Content & Demo Readiness

## 16.1 Seeders

**Status:** `READY-PARTIAL`

Create:

```text
AdminSeeder
CategorySeeder
DemoSellerSeeder
DemoProductSeeder
PolicySeeder
```

`PolicySeeder` final prohibited goods depends on `DEC-P04`.

---

## 16.2 Demo products

**Status:** `READY`

Minimum release/demo expectation:

- 20 quality listings;
- at least 5 categories;
- Sangkapura and Tambak;
- UMKM + Pasar;
- at least 6 used listings with clear condition.

Use legitimate/demo-marked data.

---

## 16.3 Demo merchant profiles

**Status:** `READY`

Minimum 5 complete merchant profiles.

Badge only if verification flow has actually been simulated/completed.

---

## 16.4 Admin demo scenarios

**Status:** `READY`

Prepare:

- verification requests;
- reports;
- revision case;
- appeal if implemented.

---

# 17. Phase 13 — Security, QA, Release

## 17.1 Security hardening

**Status:** `READY`

Verify:

- HTTPS config;
- secure cookies;
- CSRF;
- session rotation;
- policy/gate;
- output escaping;
- signed URLs;
- rate limiting;
- upload hardening;
- clickjacking;
- CSP rollout.

---

## 17.2 Admin MFA

**Status:** `BLOCKED-PARTIAL`

MFA required before public launch.

Exact method remains open.

---

## 17.3 Unit test suite

**Status:** `READY`

Cover:

- policy;
- state transitions;
- validation;
- report priority;
- WhatsApp builder;
- review eligibility after decision.

---

## 17.4 Feature test suite

**Status:** `READY`

Cover:

- auth;
- seller activation;
- listing CRUD;
- search/filter;
- WhatsApp;
- verification;
- reporting;
- admin actions;
- expiry scheduler;
- private file access.

---

## 17.5 Security tests

**Status:** `READY`

Must include:

- IDOR;
- upload spoofing;
- brute force/rate limit;
- XSS;
- CSRF;
- privilege escalation;
- signed URL expiry.

---

## 17.6 Acceptance tests

**Status:** `READY`

Map AT-01 through AT-15.

No release until all P0 applicable tests pass.

---

## 17.7 Severity gate

**Status:** `READY`

```text
S0 → no-go
S1 → no-go unless safely disabled + explicit approval
S2 → workaround + owner + scheduled fix
S3 → backlog
```

---

# 18. Phase 14 — Staging, Pilot, Production

## 18.1 Staging

**Status:** `READY-CONFIGURABLE`

Deploy production-like environment.

Run:

- migrations;
- seed;
- UAT;
- backup restore;
- upload validation;
- scheduler;
- queue;
- SEO metadata;
- PWA behavior.

---

## 18.2 Restore drill

**Status:** `READY`

AT-15 must pass.

---

## 18.3 Internal rollout

**Status:** `READY`

Audience:

- product team;
- operator;
- QA/admin.

Exit:

- critical flows pass;
- seed/demo ready.

---

## 18.4 Closed pilot

**Status:** `BLOCKED-PARTIAL`

Need official operator/SLA decisions before operational rollout.

Target baseline:

- 5–10 merchants;
- 20–30 invited users.

Exit:

- no S0/S1;
- report operations manageable;
- verification flow works;
- feedback addressed.

---

## 18.5 Bawean beta

**Status:** `BLOCKED-PARTIAL`

Requires:

- legal copy;
- prohibited goods policy;
- operator;
- security controls;
- production auth method.

---

## 18.6 Public v1

**Status:** `BLOCKED`

Requires all release gates.

---

# 19. Dependency Map

```text
Foundation
  ↓
Identity
  ↓
Seller Profile
  ↓
Catalog Data
  ↓
Public Marketplace
  ↓
Seller Listing
  ↓
WhatsApp
  ↓
Merchant Verification
  ↓
Reporting/Moderation
  ↓
Admin
  ↓
P1 Engagement
  ↓
PWA/SEO/Perf
  ↓
Security/QA
  ↓
Staging
  ↓
Pilot
  ↓
Production
```

Parallel-safe work:

```text
Design System components
can run in parallel with
database foundation

Public catalog frontend
can run in parallel with
seller workflow backend
after core models stabilize

SEO/PWA shell
can start before
all business modules finish
```

Avoid parallel work that depends on the remaining unresolved policy/provider decisions, especially prohibited-goods rules, verification SLA/operator, and production infrastructure.

---

# 20. Blocking Decisions Matrix

| Decision | Status | Blocks |
| --- | --- | --- |
| Laravel 13 / PHP 8.4 | `RESOLVED` | nothing |
| Node 24 + npm + Vite | `RESOLVED` | nothing |
| MySQL 8.4 LTS | `RESOLVED` | nothing |
| Phone + password identity | `RESOLVED` | nothing; OTP vendor remains configurable |
| Guest reporting | `RESOLVED` | nothing |
| Review eligibility | `RESOLVED` | nothing |
| Product status model | `RESOLVED` | nothing |
| Pasar renewal policy | `RESOLVED` | nothing |
| Merchant evidence minimum | `RESOLVED` by DEC-026 | nothing; SLA/operator remains open |
| Prohibited goods policy | `OPEN` | risk categories/report policy |
| Operator/SLA | `OPEN` | pilot operations |
| Admin MFA method | `OPEN` | public launch |
| Hosting/domain | `OPEN` | staging/production |
| Storage provider | `OPEN` | production media |
| OTP provider | `OPEN` | production phone verification/recovery integration |
| CI provider | `OPEN` | automated deployment |
| Analytics provider | `OPEN` | optional observability instrumentation |

---

# 21. Suggested 6-Week Execution Plan

This follows the PRD's existing 6-week roadmap, expanded into engineering execution.

## Week 1 — Foundation

Deliver:

- repository;
- docs;
- Laravel 13 / PHP 8.4 runtime;
- Node.js 24 LTS + npm + Vite;
- MySQL 8.4 config;
- database queue/cache;
- CI baseline;
- design tokens;
- users;
- seller_profiles;
- categories;
- auth baseline;
- logs;
- environment setup.

Gate:

- project boots from clean clone;
- migrations run;
- auth smoke test passes.

---

## Week 2 — Public Marketplace

Deliver:

- products;
- product images;
- homepage;
- Katalog UMKM;
- Pasar;
- search;
- filters;
- product detail;
- seller profile;
- WhatsApp contact.

Gate:

- AT-01;
- AT-02;
- public mobile flow stable.

---

## Week 3 — Seller Tools

Deliver:

- seller activation;
- dashboard;
- product form;
- explicit draft saving;
- image upload;
- publish;
- edit;
- stock;
- sold;
- archive;
- expiry;
- renewal baseline.

Gate:

- AT-03;
- AT-04;
- AT-10;
- AT-11.

---

## Week 4 — Trust & Admin

Deliver:

- merchant application;
- verification queue;
- private docs;
- report model;
- report queue;
- moderation action;
- audit trail;
- admin dashboard.

Gate:

- AT-05;
- AT-06;
- AT-07;
- AT-08;
- AT-09.

---

## Week 5 — Quality

Deliver:

- favorites;
- reviews if unblocked;
- PWA;
- SEO;
- analytics events;
- accessibility fixes;
- performance tuning;
- security testing;
- seed content.

Gate:

- AT-12;
- AT-13;
- AT-14;
- no S0/S1.

---

## Week 6 — Pilot & Release

Deliver:

- UAT;
- defects;
- restore drill;
- legal/help finalization;
- staging rehearsal;
- closed pilot;
- demo mode;
- production readiness.

Gate:

- AT-15;
- release checklist complete;
- owner approval.

---

# 22. Git Workflow Recommendation

Keep simple.

Recommended:

```text
main
└── feature/<short-name>
```

Optional staging branch only if deployment process truly needs it.

Rules:

- small focused PRs;
- no unrelated refactors;
- migrations reviewed carefully;
- tests required for business rule changes;
- docs updated with behavior changes.

---

# 23. Pull Request Checklist

```text
[ ] Requirement/Decision reference included
[ ] Scope is focused
[ ] Migration reviewed
[ ] Validation added
[ ] Policy/authorization added
[ ] Tests added/updated
[ ] Mobile behavior checked
[ ] Empty/loading/error states checked
[ ] Accessibility checked
[ ] No PII/secret logging
[ ] No N+1 introduced
[ ] Docs updated if behavior changed
[ ] Open decisions not silently resolved
```

---

# 24. Task Definition Template

Use for each implementation task:

```text
Task:
Requirement:
Decision:
Priority:
Status:

Goal:
-

Dependencies:
-

Files/modules:
-

Implementation:
-

Validation:
-

Authorization:
-

Database impact:
-

UI states:
-

Security/privacy:
-

Tests:
-

Acceptance mapping:
-

Definition of Done:
-
```

---

# 25. First Coding Backlog

## FOUNDATION-001

**Status:** `READY`  
**Task:** Bootstrap Laravel 13.x on PHP 8.4 with Node.js 24 LTS + npm + Vite and MySQL 8.4 LTS.

---

## FOUNDATION-002

**Status:** `READY`  
**Task:** Create repository structure and add docs.

---

## FOUNDATION-003

**Status:** `READY-CONFIGURABLE`  
**Task:** Configure local/staging/production environment pattern.

---

## DB-001

**Status:** `READY`  
**Task:** Create `users` migration/model.

---

## DB-002

**Status:** `READY`  
**Task:** Create `seller_profiles` migration/model.

---

## DB-003

**Status:** `READY`  
**Task:** Create `categories` migration/model/seeder.

---

## UI-001

**Status:** `READY`  
**Task:** Configure design tokens and base typography.

---

## UI-002

**Status:** `READY`  
**Task:** Build shared buttons/forms/status components.

---

## AUTH-001

**Status:** `READY`  
**Task:** Build phone + password registration/login baseline with optional email and provider-agnostic phone verification boundary.

---

## CATALOG-001

**Status:** `READY`  
**Task:** Create `products` migration using separate commercial lifecycle and moderation status fields.

---

## CATALOG-002

**Status:** `READY`  
**Task:** Create product image model/storage abstraction.

---

## REPORT-001

**Status:** `READY`  
**Task:** Implement hybrid report access: guest high-risk/illegal-item reports and authenticated full reporting.

---

## REVIEW-001

**Status:** `READY-P1`  
**Task:** Implement seller-level reviews using qualifying contact-click + 24-hour eligibility and one active review per reviewer/seller.

---

## LIFECYCLE-001

**Status:** `READY`  
**Task:** Implement 30-day Pasar expiry and renewal within H-3 or after expiry.

---

# 26. Definition of Development Ready

A task is `READY` only if:

- requirement exists;
- actor is known;
- behavior is known;
- required decision is locked;
- database impact is understood;
- design behavior is defined;
- acceptance criteria exist;
- no unresolved conflict blocks it.

---

# 27. Definition of Done

A task is `DONE` only if:

```text
implementation
+ test
+ acceptance evidence
+ documentation consistency
```

are complete.

Coding complete alone is not done.

---

# 28. Release Readiness Checklist

## Product

```text
[ ] Public discovery works
[ ] UMKM and Pasar clearly separated
[ ] Seller can publish/manage listings
[ ] Merchant verification works
[ ] WhatsApp contact works
[ ] Reporting/moderation works
[ ] Admin can operate without DB edits
```

## Security

```text
[ ] HTTPS
[ ] Secure cookies
[ ] CSRF
[ ] Authorization
[ ] Rate limits
[ ] Upload validation
[ ] Signed private URLs
[ ] Admin MFA
[ ] No S0/S1
```

## Data

```text
[ ] Migration clean
[ ] Rollback tested
[ ] Indexes verified
[ ] No N+1 critical path
[ ] Backup active
[ ] Restore tested
```

## UX

```text
[ ] 360px flow complete
[ ] Tablet/desktop checked
[ ] Loading/empty/error/success
[ ] Keyboard
[ ] Focus
[ ] WCAG AA target
[ ] No generic AI-template patterns
```

## Operations

```text
[ ] Monitoring
[ ] Queue health
[ ] Scheduler
[ ] Backup status
[ ] Operator assigned
[ ] SLA understood
[ ] Legal/help pages final
```

---

# 29. Explicit Deferred Backlog

Do not start before v1 is stable:

```text
DEFERRED
- integrated courier
- order management
- payment gateway
- escrow
- wallet
- internal chat
- AI recommendation
- paid ranking system
- native mobile app
```

---

# 30. Project Completion Criteria

Bawean Marketplace v1 is considered complete when:

1. all P0 requirements are implemented;
2. critical acceptance AT-01 to AT-15 pass where applicable;
3. no S0/S1 remains;
4. seller workflow is persistent and usable;
5. merchant verification is operational;
6. reporting and moderation are operational;
7. WhatsApp contact works publicly;
8. private documents remain private;
9. 30-day Pasar expiry works;
10. design system is consistently applied;
11. WCAG/accessibility checks are completed;
12. performance targets are reasonably met for pilot load;
13. backup restore is proven;
14. staging works;
15. closed pilot can be operated without developer intervention;
16. Product Owner approves UAT;
17. documentation matches shipped behavior.

---

# 31. Final Handoff

Documentation chain is now complete:

```text
AGENTS.md
PRD.md
DATABASE.md
DESIGN_SYSTEM.md
USER_FLOW.md
TECHNICAL_SPEC.md
DECISION_LOG.md
IMPLEMENTATION_PLAN.md
```

The next activity is no longer documentation generation.

The next activity is:

```text
bootstrap Laravel repository now
→ resolve remaining decisions only before their dependent feature/release gate
→ implement Phase 0
→ implement vertical slices
→ test
→ staging
→ pilot
→ production
```

Do not generate more planning documents unless a real implementation need appears.
