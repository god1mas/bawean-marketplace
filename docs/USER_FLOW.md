# Bawean Marketplace — User Flow Specification

**Version:** 1.0  
**Source baseline:** `PRD_BAWEAN_MARKETPLACE_V1.0(1).docx`, `STYLE_GUIDE_WIREFRAME_BAWEAN_MARKETPLACE_V1.0(1).docx`, `DATABASE_DESIGN_BAWEAN_MARKETPLACE_V1.0(1).docx`  
**Source date:** 4 September 2026  
**Repository status:** Developer-friendly user-flow baseline

> **Scope rule:** File ini memetakan alur pengguna yang memang didukung oleh PRD, Style Guide/Wireframe, dan Database Design. Ia tidak menambah requirement baru.
>
> **Conflict rule:** Jika PRD, Style Guide, dan Database Design berbeda pada detail perilaku, gunakan hierarchy pada `AGENTS.md`. Keputusan produk yang secara eksplisit dikunci pada dokumen spesialis yang lebih baru boleh memperjelas detail PRD lama. Jangan merekonsiliasi perbedaan lain secara diam-diam.

---

## 1. Flow Principles

Semua alur utama harus mematuhi prinsip berikut:

1. **Buyer-first**
   - pengguna harus cepat menemukan produk;
   - harga, lokasi, kondisi, stok, fulfillment, dan reputasi terlihat sebelum kontak.

2. **Mobile-first**
   - critical flow harus dapat diselesaikan dari viewport 360 px;
   - tidak boleh ada horizontal overflow;
   - target sentuh minimum 44 × 44 px.

3. **Low-friction**
   - katalog publik, detail produk, profil penjual, dan WhatsApp dapat diakses tanpa login;
   - login hanya diwajibkan ketika identitas memang dibutuhkan.

4. **Trust before contact**
   - lokasi, status seller, verifikasi, rating/reputasi, kondisi, dan safety guidance ditempatkan dekat titik keputusan.

5. **Two markets, one system**
   - Katalog UMKM dan Pasar Bawean memakai pola pencarian, trust, profile, dan reporting yang konsisten;
   - tetapi bentuk penyajian produk berbeda.

6. **Human-operated trust decisions**
   - verifikasi merchant, laporan, suspension, dan moderation tidak boleh diputus otomatis tanpa jejak audit bila sumber mensyaratkan review manusia.

7. **No false safety**
   - badge menjelaskan pemeriksaan yang benar-benar dilakukan;
   - tidak boleh mengklaim “100% aman” atau “transaksi terjamin”.

---

## 2. Actors

| Actor | Description | Main capabilities |
| --- | --- | --- |
| Guest | Pengunjung tanpa login | Browse, search, filter, lihat detail, lihat profil seller, klik WhatsApp |
| Member / Buyer | Pengguna login yang belum menjadi seller | Semua guest action + favorit, rating sesuai eligibility, laporan sesuai policy |
| Personal Seller | Member dengan `seller_profile` personal | Jual barang di Pasar Bawean, kelola listing, upgrade merchant |
| Merchant | Seller terverifikasi | Semua seller action + publish Katalog UMKM |
| Moderator/Admin | Operator trust & safety | Verifikasi merchant, laporan, suspend/restore, kategori, audit |
| System | Scheduler / background process | Expiry Pasar, reminder, cache rating, privacy purge |

---

## 3. Navigation Entry Points

### Public

```text
/
├── /umkm
├── /pasar
├── /cari
├── /produk/{slug}
└── /penjual/{slug}
```

### Account

```text
/masuk
/daftar
/lupa-password
/akun
```

### Buyer

```text
/favorit
/laporan-saya
/ulasan-saya
```

### Seller

Route final dapat menyesuaikan repository, tetapi secara produk harus mencakup:

```text
/seller
/seller/produk/tambah
/seller/produk/{id}/edit
/seller/upgrade-merchant
```

