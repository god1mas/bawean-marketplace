# Bawean Marketplace — Decision Log

**Version:** 1.0  
**Baseline date:** 5 September 2026  
**Last updated:** 9 September 2026 — Phase 8 implementation audited and closed
**Repository status:** Active decision register  
**Applies to:** Product, UX, Database, Architecture, Security, Operations, and Release

> **Purpose:** File ini mencatat keputusan yang sudah dikunci, keputusan yang masih terbuka, clarification/override antar dokumen, serta keputusan baru yang akan dibuat selama pengembangan.
>
> **Source hierarchy:** Ikuti `AGENTS.md`. Jangan menggunakan file ini untuk mengubah requirement secara diam-diam. Setiap keputusan baru harus mempunyai alasan, dampak, owner, dan status.
>
> **Rule:** `DECISION_LOG.md` adalah sumber paling tinggi untuk keputusan terbaru yang secara eksplisit disetujui Product Owner/technical owner setelah baseline dokumentasi.

---

## 1. Status Definitions

| Status | Meaning |
| --- | --- |
| `LOCKED` | Sudah diputuskan dan boleh dijadikan dasar implementasi. |
| `PENDING` | Belum diputuskan; implementasi tidak boleh mengarang nilai final. |
| `CLARIFICATION` | Memperjelas requirement lama tanpa mengubah tujuan utama produk. |
| `OVERRIDE` | Keputusan baru yang secara eksplisit menggantikan detail lama pada topik yang sama. |
| `DEFERRED` | Sengaja ditunda ke fase/rilis berikutnya. |
| `SUPERSEDED` | Digantikan keputusan lain; tetap disimpan untuk histori. |

---

## 2. Decision Ownership

### Product Owner

Bertanggung jawab atas:

- scope;
- user-visible behavior;
- marketplace rules;
- trust policy;
- verification policy;
- legal/support wording;
- prioritization.

### Technical Owner / Full-stack Developer

Bertanggung jawab atas:

- implementation architecture;
- dependency/tool selection;
- deployment design;
- CI/CD;
- observability;
- technical tradeoff;

selama tidak mengubah product behavior yang dikunci.

### Admin / Operator Owner

Bertanggung jawab atas:

- verification SLA;
- moderation procedure;
- escalation chain;
- support hours;
- operational readiness.

### Rule

Jika keputusan teknis berdampak pada user-visible behavior, privacy, security, legal, atau scope, keputusan tersebut tidak boleh hanya diputus oleh developer tanpa Product Owner.

---

## 3. Locked Baseline Decisions

### DEC-001 — Survey baseline final

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Product Owner

**Decision**

Survei final 51 responden diperlakukan sebagai baseline kebutuhan rilis awal.

Pengembangan dapat dilanjutkan tanpa menambah responden sebelum implementasi dimulai.

**Reason**

Data telah dianggap cukup untuk memvalidasi kebutuhan awal dan mencegah pengembangan tertahan oleh target responden tambahan.

**Impact**

- PRD dapat dibaseline.
- Backlog dapat dibuat.
- Tidak ada gate survei tambahan sebelum development.

---

### DEC-002 — Build real usable web, not mockup

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Product Owner

**Decision**

Bawean Marketplace v1 dibangun sebagai aplikasi web yang menyimpan data secara persisten dan memiliki alur nyata.

Bukan sekadar prototype visual atau mockup lomba.

**Required baseline**

- authentication;
- seller/listing CRUD;
- public catalog;
- admin moderation;
- merchant verification;
- reporting;
- persistent database;
- production-like states;
- testing.

---

### DEC-003 — Product model: discovery + trust layer

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Product Owner

**Decision**

Bawean Marketplace v1 berfungsi sebagai:

```text
discovery
→ product information
→ trust/reputation
→ contact seller
```

Transaksi final diselesaikan pembeli dan penjual di luar platform.

**Consequences**

v1 tidak memproses:

- checkout;
- payment settlement;
- escrow;
- wallet;
- refund;
- internal order payment lifecycle.

---

### DEC-004 — WhatsApp as initial transaction contact

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Product Owner

**Decision**

WhatsApp menjadi kanal kontak transaksi awal.

**Implementation implications**

- CTA contact is prominent.
- Server-side contact redirect/event.
- Structured product context in message.
- Conversation contents are not stored.
- Public contact may be used without login according to later locked database decision.

---

### DEC-005 — Two marketplace spaces

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Product Owner

**Decision**

Bawean Marketplace memiliki dua ruang utama:

```text
Katalog UMKM
Pasar Bawean
```

**Katalog UMKM**

Untuk merchant/usaha lokal yang memenuhi rule merchant.

**Pasar Bawean**

Untuk listing warga/personal seller, barang baru atau bekas.

**Shared systems**

- account;
- seller profile;
- trust;
- search;
- reporting;
- location.

---

### DEC-006 — Trust features are core MVP

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Product Owner

**Decision**

Trust & Safety bukan fitur tambahan.

Core MVP mencakup:

- seller/merchant verification;
- location;
- reputation/rating;
- report;
- moderation;
- audit trail;
- safety guidance.

---

### DEC-007 — Out-of-scope transaction features

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Product Owner

**Decision**

Tidak masuk v1:

- payment gateway;
- escrow;
- wallet;
- integrated courier automation;
- internal live chat;
- AI recommendation;
- native Android/iOS app;
- automated paid ads.

**Change rule**

Fitur di atas tidak boleh dimasukkan melalui “vibe coding” tanpa scope change formal.

---

### DEC-008 — Laravel monolith baseline

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Product + Technical

**Decision**

Application architecture:

```text
Laravel monolith
+ Blade
+ Tailwind CSS
+ Alpine.js
+ MySQL/MariaDB
```

**Reason**

Cocok untuk:

- auth;
- CRUD;
- policy;
- queue;
- admin workflow;
- small-team operations;
- SEO/server rendering.