atau route dashboard ekuivalen seperti `/dashboard/...`.

### Admin

```text
/admin
/admin/verifikasi
/admin/laporan
/admin/produk
/admin/pengguna
/admin/kategori
/admin/audit
```

---

## 4. Master Public Discovery Flow

### Goal

Pengguna menemukan produk relevan, menilai informasi inti, lalu memutuskan membuka detail atau menghubungi penjual.

### Flow

```text
START
  ↓
Open homepage / shared product URL
  ↓
Search keyword OR choose category
  ↓
Browse results
  ↓
Optional filters:
category
location
price
condition
seller verified
COD / pickup / delivery
  ↓
Open product
  ↓
Evaluate:
photo
price
condition
stock
location
fulfillment
seller reputation
verification
  ↓
Decision
  ├── Contact via WhatsApp
  ├── Save favorite [login]
  ├── View seller profile
  ├── Report
  └── Back to results
```

### Required UX behavior

- Search must remain easy to reach.
- Query/filter state should survive detail → back navigation.
- Mobile complex filters use bottom sheet.
- Active filter chips can be removed individually.
- No-result state offers reset or broaden-location action.
- Public list response should use main photo only to reduce mobile payload.

### Failure states

```text
No result
→ keep query
→ show active filters
→ suggest reset / broader location / alternative category

Search error
→ keep query/filter
→ retry

Product unavailable
→ show unavailable state
→ do not silently redirect
```

---

## 5. Homepage Discovery Flow

### Mobile

```text
Open /
  ↓
Compact hero
  ↓
Search
  ↓
Categories
  ↓
UMKM product grid
  ↓
Pasar Bawean latest
  ↓
Trust/safety information
  ↓
Seller CTA
```

Rules:

- hero approximately 160–190 px;
- product/app name, not abstract slogan;
- UMKM products use 2 columns;
- bottom nav exists below 768 px;
- product content appears early so home feels like a marketplace, not a promo landing page.

### Desktop

```text
Header + dominant search
  ↓
Hero
  ↓
Categories
  ↓
Products
```

Rules:

- preserve mobile information hierarchy;
- max container 1200 px;
- max 4 product columns;
- seller CTA remains secondary to search/discovery.

---

## 6. Katalog UMKM Flow

### Eligibility

Only:

```text
seller_type = merchant
AND
verification_status = verified
```

may publish `listing_space=umkm`.

### Buyer flow

```text
Open /umkm
  ↓
Browse UMKM product grid
  ↓
Filter/search
  ↓
Open product
  ↓
See seller verification + reputation
  ↓
Contact / view seller
```

### Guardrails

- UMKM product does not inherit 30-day Pasar expiry.
- Merchant badge only appears from server-side verified state.
- Merchant pending/rejected may still sell personally in Pasar Bawean.

---

## 7. Pasar Bawean Buyer Flow

### Presentation

Pasar Bawean uses a vertical list rather than an UMKM-style grid because comparison focuses on:

- condition;
- location;
- posting/update time;
- seller reputation;
- availability.

### Flow

```text
Open /pasar
  ↓
See latest local listings
  ↓
Search/filter
  ↓
Open listing
  ↓
Check:
actual photo
condition
defect/completeness notes
price
location
posting/update time
seller reputation
fulfillment
safety guidance
  ↓
Contact via WhatsApp
```

### Used-item requirement

A used item must not publish without condition notes required by the product rules.

---

## 8. Product Detail → WhatsApp Flow

### Guest is allowed

Login is not required to contact a seller.

### Flow

```text
Open product detail
  ↓
Read product information
  ↓
Review seller/location/reputation
  ↓
Tap "Hubungi via WhatsApp"
  ↓
POST public contact endpoint
  ↓
Server validates active/contactable state
  ↓
Create contact_click
  user_id = nullable
  ↓
Build URL-encoded WhatsApp message:
product name
listing code/reference
product URL
  ↓
Redirect/open WhatsApp
```

### Security rules

- seller phone should not be exposed directly in product-list HTML;
- contact endpoint is rate-limited;
- WhatsApp message contents are not stored;
- contact list/chat contents are not stored;
- only non-sensitive event properties are logged.

### Unavailable product

For `sold` or `out_of_stock`:

```text
CTA
→ disabled
OR
→ explicit warning before contact
```

depending on the final implementation pattern.

---

## 9. Guest → Account Registration Flow

### Entry triggers

User may reach registration from:

- Jual;
- favorite;
- review/rating;
- merchant upgrade;
- other identity-required actions.

### Flow

```text
Guest chooses identity-required action
  ↓
Redirect to register/login
  ↓
Register:
name
phone/WhatsApp or supported auth field
password
district
village
policy consent
  ↓
Validate
  ↓
Normalize phone
  ↓
Reject duplicate
  ↓
Store consent timestamp
  ↓
Account created
  ↓
Continue original intent where technically safe
```

### Open decision

Primary production authentication channel is not yet fully locked in source documents. Do not hard-code an unapproved OTP/provider decision.

---

## 10. Member → Personal Seller Activation Flow

### Goal

A normal member activates selling capability without creating a second account.

### Flow

```text
Member taps "Jual"
  ↓
Check seller profile
  ├── exists → seller dashboard / create listing
  └── missing
       ↓
       Complete required seller profile
       ↓
       Accept seller policy
       ↓
       Create seller_profile
       seller_type=personal
       ↓
       Continue to product creation
```

### Important identity rule

Merchant is not a separate authentication account.

Selling capability comes from `seller_profile`.

---

## 11. Personal Seller → Create Pasar Listing

### Normal listing

```text
Seller opens create listing
  ↓
Select listing space = Pasar Bawean
  ↓
Select category
  ↓
Complete the single-page product form
  ↓
Explicitly select Simpan Draft when the listing is not ready to publish
  ↓
Validate
  ↓
Risk-category check
  ↓
Normal category?
  ├── YES
  │    ↓
  │    Publish immediately
  │    status=active
  │    published_at=now
  │    expires_at=now+30 days
  │
  └── NO / category requires review
       ↓
       collect required field/evidence
       ↓
       pending/review flow according to configurable category rule
```

### Required listing data

At minimum as required by product/database rules:

- photos;
- title;
- category;
- price;
- condition;
- description;
- stock/status;
- district/village;
- fulfillment;
- payment/transaction information relevant to v1.

### Upload behavior

- draft is saved through the explicit **Simpan Draft** action;
- upload failure does not erase other fields;
- invalid file is rejected;
- image requirement follows listing rule;
- used goods require actual photos.

### Direct-publish clarification

Baseline database decision:

**Personal Pasar listings publish immediately after content validation.**

Exception:

**A risk category may require additional fields/evidence or review when configurable category policy says so.**

---

## 12. Seller Listing Lifecycle

### State flow

```text
draft
  ↓
active  ← normal Pasar publish
  ↓
├── sold
├── out_of_stock
├── archived
├── expired
└── suspended
```

Depending on risk/review configuration, a review-related branch may exist according to PRD/category policy.

### Seller actions

```text
active
├── edit
├── change stock
├── mark sold
├── archive
└── renew when allowed
```

### 30-day Pasar expiry

```text
active
  ↓ 30 days
expired
  ↓ seller confirms data still valid
renew
  ↓
active
expires_at = now + 30 days
renewed_at = now
```

### Automatic system behavior

```text
Daily 00:15 WIB
  ↓
Find:
listing_space=pasar
status=active
expires_at<=now
  ↓
Set expired
```

H-3 expiry reminder runs daily.

---

## 13. Seller Marks Product Sold