**Constraint**

Do not start with microservices.

---

### DEC-009 — Mobile-first baseline

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Product/Design

**Decision**

Baseline UI pertama adalah:

```text
360 × 800 px
```

Desktop merupakan perluasan grid dan kepadatan, bukan information architecture berbeda.

---

### DEC-010 — Style direction

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Product/Design

**Decision**

Visual direction:

- modern local startup;
- green + white dominant;
- buyer-first;
- simple;
- practical;
- trustworthy;
- commerce-first.

**Avoid**

- government/institution look;
- generic marketplace template;
- gradient-heavy hero;
- orb;
- glassmorphism;
- nested floating cards;
- decorative analytics.

---

### DEC-011 — Style Guide overrides older PRD visual tokens

**Status:** `CLARIFICATION`  
**Date:** 5 September 2026  
**Owner:** Product/Design

**Decision**

For frontend visual implementation, `DESIGN_SYSTEM.md` / Style Guide + Wireframe v1.0 is the authoritative source where it differs from older PRD UX token values.

**Reason**

Style Guide was created specifically after design interview and is the dedicated design baseline.

**Scope of clarification**

Only visual/design details.

It does not automatically override unrelated product behavior.

---

### DEC-012 — Public WhatsApp contact without login

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Product Owner

**Source nature**

Explicitly listed as a locked product decision in Database Design v1.0.

**Decision**

Guest can contact seller through WhatsApp without login.

**Implementation**

```text
contact_click.user_id = nullable
```

Public endpoint must still apply:

- rate limiting;
- abuse protection;
- safe event logging.

---

### DEC-013 — Personal Pasar listing auto-publish after validation

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Product Owner

**Decision**

Personal seller listing does not require general admin approval before going live.

Normal flow:

```text
validate
→ active
```

**Exception**

Risk-category configuration may require:

- additional field;
- private evidence;
- review.

**Important**

This is not “no moderation”.

Reports and admin moderation remain active.

---

### DEC-014 — Merchant verification is manual

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Product Owner

**Decision**

Merchant verification is manually reviewed by authorized admin.

**Badge rule**

Merchant badge appears only after approval.

---

### DEC-015 — Merchant is not a separate authentication account

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Product/Engineering

**Decision**

User identity remains one account.

Selling capability comes from:

```text
seller_profile
```

Merchant capability/status comes from:

```text
seller_type
verification_status
```

**Engineering implication**

Do not create a second merchant login account solely to represent merchant status.

---

### DEC-016 — Rating requires login

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Product Owner

**Decision**

Guest may read reputation information but cannot submit/change rating.

Authenticated identity is required.

**Still open**

Exact review eligibility and uniqueness semantics remain unresolved separately.

---

### DEC-017 — Pasar Bawean expiry = 30 days

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Product Owner

**Decision**

Personal Pasar listing has:

```text
expires_at = publish time + 30 days
```

Daily scheduler moves expired active listings to `expired`.

Merchant/UMKM products do not inherit this automatic 30-day expiry.

---

### DEC-018 — Human review for illegal-item reports

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Product/Trust & Safety

**Decision**

`illegal_item` report receives urgent priority, but the system does not automatically declare the item illegal.

Admin reviews evidence/policy first.

Possible outcomes include:

- suspend;
- restore;
- archive/block according to policy.

All actions must be auditable.

---

### DEC-019 — Private evidence/document storage

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Product/Engineering

**Decision**

Merchant documents and report evidence:

- remain private;
- use protected storage;
- require authorization;
- may use short-lived signed URLs;
- never appear in public responses.

---

### DEC-020 — Product and seller public data minimization

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Product/Privacy

**Decision**

Public UI should show useful local information without exposing unnecessary private data.

Minimum public location is generally:

```text
district + village
```

Full home address/precise private data must not be exposed by default.

---

### DEC-021 — Design system token baseline

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Design/Product

Canonical key colors:

```text
Primary 800 #145A3B
Primary 700 #176B46
Primary 600 #1F7A50
Primary 100 #DDF3E7
Primary 50  #F0F9F4
Teal 700    #0F6B72
Gold 600    #B7791F
Ink         #17211D
Muted       #5F6B66
Border      #D9E2DD
Surface     #F6F8F7
Danger      #B42318
```

---

### DEC-022 — Pasar Bawean uses list-oriented browsing

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Design/Product

**Decision**

Pasar Bawean is primarily presented using vertical list rows rather than the same grid pattern as Katalog UMKM.

**Reason**

Pasar comparison emphasizes:

- condition;
- location;
- time;
- seller reputation.

---

### DEC-023 — Admin dashboard is operational

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Product/Design/Ops

**Decision**

Admin dashboard prioritizes:

- queues;
- SLA;
- risk;
- direct action.

Decorative charts are not the default.

---

### DEC-024 — Product seller dashboard is a work queue

**Status:** `LOCKED`  
**Date:** 4 September 2026  
**Owner:** Product/Design

**Decision**

Seller dashboard should primarily help seller:

- add;
- edit;
- revise;
- update stock;
- mark sold;
- archive;
- renew;
- process merchant status.

Charts are secondary and only allowed when actionable.

---

### DEC-025 — Product form uses explicit draft saving in v1

**Status:** `LOCKED`
**Date:** 7 September 2026
**Owner:** Product Owner

**Decision**

For Bawean Marketplace v1:

- product create/edit uses a single-page form;
- explicit **Simpan Draft** is the supported draft mechanism;
- autosave is not required;
- a multi-step product creation wizard is not required.

Autosave and a product creation wizard may be reconsidered only as post-v1 UX
improvements based on actual seller usage or research. This decision supersedes
older requirements in `PRD.md`, `DESIGN_SYSTEM.md`, `USER_FLOW.md`, and
`IMPLEMENTATION_PLAN.md` that mandated autosave or a product creation wizard.

---

### DEC-026 — Minimum merchant verification evidence