```text
Seller dashboard
  ↓
Choose active listing
  ↓
Mark "Terjual"
  ↓
Confirm
  ↓
status=sold
  ↓
Public active search excludes listing
  ↓
Detail/card show sold state when reached directly
  ↓
Contact CTA disabled/warned
  ↓
Listing remains in seller history/dashboard
```

---

## 14. Seller Archives Listing

```text
Seller chooses Archive
  ↓
Authorization check
  ↓
status=archived
  ↓
Listing becomes non-public
  ↓
Data retained
```

Archive is not equivalent to hard delete.

---

## 15. Seller Dashboard Flow

### Goal

Dashboard acts as a work queue.

### Flow

```text
Open seller dashboard
  ↓
See:
listings by status
items requiring action
expiry warnings
moderation notices
basic metrics where useful
  ↓
Primary actions:
add listing
edit/revise
update stock
mark sold
archive
renew
upgrade merchant
```

### UI rule

No decorative chart in v1 unless metric directly supports an operational decision.

---

## 16. Personal Seller → Merchant Upgrade

### Flow

```text
Personal seller
  ↓
Choose "Upgrade Merchant"
  ↓
Read benefits/requirements
  ↓
Fill merchant application:
business name
owner/contact
business category
description
district
village/address
service area
supporting evidence where required
  ↓
Validate
  ↓
Store documents privately
  ↓
Create verification_request
status=pending
  ↓
Seller sees progress
```

DEC-026 mewajibkan minimal satu bukti usaha, tetapi tidak mewajibkan NIB atau
KTP. Bukti dapat berupa izin/surat usaha atau foto aktivitas/tempat usaha dan
tidak menghasilkan approval otomatis.

### Admin processing

```text
pending
  ↓ admin opens/claims
reviewing
  ↓
├── approved
├── revision_required → seller memperbaiki dan mengirim ulang request yang sama ke pending
└── rejected
```

### On approved

```text
seller_type = merchant
verification_status = verified
verified_by = admin
verified_at = now
  ↓
Merchant badge becomes visible
  ↓
Seller gains UMKM publishing capability
```

### On rejected

```text
Seller remains personal seller
  ↓
Pasar selling capability remains
  ↓
Admin reason visible in actionable language
  ↓
Pengajuan ditutup sebagai histori terminal; tidak ada pengajuan ulang pada workflow v1
```

### Security

Supporting documents:

- private storage;
- authorization restricted to the owning seller and active admins;
- short-lived signed URL if exposed to authorized admin;
- never appear in public seller profile.

---

## 17. Merchant → Publish UMKM Product

```text
Merchant opens create product
  ↓
Select Katalog UMKM
  ↓
Server checks:
seller_type=merchant
verification_status=verified
  ↓
Eligible?
  ├── NO → reject publish
  └── YES
       ↓
       complete product form
       ↓
       validate
       ↓
       publish UMKM
```

### Important

UMKM product does **not** use Pasar's automatic 30-day expiry.

---

## 18. Favorite Flow

### Requires login

```text
Guest taps Favorite
  ↓
Login/register required
```

For logged-in user:

```text
Tap favorite
  ↓
POST favorite
  ↓
user_id from authenticated session
  ↓
unique(user_id, product_id)
  ↓
UI state updates
```

Removing favorite reverses the relationship.

---

## 19. Rating / Review Flow

### Source note

The PRD and Database Design differ in some review-detail mechanics. `AGENTS.md` governs which implementation becomes canonical. This file preserves only the supported common flow and flags unresolved differences rather than inventing a merged rule.

### Common baseline

```text
Guest
→ cannot submit rating

Logged-in member
  ↓
Open eligible seller/product context
  ↓
Submit rating
  ↓
Server identifies reviewer from session
  ↓
Validate rating 1..5
  ↓
Enforce uniqueness rule
  ↓
Save/update
  ↓
Recalculate seller rating cache
```

### Trust language

Never label community rating as “verified purchase” because payment/order does not happen inside the platform.

### Product-owner reconciliation required

PRD describes eligibility tied to prior WhatsApp-contact timing and product context, while Database Design simplifies persistence to one active rating per user per seller. Final review-flow behavior must be locked before implementation of P1 review features.

---

## 20. Reporting Flow

### Locked clarification

PRD/Style Guide state that reporting requires login, while the newer Database Design explicitly allows **guest reports** to make illegal-item reporting easier, with CAPTCHA, rate limiting, and nullable `reporter_user_id`.

DEC-035, DEC-036, and CONFLICT-001 lock the newer database direction: authenticated users may report supported targets, while guests may use the restricted high-risk product-report path.

### Canonical implementation direction

```text
Product/seller detail
  ↓
Tap "Laporkan"
  ↓
Authenticated?
  ├── YES → reporter_user_id from session
  └── NO  → guest high-risk report path
              CAPTCHA
              rate limit
              optional follow-up contact
  ↓
Select structured reason
  ↓
Write narrative
  ↓
Optional private evidence
  ↓
Consent/accuracy acknowledgement
  ↓
Submit
  ↓
System creates report number
  ↓
Initial priority/status
  ↓
Show report confirmation/status path
```

### Illegal-item report

```text
reason = illegal_item
  ↓
priority = urgent
  ↓
notify admin
  ↓
NO automatic declaration that item is illegal
  ↓
human review required
```

### Privacy

- reported seller must not see reporter identity;
- evidence is private;
- admin internal notes are not exposed publicly;
- raw IP and IP fingerprint are not persisted by the Phase 8 report flow.

---

## 21. Reporter Status Tracking

```text
Report submitted
  ↓
Show report number
  ↓
Status:
pending
→ reviewing
→ resolved / rejected
```

User-facing status must not expose internal admin notes.

Canonical presentation is: `pending` = **Menunggu ditinjau** (danger/merah), `reviewing` = **Sedang ditinjau** (warning/kuning), `resolved` = **Selesai ditinjau** (success/hijau), dan `rejected` = **Ditolak** (neutral/abu-abu). Tidak ada status laporan `closed`.

Every report transition creates history.

---

## 22. Admin Report Moderation Flow

```text
Admin opens report queue
  ↓
Sort/filter by:
priority
age
status
reason
target type
  ↓
Open case
  ↓
Review:
evidence
seller
listing
status history
  ↓
Choose Phase 8 action
  ├── no target action
  ├── temporarily suspend the report's product
  └── restore an eligible report-linked product suspension
  ↓
Reason required
  ↓
Single transaction:
update target/report
create report status history
create moderation action
  ↓
Notify relevant user
```

### Safety rule

A report count alone must not automatically ban a seller.

General product moderation dan seller suspension tersedia pada Phase 9.1–9.3 melalui `/admin`, dengan reason code, pesan aman untuk subjek, catatan internal terpisah, row lock, dan audit append-only. Phase 9.4–9.6 menambahkan account suspend/restore, super-admin block/unblock, pencabutan verifikasi merchant, dan satu banding per enforcement. Produk/seller/merchant memakai banding mandiri untuk pengguna aktif. Banding akun suspended/blocked dicatat operator atas target canonical sesuai DEC-049, tanpa login khusus atau pemulihan otomatis. Policy-specific enforcement tetap scope Phase 9.7+.

Pencabutan merchant mempertahankan `seller_type=merchant`, histori verifikasi,
dan audit canonical. Sesuai DEC-050, akun aktif dengan seller aktif dapat
mengajukan verifikasi baru setelah pencabutan. Pengajuan tersebut membuat
request baru berstatus pending dan selalu kembali ke review manual; pengajuan
lama tidak digunakan ulang dan verifikasi tidak dipulihkan otomatis.