**Status:** `LOCKED`
**Date:** 8 September 2026
**Owner:** Product Owner

**Decision**

Merchant verification v1 requires complete business application data and at
least one supporting business evidence. Accepted evidence includes NIB, Surat
Keterangan Usaha or an equivalent permit, evidence of an active storefront,
stall, production place, workshop, or business activity, and other legitimate
business documents.

NIB and government identity documents such as KTP are not mandatory. Evidence
supports the application claim but never grants verification automatically;
final approval remains a manual admin decision.

**Security/privacy impact**

- collect no KTP by default;
- store evidence privately and authorize every access;
- validate actual MIME and generate storage paths server-side.

---

### DEC-027 — Merchant verification revision lifecycle

**Status:** `LOCKED`
**Date:** 8 September 2026
**Owner:** Product Owner

**Decision**

Canonical verification request states are:

```text
pending
reviewing
revision_required
approved
rejected
```

Allowed workflow foundation:

```text
pending -> reviewing
reviewing -> approved
reviewing -> revision_required
reviewing -> rejected
revision_required -> pending
```

An admin reason is required when requesting revision. Resubmission updates the
existing active request, returns it to `pending`, and preserves prior admin
actions. `revision_required` is not equivalent to rejection. A seller cannot
create a competing request while one is pending, reviewing, or awaiting
revision.

---

### DEC-028 — Merchant verification reviewer role

**Status:** `LOCKED`
**Date:** 8 September 2026
**Owner:** Product Owner

**Decision**

No dedicated verifier authentication role is introduced in v1. `UserRole`
remains `member` and `admin`. Any active admin who passes the existing
`access-admin` authorization may perform merchant-verification actions.

Reviewer identity always comes from the authenticated server-side context.
Clients cannot provide `reviewed_by`, an admin identifier, or moderation actor.
Dedicated verifier/operator roles may be reconsidered after v1. The official
operator and verification SLA remain pending.

---

### DEC-029 — Phase 8 moderation boundary

**Status:** `LOCKED`
**Date:** 8 September 2026
**Owner:** Product Owner

Phase 8 owns report administration, assignment/review, resolution/dismissal,
and the explicitly allowed report-linked product actions. General independent
product moderation remains Phase 9. Submission of a report never automatically
moderates its target.

---

### DEC-030 — Report terminal semantics and transitions

**Status:** `LOCKED`
**Date:** 8 September 2026
**Owner:** Product Owner

Canonical statuses remain `pending`, `reviewing`, `resolved`, and `rejected`.
The only v1 transitions are `pending -> reviewing`, `reviewing -> resolved`,
and `reviewing -> rejected`; reports cannot be reopened. `resolved` means the
review was supported and/or handled appropriately and does not require a target
action. `rejected` means the report was dismissed as unsupported, insufficient,
irrelevant, or otherwise not actionable.

---

### DEC-031 — Report reviewer ownership

**Status:** `LOCKED`
**Date:** 8 September 2026
**Owner:** Product Owner

The first active admin claiming a pending report becomes its assigned reviewer.
Only that reviewer may resolve, reject, or perform a consequential report-linked
target action. Claim and decision operations require transactions and row locks.
Replay must be rejected safely or remain idempotent without duplicate history or
audit records; silent reviewer takeover is forbidden.

---

### DEC-032 — Report-linked product actions

**Status:** `LOCKED`
**Date:** 8 September 2026
**Owner:** Product Owner

Phase 8 permits only: no target action, temporary product suspension, and
restoration of an eligible product. Report resolution and target moderation are
separate domain actions. Permanent rejection, punitive archive, account ban,
seller suspension, and policy-specific permanent enforcement remain outside
Phase 8 pending the prohibited/restricted-goods policy and broader Phase 9
moderation workflow.

---

### DEC-033 — Seller-visible moderation communication

**Status:** `LOCKED`
**Date:** 8 September 2026
**Owner:** Product Owner / Privacy

A report-linked product suspension provides the seller a concise, actionable
moderation reason. That message must be stored and presented separately from
internal admin notes, reporter identity/contact, and investigation details. The
smallest additive schema change may be introduced if current persistence cannot
safely represent both values.

---

### DEC-034 — Report evidence model

**Status:** `LOCKED`
**Date:** 8 September 2026
**Owner:** Product Owner / Security

Phase 8 supports at most three report evidence files through a dedicated,
additive `report_evidences` table/model. Existing reports without evidence stay
valid. Files use private storage, validated secure upload rules, authorization
on every access, and server-generated paths. Public URLs and client-controlled
raw storage paths are forbidden. This overrides the older single
`reports.evidence_path` design for new evidence persistence; old migrations are
not rewritten.

---

### DEC-035 — Phase 8 report targets

**Status:** `LOCKED`
**Date:** 8 September 2026
**Owner:** Product Owner

Phase 8 v1 supports product and seller reports while retaining the exactly-one-
target invariant. Review reporting is deferred until its persistence and domain
model are explicitly designed; Phase 8 must not introduce polymorphic review
reporting.

---

### DEC-036 — Guest report tracking

**Status:** `LOCKED`
**Date:** 8 September 2026
**Owner:** Product Owner / Privacy

Guest reporters receive the report number after successful submission but no
public lookup endpoint. Authenticated reporters continue to use `Laporan Saya`
for their own reports. Phase 8 does not introduce signed guest lookup tokens.

---

### DEC-037 — Phase 8 SLA and operator boundary

**Status:** `LOCKED`
**Date:** 8 September 2026
**Owner:** Product Owner / Operations

Admin queues may show report age, prioritize urgent reports, and provide
operational sorting/filtering. Phase 8 must not publish handling-time promises,
SLA breach alerts, or escalation behavior until the operator/SLA policy is
locked. `DEC-P02` and `DEC-P08` remain pending.

---

### DEC-038 — Report abuse-control privacy boundary

**Status:** `LOCKED`
**Date:** 8 September 2026
**Owner:** Product Owner / Privacy / Security

Phase 8 does not activate persisted IP fingerprinting merely because
`reporter_ip_hash` exists. The current privacy-preserving behavior remains. The
existing guest CAPTCHA/rate-limit foundation is not replaced with a production
provider during Phase 8 unless a concrete security defect requires it;
production anti-abuse hardening belongs to release readiness.

**Implementation closure (9 September 2026):** DEC-029 through DEC-038 were validated against the completed Phase 8 flow. Report states remain `pending`, `reviewing`, `resolved`, and `rejected` with no `closed` state. Evidence supports zero to three private files. Report-linked suspend/restore audit records are append-only, and seller dashboard active counts exclude moderated products. General moderation remains Phase 9.

---

### DEC-039 — Account block semantics

**Status:** `LOCKED`
**Date:** 9 September 2026
**Owner:** Product Owner

`users.status=blocked` is the indefinite account-ban state. A blocked account
cannot log in or perform protected actions, all existing sessions are revoked,
and its seller profile and products are excluded from public visibility. Data
and audit history remain retained; enforcement never performs a hard delete.
Only a super-admin may reverse `blocked`. No additional permanent-ban state
will be introduced.

**Reason:** The existing state represents indefinite enforcement without
duplicating status concepts or destroying evidence.

**Consequences:** Account policies, public queries, contact eligibility, session
revocation, and audit must enforce it consistently. Hard-delete moderation
remains out of scope.

---

### DEC-040 — Manual restoration for account and seller suspension

**Status:** `LOCKED`
**Date:** 9 September 2026
**Owner:** Product Owner

Account and seller suspensions use manual admin restoration in v1 and do not
expire automatically.

**Reason:** This is the smallest operable model for human enforcement.

**Consequences:** Do not add `suspended_until`, expiry jobs, or scheduler-based
restoration. Timed suspension is deferred.

---

### DEC-041 — Rejected product semantics

**Status:** `LOCKED`
**Date:** 9 September 2026
**Owner:** Product Owner

`products.moderation_status=rejected` is terminal for seller actions. The seller
may view the product privately but cannot publish, reactivate, renew, or directly
resubmit it. An admin may reopen it to `revision_required`, including after an
approved appeal. Lifecycle remains separate, and `archived` must not be used as
punishment.

**Reason:** The record and enforcement remain intact while an explicit admin
reopen path permits correction of a decision.

**Consequences:** Seller UI and policies must expose the record without offering
forbidden actions. Punitive archive remains out of scope.

---

### DEC-042 — Single in-app appeal per enforcement action

**Status:** `LOCKED`
**Date:** 9 September 2026
**Owner:** Product Owner

V1 supports one appeal per moderation action through a separate appeal object,
not reports. Canonical states are `pending`, `reviewing`, `upheld`, and
`overturned`. Reviewer ownership follows the first-reviewer pattern where
practical. A reviewer different from the original enforcement actor is preferred
when available, without making review impossible for a single-admin operation.

**Reason:** Appeals need an auditable lifecycle tied to the exact enforcement
without changing the closed report state machine.

**Consequences:** The database must enforce one appeal per moderation action.
Multi-level appeal and legal case management remain out of scope.

---

### DEC-043 — Seller suspension affects seller capability only

**Status:** `LOCKED`
**Date:** 9 September 2026
**Owner:** Product Owner

A suspended seller retains login and buyer capabilities and may access private
seller history, edit product information, and save drafts. Suspension blocks
publish, reactivate, renew, merchant verification/resubmission, the public seller
profile, all public seller products, and public WhatsApp seller contact. Products
must not be bulk-mutated. Restoration removes only the seller-level restriction;
product moderation remains independent.

**Reason:** Seller enforcement must be reversible without corrupting product
lifecycle or removing unrelated buyer access.

**Consequences:** Seller status requires a distinct operational state enforced
by policies and canonical public queries.

---

### DEC-044 — Merchant verification revocation

**Status:** `LOCKED`
**Date:** 9 September 2026
**Owner:** Product Owner

Revocation changes merchant `verification_status` to `unverified` without
changing `seller_type` to `personal`. The verified badge, UMKM publishing, and
UMKM public visibility are removed through canonical rules. Pasar capability
remains when the seller and account are otherwise eligible. Verification history
and audit are retained.

**Reason:** Verification state removes verified capabilities without rewriting
seller identity or product records.

**Consequences:** Existing UMKM listings are hidden rather than bulk-mutated.
Reapplication policy may be defined separately if needed.

---

### DEC-045 — Admin capability tiers

**Status:** `LOCKED`
**Date:** 9 September 2026
**Owner:** Product Owner / Security

`moderator` and `super_admin` are capability levels beneath the existing `admin`
authentication role. Moderators may handle reports, product moderation, seller
moderation, ordinary-member suspension/restoration, and authorized merchant
verification. Super-admin additionally controls account block/unblock, admin
account enforcement, and other high-risk administration.

Self-suspension and self-block are forbidden. A moderator cannot enforce against
an admin, and the last active super-admin cannot be removed, suspended, or
blocked. Enforcement forms cannot change role or admin level. V1 does not require
second-admin approval.

**Reason:** This provides server-side privilege separation without turning
seller or merchant states into authentication roles.

**Consequences:** Phase 9 needs capability-aware gates/policies and
last-super-admin protection. The MFA mechanism remains pending under `TD-06` and
required before public launch.

---

### DEC-046 — Stable prohibited/restricted-goods reason codes

**Status:** `LOCKED`
**Date:** 9 September 2026
**Owner:** Product Owner / Trust & Safety

The initial system reason taxonomy is:

```text
illegal_or_dangerous
fraud_or_scam
counterfeit
regulated_or_restricted
prohibited_service
other_policy
```