Pengguna terdampak melihat kategori alasan yang ramah dan pesan untuk subjek.
Catatan internal, identitas reporter, serta bukti laporan tidak ditampilkan.
Reason laporan `illegal_item` hanya memprioritaskan review manusia dan tidak
otomatis menyatakan produk melanggar.

---

## 23. Admin Merchant Verification Flow

```text
Admin opens verification queue
  ↓
Sort by status/submission time/SLA
  ↓
Open application
  ↓
View business data
  ↓
Authorized access to private document
  ↓
Decision:
approve
reject
request revision where supported
  ↓
Reason required
  ↓
Audit actor/time/decision
```

### Approve

```text
verification_request=approved
seller_type=merchant
verification_status=verified
verified_by=current_admin
verified_at=now
```

Changes should be atomic.

### Revoke

```text
verified
  ↓ admin manually revokes
unverified
  ↓
moderation_action required
```

---

## 24. Admin Dashboard Flow

```text
Open /admin
  ↓
See operational summary
  ↓
Each summary metric links to filtered queue
  ↓
Prioritize:
urgent reports
verification SLA
pending/review items
security-sensitive actions
  ↓
Take audited action
```

### Dashboard rules

- queue and SLA first;
- no meaningless decorative charts;
- sensitive information only for authorized role;
- moderator and super-admin capabilities must remain separated;
- server-side authorization is mandatory.

---

## 25. Admin Category / Risk Rule Flow

```text
Admin opens categories
  ↓
Create/edit category
  ↓
Set:
market scope
active state
risk/review behavior
required fields where supported
  ↓
Validate dependency
  ↓
Save
```

### Category safety

If category is already used:

```text
Delete request
  ↓
Reject deletion
OR
deactivate category
```

Do not break existing listings.

---

## 26. System Expiry Flow

```text
Scheduler runs daily 00:15 WIB
  ↓
Query:
listing_space=pasar
status=active
expires_at<=now
  ↓
Update → expired
```

### Reminder

```text
Daily
  ↓
Find active Pasar listings at H-3
  ↓
Notify seller
```

---

## 27. System Rating Recalculation Flow

```text
Rating submitted/updated
  ↓
Recalculate cache event-driven
```

and reconciliation:

```text
Nightly job
  ↓
Recalculate rating_average
rating_count
  ↓
Fix cache drift
```

---

## 28. Critical Error and Recovery Flows

### Product-form network interruption

```text
Connection lost
  ↓
Preserve latest saved draft
  ↓
Show connection feedback
  ↓
Allow resume
```

### Image upload failure

```text
Upload fails
  ↓
Show file-level error
  ↓
Do not erase other form fields
  ↓
Retry
```

### Search no result

```text
0 results
  ↓
Preserve query
  ↓
Show active filters
  ↓
Offer:
reset filter
broaden location
alternative category
```

### Permission denied

```text
Unauthorized action
  ↓
403/404-safe response
  ↓
Do not expose target data
  ↓
No mutation occurs
```

---

## 29. State Maps

### Product — implementation baseline

```text
draft
├── active
└── review path if category rule requires it

active
├── sold
├── out_of_stock
├── expired
├── suspended
└── archived

out_of_stock
├── active
└── archived

expired
└── active after renewal/confirmation

suspended
└── restored according to admin decision
```

Do not invent unsupported transitions when implementing enums/services.

### Verification

```text
unverified
  ↓ submit
pending
  ↓ admin opens
reviewing
  ├── approved → verified
  ├── revision_required → seller memperbaiki → pending
  └── rejected

verified
  ↓ manual revocation
unverified
```

### Report

```text
pending
  ↓
reviewing
  ├── resolved
  └── rejected
```

---

## 30. Flow-to-Requirement Traceability