These are stable technical reason codes, not final legal wording. A category or
report never creates an automatic violation judgment; human moderation remains
required.

**Reason:** Enforcement and historical audit need stable identifiers before
public legal wording is finalized.

**Consequences:** Final definitions, escalation, and public copy remain blocked
by `DEC-P04`; later copy changes should not rewrite historical codes.

---

### DEC-047 — Subject-facing enforcement communication

**Status:** `LOCKED`
**Date:** 9 September 2026
**Owner:** Product Owner / Privacy

Product revision, suspension, and rejection; seller suspension; account
suspension and block; and merchant verification revocation require both a
`reason_code` and a safe subject-facing message. The internal admin note remains
separate. The subject-facing message must not expose reporter identity, report
evidence, private reporter data, internal investigation or notes, or unnecessary
admin identity.

**Reason:** Affected users need an actionable explanation without crossing
report, evidence, or operator privacy boundaries.

**Consequences:** Persistence and view models must represent internal and
subject-facing text independently.

---

### DEC-048 — Shared append-only enforcement ledger

**Status:** `LOCKED`
**Date:** 9 September 2026
**Owner:** Product Owner / Security

`moderation_actions` remains the shared append-only ledger for Phase 9. Additive
support may cover a user target, stable reason code, subject-facing message, and
explicit reversal linkage. The authenticated server context always supplies the
actor.

**Reason:** Extending the existing audited ledger avoids parallel histories and
supports safe, attributable reversal.

**Consequences:** Existing records remain immutable. Hard-delete enforcement,
automatic bans or violation judgments, automatic suspension expiry, ML scoring,
multi-level appeals, second-admin approval, decorative analytics, premature SLA
alerts, and final legal policy copy remain outside Phase 9 v1.

---

### DEC-049 — Account enforcement appeals use operator-assisted submission in v1

**Status:** `LOCKED`
**Date:** 9 September 2026
**Owner:** Product Owner / Security / Operations

Appeals for an account suspension or block are recorded by an authorized admin
after the affected person completes identity verification through the official
operator channel outside the authenticated application. The appellant is derived
from the original enforcement target and cannot be selected from client input.
Product, seller, and merchant-verification appeals remain self-service when the
affected user can authenticate normally.

No signed recovery link, temporary appeal session, OTP, authentication bypass,
or automatic enforcement reversal is introduced. Every appeal uses the same
single `moderation_appeals` workflow and proceeds through pending, reviewing,
then upheld or overturned.

**Reason:** Suspended and blocked accounts cannot log in and their sessions are
revoked, while an operator-assisted channel preserves appeal access without a
second authentication system.

**Consequences:** Appeal submission never restores account access. Overturning
uses current-state and ledger checks and cannot clear later independent
enforcement.

---

### DEC-050 — Merchant reapplication after verification revocation

**Status:** `LOCKED`
**Date:** 10 September 2026
**Owner:** Product Owner / Trust & Safety

An active account with an active seller profile may submit a fresh merchant
verification request after verification was revoked only when the canonical
`merchant_verification_revoked` moderation action exists. The seller remains
`seller_type=merchant`, changes from `verification_status=unverified` to
`pending`, and starts a new manual-review request. Previous verification
requests and the revocation audit remain immutable history.

Reapplication does not restore verification automatically, reuse an old
request, bypass review, or impose a cooldown in v1. Suspended or blocked
accounts and suspended seller profiles remain ineligible.

**Reason:** Revocation is an audited enforcement event, while a later
application is a new request that must pass the same manual verification
boundary.

**Consequences:** Eligibility is derived server-side from the current account,
seller state, and canonical revocation ledger. The client cannot select prior
requests or change verification state directly.

---

### DEC-051 — Phase 10 is final product integration and manual E2E QA

**Status:** `LOCKED`
**Date:** 10 September 2026
**Owner:** Product Owner / QA

Phase 10 is renamed and re-scoped from the historical “P1 Engagement” planning
label to **Final Product Integration & Manual E2E QA** with these subphases:

```text
10.0  QA Plan & Test Matrix
10.0A Scope Reconciliation
10.1  Guest & Public Marketplace Flow
10.2  Member / Buyer Flow
10.3  Personal Seller Flow
10.4  Merchant Flow
10.5  Moderator & Super Admin Flow
10.6  Moderation + Appeal E2E
10.7  Responsive & Accessibility Manual QA
10.8  UX/UI Polish & Integration Fixes
10.9  Final Regression
10.10 Phase 10 Closure
```

Phase 10 validates implemented behavior and permits only fixes proven by QA. It
does not authorize missing features, production infrastructure, or backlog work.
Favorites and reviews from the historical P1 Engagement section were delivered
earlier. Rating recalculation, seller analytics, and other remaining P1 items
return to the unassigned backlog and require explicit future scheduling.

**Reason:** The Product Owner requires an integrated manual product pass before
more feature work. Keeping the historical label would make the QA boundary
ambiguous.

**Consequences:** Phase 10.1 may start against `docs/QA_PLAN.md`. A Phase 10 QA
closure is not a public-release approval and cannot waive genuine v1 gaps or
production blockers recorded by the scope reconciliation.

---

## 4. Clarifications and Document Conflicts

### CONFLICT-001 — Reporting login requirement vs guest reporting

**Status:** `LOCKED`  
**Severity:** P0 behavior conflict

**Older baseline**

PRD and Style Guide describe reporting as an authenticated action.

**Newer Database Design**

Explicitly allows guest reports to make illegal-item reporting easier, using:

- nullable `reporter_user_id`;
- CAPTCHA;
- rate limiting;
- reporter contact optional;
- session/IP hash.

**Decision**

Use option C:

```text
guest
→ may submit high-risk / illegal-item report

authenticated member
→ may submit all supported report reasons
```

Guest reporting must use CAPTCHA, rate limiting, nullable `reporter_user_id`, optional safe contact data, and abuse-control/session hash according to privacy policy.

**Reason**