| Flow | Primary requirement families |
| --- | --- |
| Public discovery | DISC-01..DISC-09 |
| Product detail | PROD-01..PROD-05 |
| WhatsApp contact | CONTACT-01..CONTACT-04 |
| Account/auth | AUTH-01..AUTH-07 |
| Seller activation/listing | SELL-01..SELL-10 |
| Pasar Bawean | MARKET-01..MARKET-05 |
| Merchant upgrade | VERIFY-01..VERIFY-06 |
| Reputation | TRUST-01..TRUST-05 |
| Reporting/moderation | REPORT-01..REPORT-08 |
| Admin operations | ADMIN-01..ADMIN-08 |

Requirement IDs must not be casually renamed once implementation begins.

---

## 31. Acceptance Flow Matrix

### P0 critical

1. Guest searches product, filters location/COD, opens detail.
2. Guest contacts seller via WhatsApp.
3. New seller activates selling and publishes used Pasar listing.
4. Seller marks listing sold.
5. Seller submits merchant verification.
6. Admin processes/revises/decides merchant verification.
7. User submits report with evidence.
8. Moderator cannot elevate themselves to super admin.
9. User cannot edit another seller's listing.
10. Invalid/spoofed upload is rejected.
11. Listing draft survives interrupted connection.
12. No-result search provides recovery.
13. Keyboard user can complete discovery → WhatsApp.
14. Shared active product has correct social metadata.
15. Backup restore works in staging.

---

## 32. Mobile Interaction Rules Per Flow

### Discovery

- inline common chips;
- complex filters in bottom sheet;
- UMKM 2-column grid;
- Pasar vertical list.

### Detail

- sticky WhatsApp CTA;
- must not cover content or bottom nav.

### Seller form

- single-page, mobile-first structure;
- persistent labels;
- explicit **Simpan Draft** action;
- upload progress/error state.

### Reporting

- structured reasons;
- concise form;
- confirmation after success.

### Admin

Admin is desktop-oriented, but tablet layout may convert wide tables to operational lists.

---

## 33. Analytics Touchpoints

Only non-sensitive events should be captured.

### Relevant events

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

### Never capture in analytics

- phone number;
- full address;
- private documents;
- evidence contents;
- password/token;
- WhatsApp conversation contents;
- unrestricted free-form sensitive data.

---

## 34. Open Flow Decisions

These source-supported gaps must be resolved before production implementation is locked:

| ID | Decision | Flow impact |
| --- | --- | --- |
| UF-01 | Main login/verification channel | Registration, recovery, sensitive profile change |
| UF-02 | Guest reporting final decision | Report entry/access rule |
| UF-03 | Final review eligibility model | Rating/review P1 flow |
| UF-04 | Merchant document minimum | RESOLVED by DEC-026: at least one business evidence; NIB/KTP not mandatory |
| UF-05 | Restricted/prohibited goods policy | Listing risk path and reporting |
| UF-06 | Pasar renewal frequency/limits | Expired → active flow |
| UF-07 | Official operator/SLA ownership | Report and verification status messaging |

Do not invent final values.

Record final decisions in `docs/DECISION_LOG.md`.

---

## 35. User Flow Definition of Done

A user flow is implementation-ready only when:

- entry point is known;
- actor/access level is known;
- happy path is documented;
- validation and permission are documented;
- loading/empty/error/success states are covered;
- mobile behavior is covered;
- data writes are known;
- security/privacy impacts are known;
- audit/event behavior is known where relevant;
- acceptance criteria are traceable;
- unresolved decisions are explicitly flagged instead of guessed.

---

## 36. Implementation Handoff

After this document is accepted, the next engineering document should be:

```text
TECHNICAL_SPEC.md
```

That file should translate:

```text
PRD
+ DATABASE
+ DESIGN_SYSTEM
+ USER_FLOW
```

into the concrete Laravel application architecture, module boundaries, routes/controllers/services/policies, auth strategy, storage, queue/cache, security, testing, PWA/SEO, CI/CD, deployment, observability, and environment strategy.

Do not generate the sprint/backlog before technical architecture and unresolved P0 decisions have been reviewed.