This preserves the lowest possible friction for urgent safety reports without opening every moderation path to anonymous abuse.

**Implementation consequence**

- `POST /laporan` can be public only for the allowlisted high-risk/illegal-item path.
- Non-high-risk report reasons require authentication.
- Reporter identity remains private.
- Guest report architecture keeps `reporter_user_id` nullable.
- Exact CAPTCHA vendor remains a technical implementation detail.

---

### CONFLICT-002 — Review identity model

**Status:** `LOCKED`  
**Priority:** P1

**PRD**

Review eligibility is connected to:

- user previously clicked WhatsApp;
- 24-hour minimum delay;
- review context per product;
- one review per account per product.

**Database Design**

Persistence is simplified toward:

- review tied to seller;
- optional product context;
- unique active review per reviewer/seller.

**Decision**

Use seller-level reputation with product/contact context.

Eligibility:

```text
authenticated user
AND has recorded WhatsApp contact_click to the seller/product
AND at least 24 hours have elapsed
→ may submit review
```

Uniqueness:

```text
one active review per reviewer + seller
```

A later eligible interaction may update the existing review instead of creating unlimited duplicate reviews.

`product_id` may be retained as optional context/evidence for the latest qualifying interaction, but the public aggregate score belongs to the seller.

**Reason**

Seller-level reputation is more understandable for a marketplace where transactions complete outside the platform, while the prior contact-click requirement reduces arbitrary ratings from users who never showed transaction intent.

---

### CONFLICT-003 — Authentication role terminology

**Status:** `CLARIFICATION`

**PRD terminology**

References roles such as:

- buyer;
- personal_seller;
- merchant;
- moderator/admin.

**Database Design**

Clarifies implementation identity:

```text
user.role = member/admin
seller_profile = selling capability
seller_type + verification_status = merchant capability
```

**Current engineering interpretation**

Use Database Design capability model for persistence and authorization boundaries, while preserving product-facing concepts of buyer/personal seller/merchant.

**Final exact enum/permission naming**

Can be finalized during implementation without changing product behavior.

---

### CONFLICT-004 — Product status vocabulary

**Status:** `LOCKED`

PRD has broader state vocabulary such as:

- pending_review;
- revision_required;
- hidden;
- rejected.

Database Design has a simplified product state set such as:

- draft;
- active;
- sold;
- out_of_stock;
- expired;
- suspended;
- archived.

Risk-category review is still supported conceptually.

**Decision**

Separate commercial lifecycle from moderation workflow.

Primary `products.status`:

```text
draft
active
out_of_stock
sold
expired
archived
```

Separate moderation field/state:

```text
none
pending_review
revision_required
suspended
rejected
```

Public availability is derived from both dimensions.

Example:

```text
status=active
AND moderation_status=none
→ publicly discoverable
```

A suspended/rejected product is never public even if its commercial lifecycle was previously `active`.

**Reason**

This avoids forcing unrelated concepts such as “sold” and “under review” into one enum while preserving the richer PRD moderation states and the simpler Database Design lifecycle states.

---

## 5. Pending Product Decisions

### OD-01 / DEC-P01 — Production account verification method

**Status:** `LOCKED`  
**Deadline:** Before production auth is locked

**Decision**

Primary account identifier:

```text
WhatsApp-capable mobile phone number + password
```

Email is optional profile/recovery metadata, not required for basic marketplace access.

Production verification:

```text
phone ownership verification required before identity-sensitive actions
```

The OTP/verification provider remains replaceable and is not coupled to the domain model.

Guest browsing and guest WhatsApp contact remain available without account verification.

**Reason**

The marketplace's primary transaction channel is WhatsApp, so phone identity reduces duplicate identity concepts and matches the user's main communication channel.

**Impact**

- registration normalizes number to E.164;
- login supports phone + password;
- recovery architecture prioritizes verified phone;
- provider-specific OTP remains an infrastructure decision.

---

### OD-02 / DEC-P02 — Official operator

**Status:** `PENDING`  
**Deadline:** Before closed pilot

Need:

- organization/operator name;
- support contact;
- operating hours;
- escalation chain.

**Impact**

- footer;
- support;
- report SLA;
- merchant verification;
- policies.

---

### OD-03 / DEC-P03 — Minimum merchant verification evidence

**Status:** `SUPERSEDED` by `DEC-026`
**Deadline:** Before verification module finalization

The minimum is now locked to required business data plus at least one supporting
business evidence. NIB and KTP are not mandatory. See `DEC-026`.

---

### OD-04 / DEC-P04 — Prohibited/restricted goods policy

**Status:** `PENDING`  
**Deadline:** Before public beta

Need:

- prohibited categories;
- restricted categories;
- additional evidence;
- escalation;
- wording.

**Impact**

- listing validation;
- report reasons;
- moderation;
- safety page.

---

### OD-05 / DEC-P05 — Hosting/domain

**Status:** `PENDING`  
**Deadline:** Project foundation / week 1

Need:

- official domain;
- hosting/VPS/container environment;
- staging separation;
- offsite backup arrangement.

---

### OD-06 / DEC-P06 — Production brand assets

**Status:** `PENDING`  
**Deadline:** Before final UI

Need:

- transparent mark;
- wordmark;
- full logo;
- final product/hero imagery;
- image permission/consent.

**Note**

This is intentionally not blocking backend architecture.

---

### DEC-P07 — Pasar renewal rule

**Status:** `LOCKED`

**Decision**

Renewal is available only when the listing is already `expired` or within the final 3 days before expiry.

Normal renewal:

```text
renewed_at = now
expires_at = now + 30 days
```

No lifetime renewal-count limit is imposed in v1.

A product under moderation, suspended, rejected, sold, or archived cannot be renewed directly.

Risk-category policy may require re-review before reactivation.

**Reason**

This prevents sellers from constantly refreshing listing age while keeping the rule simple for a small local marketplace.

---

### DEC-P08 — Verification SLA

**Status:** `PENDING`

Need:

- merchant verification target SLA;
- assigned reviewing role;
- escalation behavior.

---

### DEC-P09 — Public legal copy

**Status:** `PENDING`

Need final:

- terms of use;
- privacy policy;
- listing policy;
- marketplace transaction disclaimer;
- safety guidance.

Do not invent legal claims in UI.

---

## 6. Pending Technical Decisions

### TD-01 — Laravel version

**Status:** `LOCKED`

**Decision**

Use:

```text
Laravel 13.x
composer constraint: ^13.0
```

**Reason**

Laravel 13 is the current major baseline in September 2026, requires PHP 8.3+, and has a longer remaining bug/security support window than Laravel 12.

Do not use Laravel's AI/vector features merely because they exist; Bawean Marketplace v1 scope remains unchanged.

---

### TD-02 — PHP version

**Status:** `LOCKED`

**Decision**

Use:

```text
PHP 8.4.x
```

**Reason**

PHP 8.4 is fully supported by Laravel 13 and is a conservative production baseline compared with immediately adopting the newest PHP 8.5 runtime.

Development, CI, staging, and production should use the same PHP minor line whenever practical.

---

### TD-03 — Queue/cache baseline

**Status:** `LOCKED`

**Decision**

For initial development and pilot:

```text
queue = database
cache = database
```

Redis is not a mandatory infrastructure dependency for v1 bootstrap.

Redis may be introduced later when production load/operations justify it without changing domain behavior.

**Reason**

The expected pilot scale does not justify an extra required service, and the PRD explicitly allows database queue/cache as fallback.

---


### TD-03A — Frontend runtime and package manager

**Status:** `LOCKED`

**Decision**

Use:

```text
Node.js 24 LTS
npm
Vite
```

**Reason**

Node.js 24 is an active LTS line in September 2026. `npm` keeps project onboarding straightforward and avoids introducing another package manager without a concrete need.

The frontend remains Blade + Tailwind CSS + Alpine.js; Node is a build tool, not an application runtime architecture change.

---

### TD-03B — Database engine/version

**Status:** `LOCKED`

**Decision**

Use:

```text
MySQL 8.4 LTS
utf8mb4
timezone Asia/Jakarta
```

**Reason**

MySQL 8.4 is an LTS release intended for stable production environments and gives the project a clearer long-term baseline than selecting an innovation release.

Development and staging should match production's MySQL major/LTS line whenever practical.

---

### TD-03C — Local development database

**Status:** `LOCKED`

**Decision**

Use MySQL 8.4 locally rather than SQLite for normal development.

SQLite may still be used only for isolated tests if a test explicitly proves database-independent behavior.

**Reason**

The application relies on MySQL-specific behavior such as indexing/full-text strategy and should detect schema/query incompatibilities before staging.

---

### TD-04 — Object storage provider

**Status:** `PENDING`

Need S3-compatible or equivalent architecture with:

- public product assets;
- private evidence/documents;
- lifecycle/versioning where supported.

---

### TD-05 — Notification provider

**Status:** `PENDING`

Need provider for:

- email;
- potentially other supported notification channels.

Core workflow must not depend synchronously on provider availability.

---

### TD-06 — Admin MFA implementation

**Status:** `PENDING`

MFA itself is required before public launch.

Exact implementation/provider is not locked.

---

### TD-07 — CI/CD platform

**Status:** `PENDING`

Need solution for:

```text
test
build
security checks
staging deploy
controlled production deploy
```

---

### TD-08 — Analytics provider

**Status:** `PENDING`

Must support privacy allowlist and easy disable/replace.

---

### TD-09 — Error monitoring provider

**Status:** `PENDING`

Must not expose secrets/PII.

---

### TD-10 — Malware scanning availability

**Status:** `PENDING`

Needed especially for private evidence/document upload when operationally available.

---

## 7. Deferred Decisions / Future Releases

### DEC-D01 — Full payment infrastructure

**Status:** `DEFERRED`  
**Target:** v2 candidate

Includes:

- payment gateway;
- escrow;
- order management;
- refund;
- dispute workflow.

Requires legal/security/operational readiness.

---

### DEC-D02 — Local courier integration

**Status:** `DEFERRED`

Candidate after core marketplace stabilizes.

Potential scope:

- courier partner;
- delivery estimate;
- pickup point;
- basic order intent.

---

### DEC-D03 — Internal chat

**Status:** `DEFERRED`

Not part of v1.

---

### DEC-D04 — Recommendation engine

**Status:** `DEFERRED`

Do not build without evidence of usage volume and ROI.

---

### DEC-D05 — Native mobile application

**Status:** `DEFERRED`

PWA remains the v1 app-like delivery target.

---

## 7A. Decision Gate #1 — Foundation Approved

**Status:** `APPROVED`  
**Date:** 5 September 2026  
**Owner:** Product Owner + Technical Owner

The following foundation baseline is now locked:

```text
Framework       Laravel 13.x (^13.0)
PHP             PHP 8.4.x
Frontend build  Node.js 24 LTS + npm + Vite
Database        MySQL 8.4 LTS
Charset         utf8mb4
Timezone        Asia/Jakarta
Queue (initial) database
Cache (initial) database
Architecture    Laravel monolith + Blade + Tailwind + Alpine.js
```

**Bootstrap permission**

Phase 0 repository/project bootstrap is now allowed.

The coding agent must not replace these choices with React/Vue/Inertia/Livewire, PostgreSQL, SQLite-as-primary, Redis-as-required, or microservices unless a later approved decision explicitly changes the baseline.

**Still intentionally unresolved**

These items do not block the first repository bootstrap:

- exact hosting/domain;
- S3-compatible production storage provider;
- OTP vendor;
- admin MFA implementation;
- CI/CD provider;
- analytics/error-monitoring vendor;
- official operator/SLA;
- final prohibited/restricted goods policy;
- final verification SLA/operator.

---

## 8. Decisions Required Before Laravel Bootstrap

Not every open product question must block `composer create-project`, but the following should be resolved or explicitly parameterized before feature implementation.

### Foundation decisions now resolved

- Laravel 13.x;
- PHP 8.4.x;
- Node.js 24 LTS + npm + Vite;
- MySQL 8.4 LTS;
- initial database queue/cache;
- primary account identity = phone + password.

These no longer block Phase 0 bootstrap.

### Merchant verification inputs now resolved

- DEC-026 locks the minimum business evidence without requiring NIB or KTP.
- Verification SLA/operator remains pending and must not be promised in UI.

### Reporting access now resolved

- guest is allowed only for the high-risk/illegal-item reporting path;
- authenticated members can use all supported report reasons.

Still required before public beta:

- final prohibited/restricted goods and escalation policy.

### P1 review model now resolved

- authenticated reviewer;
- qualifying recorded contact click;
- minimum 24-hour delay;
- one active review per reviewer/seller;
- seller-level aggregate reputation.

### Product status model now resolved

Use separate commercial lifecycle and moderation state as defined in `CONFLICT-004`.

### Can remain configurable during early foundation

- hosting vendor;
- storage provider;
- analytics vendor;
- CI/CD platform;
- notification provider;

as long as architecture remains provider-agnostic.

---

## 9. Change Decision Template

Use the following template for all new decisions:

```text
### DEC-XXX — Title

Status:
Date:
Owner:
Related requirement:
Related documents:

Context:
Why is a decision needed?

Options considered:
A.
B.
C.

Decision:
What was chosen?

Reason:
Why?

User impact:
-

Database impact:
-

Backend impact:
-

Frontend impact:
-

Security/privacy impact:
-

Operations impact:
-

Testing impact:
-

Migration/backward compatibility:
-

Supersedes:
-

Follow-up:
-
```

---

## 10. Decision Rules for Development

### Rule 1 — No silent scope change

A developer or coding agent must not:

- add checkout because “marketplaces normally have checkout”;
- add chat because “WhatsApp seems temporary”;
- change Pasar expiry;
- make merchant auto-verified;
- remove audit;
- change report access rule;

without a recorded decision.

### Rule 2 — Configurable does not mean arbitrary

A field may be configurable, but initial production value still requires an approved decision if it affects policy or safety.

### Rule 3 — UI cannot redefine backend truth

A badge, seller state, or status shown in frontend must come from server-authoritative data.

### Rule 4 — Technical convenience cannot weaken privacy

Do not make private storage public because signed URLs are inconvenient.

### Rule 5 — Documentation follows decisions

When a decision changes behavior, update all affected:

```text
PRD.md
DATABASE.md
DESIGN_SYSTEM.md
USER_FLOW.md
TECHNICAL_SPEC.md
IMPLEMENTATION_PLAN.md
tests
```

as relevant.

---

## 11. Initial Decision Review Checklist

Before declaring this Decision Log locked for development kickoff, Product Owner should explicitly review:

```text
[x] Guest reporting rule
[x] Review eligibility/uniqueness
[x] Product review/status model
[x] Login/verification method
[x] Merchant verification evidence minimum
[ ] Prohibited/restricted goods
[x] Pasar renewal limits
[ ] Official operator
[ ] Verification SLA
[ ] Hosting/domain
```

Not all need to be solved in one meeting, but unresolved items must not be hidden.

---

## 12. Current Documentation Status

```text
AGENTS.md              ✅
PRD.md                 ✅
DATABASE.md            ✅
DESIGN_SYSTEM.md       ✅
USER_FLOW.md           ✅
TECHNICAL_SPEC.md      ✅
DECISION_LOG.md        ✅ created / pending owner decisions
IMPLEMENTATION_PLAN.md ⬜ next
```

---

## Phase 1.3 clarification — account location and development consent

**Date:** 6 September 2026

**Status:** LOCKED for Phase 1.3 by explicit Product Owner instruction

- Registration stores required `users.district` (`varchar(30)`, Sangkapura or
  Tambak) and `users.village` (`varchar(100)`), including member/buyer accounts.
- Account location is general user location. Public/operational seller location
  remains separate in `seller_profiles` during later seller activation.
- Amend the early users migration and schema tests; do not introduce regional
  tables or create seller profiles during registration.
- Development registration requires a consent checkbox and records server-side
  `consent_at`. Clearly marked non-final placeholder copy is approved for this
  phase; no legal version or final legal claims are implied.
- DEC-P09 remains PENDING and blocks public release, not Phase 1.3 acceptance.

This resolves the PRD AUTH-01 / Implementation Plan 5.3 location requirement
missing from the earlier users schema. DATABASE.md and registration/schema tests
must reflect this clarification. No marketplace, seller, or login scope is added.

## Phase 3.6 clarification — seller policy consent

**Date:** 6 September 2026

**Status:** LOCKED by explicit Product Owner instruction

- Seller policy consent is separate from registration consent. Registration
  continues to use `users.consent_at`.
- `seller_profiles.seller_policy_accepted_at` stores the server-assigned
  acceptance timestamp and `seller_profiles.seller_policy_version` stores the
  server-assigned policy version.
- Both columns are nullable for existing/non-activated data, but seller
  activation requires explicit acceptance and writes both values server-side.
- The client cannot choose the timestamp or policy version.
- Development may use an explicitly non-final version such as `v1-dev` and
  non-final placeholder copy. DEC-P09 remains a blocker before public release;
  final legal copy and its final version require approval before production.

## 13. Next Step

The next artifact should be:

```text
IMPLEMENTATION_PLAN.md
```

It should use this Decision Log to distinguish:

```text
READY
BLOCKED BY DECISION
DEFERRED
```

for each implementation task.

The plan must not hide unresolved dependencies by assigning them invented defaults.
