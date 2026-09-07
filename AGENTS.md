# AGENTS.md — Bawean Marketplace

**Version:** 1.1  
**Status:** Audited baseline for repository setup  
**Last audit:** 5 September 2026

> **Purpose:** aturan kerja utama untuk AI coding agent, developer, reviewer, dan maintainer Bawean Marketplace.
>
> File ini **bukan pengganti PRD, Database Design, atau Style Guide**. Fungsinya adalah memastikan seluruh implementasi membaca sumber yang sama, tidak mengarang requirement, tidak memperbesar scope tanpa keputusan, dan tetap konsisten dari awal sampai production.

---

## 1. Project Identity

**Product:** Bawean Marketplace  
**Type:** Web marketplace lokal responsif + Progressive Web App (PWA)  
**Primary users:** pembeli/pengunjung, pengguna pribadi/penjual, UMKM/merchant, moderator/admin  
**Primary context:** Pulau Bawean — Sangkapura dan Tambak  
**Release target:** produk siap pakai, bukan mockup/prototype semata

### Product promise

Pengguna harus dapat menemukan produk Bawean yang relevan, memahami informasi penting dan kredibilitas penjual, lalu memulai kontak transaksi melalui WhatsApp dengan friksi rendah.

### Product principles

1. **Local-first**
2. **Buyer-first**
3. **Mobile-first**
4. **Trust before scale**
5. **WhatsApp-compatible**
6. **Two markets, one identity**
7. **Human-operated trust decisions**
8. **Simple before complex**

---

## 2. Mandatory Source Documents

Sebelum mengimplementasikan fitur, agent/developer wajib membaca dokumen sumber yang relevan.

### Current source files

1. `PRD_BAWEAN_MARKETPLACE_V1.0(1).docx`
2. `DATABASE_DESIGN_BAWEAN_MARKETPLACE_V1.0(1).docx`
3. `STYLE_GUIDE_WIREFRAME_BAWEAN_MARKETPLACE_V1.0(1).docx`
4. `PROPOSAL_BAWEAN_MARKETPLACE_REVISI_SURVEI(1).docx`

### Planned repository documentation

Dokumen berikut akan dibuat bertahap dari source files di atas:

```text
docs/
├── PRD.md
├── DATABASE.md
├── DESIGN_SYSTEM.md
├── USER_FLOW.md
├── TECHNICAL_SPEC.md
├── IMPLEMENTATION_PLAN.md
└── DECISION_LOG.md
```

Saat versi Markdown sudah dibuat dan diaudit, gunakan versi Markdown sebagai referensi kerja harian sambil mempertahankan dokumen `.docx` sebagai baseline sumber.

---

## 3. Source-of-Truth Hierarchy

Jangan menyelesaikan konflik dokumen dengan asumsi sendiri.

Gunakan urutan berikut.

### 3.1 Product behavior and scope

1. Keputusan terbaru Product Owner yang sudah dicatat pada `docs/DECISION_LOG.md`.
2. Keputusan produk yang secara eksplisit diberi status **dikunci** pada dokumen spesialis yang dibuat setelah PRD, selama keputusan tersebut memang merupakan hasil wawancara/keputusan Product Owner.
3. `docs/PRD.md` / PRD v1.0 sebagai baseline kebutuhan produk secara menyeluruh.
4. Dokumen spesialis (`DATABASE.md`, `DESIGN_SYSTEM.md`, dan dokumen turunannya) untuk detail domain masing-masing.
5. Proposal hanya untuk konteks masalah, validasi kebutuhan, target inovasi, dan narasi lomba.

**Penting:** Database Design v1.0 menyatakan dirinya dibuat setelah PRD, User Flow, Sitemap, Style Guide, dan Wireframe serta memuat beberapa **keputusan produk yang dikunci** dari wawancara pengguna/Product Owner. Keputusan eksplisit tersebut boleh memperjelas atau menggantikan detail PRD yang lebih lama pada topik yang sama. Jangan memperluas aturan ini menjadi izin untuk mengubah requirement lain secara bebas.

Contoh keputusan terkunci yang saat ini berlaku:
- klik WhatsApp boleh tanpa login;
- listing pribadi langsung tayang setelah validasi kecuali rule kategori berisiko mengharuskan review;
- verifikasi merchant manual;
- rating hanya dapat diberikan akun login;
- listing Pasar Bawean aktif 30 hari.

### 3.2 Database and persistence

1. Keputusan terbaru pada `docs/DECISION_LOG.md`.
2. Keputusan produk terkunci yang relevan.
3. Database Design v1.0 untuk schema, relasi, constraint, index, lifecycle persistence, model status, scheduler, policy, dan detail teknis data.
4. PRD v1.0 untuk intent/requirement produk yang tidak digantikan oleh keputusan terkunci.
5. Technical specification yang nantinya dibuat untuk implementasi aplikasi di atas model data tersebut.

Database tidak boleh mengubah perilaku produk secara diam-diam. Jika Database Design dan PRD berbeda tetapi Database Design secara eksplisit menyebut keputusan wawancara/produk yang dikunci, tandai sebagai **clarification/override yang disengaja**. Jika tidak eksplisit, perlakukan sebagai konflik dan minta keputusan.

### 3.3 UI and visual implementation

1. Keputusan terbaru Product Owner pada `docs/DECISION_LOG.md`
2. `docs/DESIGN_SYSTEM.md`
3. `STYLE_GUIDE_WIREFRAME_BAWEAN_MARKETPLACE_V1.0(1).docx`
4. Bagian UX/UI dalam PRD

**Catatan penting:** Style Guide + Wireframe adalah baseline desain khusus yang dibuat setelah kebutuhan produk dan wawancara desain pemilik produk. Jika token visual pada PRD berbeda dengan Style Guide, **ikuti Style Guide** untuk implementasi UI sampai Product Owner memutuskan sebaliknya.

### 3.4 When a conflict remains unresolved

STOP.

Do not guess.

Catat konflik dengan format:

```text
CONFLICT:
- Topic:
- Source A:
- Source B:
- Implementation impact:
- Recommended interpretation:
- Product Owner decision required: yes
```

Jangan mengubah perilaku produk sebelum keputusan dibuat.

---

## 4. Locked MVP Decisions

Keputusan berikut dianggap terkunci untuk baseline v1.0.

### Marketplace structure

Bawean Marketplace memiliki dua ruang pasar:

1. **Katalog UMKM**
   - untuk merchant/usaha lokal
   - merchant melalui verifikasi manual

2. **Pasar Bawean**
   - untuk akun pribadi
   - barang baru/bekas
   - listing pribadi tidak memerlukan approval admin sebelum tayang
   - listing aktif selama **30 hari**
   - listing dapat diperpanjang sesuai rule produk

### Transaction model

Bawean Marketplace v1 adalah **discovery + trust layer**.

Platform membantu pengguna:

```text
discover
→ compare
→ assess seller/product trust
→ contact seller
```

Transaksi kemudian diselesaikan di luar platform.

### WhatsApp

- Pengunjung boleh membuka CTA WhatsApp **tanpa login**
- Deep link memakai nomor yang dinormalisasi
- Pesan dapat memuat nama/kode/link listing
- Isi percakapan WhatsApp **tidak disimpan**
- Endpoint/event kontak publik harus tetap dapat diberi rate limit dan analytics sesuai allowlist

### Login requirements

Katalog dan detail publik dapat dilihat tanpa login.

Login diperlukan untuk aksi yang membutuhkan identitas, termasuk:

- menjual/mengelola listing
- favorit
- memberikan/mengubah rating
- pengajuan merchant/verifikasi
- laporan sesuai aturan produk yang berlaku

### Merchant

- Merchant bukan akun autentikasi terpisah
- Pengguna non-admin tetap satu akun member
- Kemampuan menjual berasal dari seller profile
- Status merchant berasal dari seller type / verification status
- Badge merchant hanya muncul setelah verifikasi admin disetujui

### Rating

- Rating dapat dibaca publik
- Memberikan/mengubah rating membutuhkan login
- Satu rating aktif per akun terhadap penjual sesuai rule database

### Moderation

- Listing pribadi tidak menunggu persetujuan admin
- Moderasi dilakukan melalui sistem laporan dan tindakan admin
- Laporan barang ilegal/berbahaya harus diprioritaskan sesuai rule trust & safety
- Tindakan sensitif harus meninggalkan audit trail

---

## 5. Explicitly Out of Scope for v1

Jangan mengimplementasikan fitur berikut kecuali Product Owner mengubah scope dan mencatatnya di Decision Log:

- cart / keranjang
- order management sebagai transaksi platform
- payment gateway
- wallet
- escrow / rekening bersama
- refund / settlement
- integrated courier / ongkir otomatis penuh
- internal live chat
- native mobile app
- AI recommendation engine
- automated ads system
- microservices

Jangan menambahkan fitur hanya karena “marketplace biasanya punya”.

Bawean Marketplace v1 **bukan mini Tokopedia/Shopee**.

---

## 6. Required Technology Direction

Baseline teknis:

```text
Application : Laravel monolith
UI          : Blade + Tailwind CSS + Alpine.js
Database    : MySQL / MariaDB
Search      : database full-text / structured indexes for v1
PWA         : responsive installable web app
Storage     : public/private separation; S3-compatible object storage where available
Queue/cache : Redis where available, database fallback for pilot
Deployment  : HTTPS + reverse proxy + staging + production + CI/CD
```

### Canonical local runtime

- Jalankan PHP melalui `.local/php/php.exe` (PHP 8.4.x), bukan instalasi PHP global.
- Gunakan MySQL 8.4.11 pada `127.0.0.1:3307`; jangan gunakan instance MySQL 8.0 pada port 3306.
- Database development adalah `bawean_marketplace` dan database test adalah `bawean_marketplace_test`.
- Operasi migration destruktif hanya boleh dijalankan pada database test yang sudah diverifikasi.

### Architecture rule

**Do not start with microservices.**

Pisahkan domain melalui module/service boundaries di dalam monolith sehingga struktur tetap jelas tanpa menambah kompleksitas infrastruktur.

### Domain boundaries

Gunakan pembagian tanggung jawab berikut sebagai acuan:

```text
Identity
├── authentication
├── role / permission
├── profile
├── consent
└── account status

Catalog
├── categories
├── products
├── images
├── location
├── search
└── filters

Merchant
├── seller/business profile
├── upgrade merchant
└── verification lifecycle

Trust & Safety
├── reviews
├── reports
├── moderation actions
├── appeals / review process
└── audit trail

Engagement
├── favorites
├── WhatsApp contact events
├── notifications
└── allowed analytics events

Admin
├── verification queue
├── report queue
├── category management
├── user/listing operations
└── audited cross-domain actions
```

### Boundary restrictions

- Identity tidak boleh mengubah listing dengan bypass domain rule.
- Catalog tidak boleh menetapkan merchant sebagai verified dari input seller.
- Merchant tidak boleh mengekspos dokumen verifikasi melalui public URL.
- Trust & Safety tidak boleh menghapus jejak keputusan penting dengan hard delete.
- Engagement tidak boleh menyimpan isi percakapan WhatsApp.
- Admin tidak boleh bypass policy tanpa alasan/tindakan yang diaudit.

---

## 7. Database Rules

Database Design v1.0 adalah baseline persistence.

### Core principles

- Gunakan relational integrity.
- Foreign key, unique constraint, index, dan validation harus sesuai specification.
- Harga disimpan sebagai integer Rupiah, bukan floating point.
- Nomor WhatsApp dinormalisasi ke format yang ditetapkan aplikasi sebelum disimpan.
- Database menyimpan path/metadata media; file tidak disimpan sebagai blob tanpa requirement.
- Dokumen merchant/bukti sensitif berada di private storage.
- Soft delete digunakan pada entitas yang ditentukan specification.
- Laporan dan audit tidak boleh dapat dihapus sembarangan dari panel biasa.

### Pasar Bawean expiry

Untuk listing `Pasar Bawean`:

```text
published/active
→ expires_at = 30 days
→ scheduled expiration
→ expired
```

Listing UMKM tidak otomatis kedaluwarsa dengan aturan 30 hari.

### Query quality

- Hindari N+1 query.
- Gunakan eager loading untuk data yang memang dibutuhkan oleh listing/card.
- Index harus mengikuti pola browse/filter utama: status, market space, category, location, price, expiry.
- Jangan menambah query berat ke critical public path tanpa alasan.

---

## 8. UI / Design Rules

UI harus mengikuti dedicated Style Guide + Wireframe.

### Visual direction

UI harus terasa:

- modern
- clean
- practical
- trustworthy
- light
- local through content
- seperti startup lokal yang matang
- commerce-first, bukan landing page lomba

UI tidak boleh terasa:

- seperti halaman instansi pemerintah
- seperti template marketplace generik
- seperti hasil generator AI
- terlalu futuristik
- terlalu dekoratif
- penuh slogan

### Canonical color tokens

Gunakan token dari Style Guide, bukan warna improvisasi.

```text
Primary 800 : #145A3B
Primary 700 : #176B46
Primary 600 : #1F7A50
Primary 100 : #DDF3E7
Primary 50  : #F0F9F4

Teal 700    : #0F6B72
Gold 600    : #B7791F

Ink         : #17211D
Muted       : #5F6B66
Border      : #D9E2DD
Surface     : #F6F8F7
Danger      : #B42318
```

Do not create new brand colors without a documented reason.

### Typography

Preferred:

```text
Plus Jakarta Sans
fallback: Inter
fallback: system sans-serif
```

Rules:

- satu keluarga font utama
- sentence case
- no negative letter spacing
- body panjang minimum 16 px
- metadata/UI compact boleh 13–14 px sesuai specification
- harga dan lokasi tidak boleh terpotong pada product card

### Icons

Gunakan **Lucide Icons** secara konsisten.

- common: 20 px
- metadata: 16 px
- bottom navigation: 24 px
- icon-only controls wajib accessible label
- jangan membuat ikon dekoratif dari elemen logo

---

## 9. Mobile-First Rules

Baseline pertama adalah **360 × 800 px**.

Desktop adalah perluasan layout, bukan pengalaman produk yang berbeda.

### Responsive behavior

```text
360–639
- 4 columns
- 16 px gutter
- bottom navigation
- filter = bottom sheet
- UMKM grid = 2 columns
- Pasar Bawean = vertical list

640–767
- 6 columns
- 20 px gutter
- bottom nav remains

768–1023
- 8 columns
- 24 px gutter
- top navigation
- filter drawer
- UMKM grid = 3 columns
- form may use 2 columns

1024–1279
- 12 columns
- 24 px gutter
- sidebar filter
- UMKM grid = 4 columns
- fixed dashboard sidebar

>=1280
- 12 columns
- max container 1200 px
- extra space becomes margin
```

### Spacing

```text
space-1  = 4px
space-2  = 8px
space-3  = 12px
space-4  = 16px
space-6  = 24px
space-8  = 32px
space-12 = 48px
```

### Shape

```text
radius-sm = 6px
radius-md = 8px
```

Do not turn every element into a pill.

### Touch

- minimum touch target: **44 × 44 px**
- primary CTA: **48–52 px** height

---

## 10. Anti-AI Design Guardrails

These rules are mandatory.

### Never use as default

- giant generic hero
- large decorative gradients
- glowing orb
- glassmorphism
- floating card everywhere
- nested card inside card
- excessive rounded pills
- shadow on every product card
- decorative icon for every sentence
- fake analytics charts
- generic stock beach photography as product imagery
- lorem ipsum
- uniform fake prices
- excessive hover animation
- “revolusi ekosistem digital”-style marketing copy

### Prefer

- search/category/product visible early
- real or clearly-marked demonstration products
- Bawean-specific locations and data
- product photography that helps purchase decisions
- full-width/unframed sections where appropriate
- cards only for repeatable content units
- divider + spacing instead of heavy shadow
- one clear primary action per context
- compact operational admin queues
- realistic empty/loading/error states
- motion around 120–200 ms only for useful feedback

---

## 11. Core Component Rules

### Product card

Information order:

```text
photo
→ product name
→ price
→ location
→ rating/reputation
```

Rules:

- photo ratio 4:3
- product name max 2 lines
- do not hide price/location
- verification badge is subtle
- no long description
- no button overload
- no badge overload
- skeleton/loading state required

### Pasar Bawean row

Show decision-useful information:

- photo
- condition
- price
- location
- posting time
- seller reputation/status where relevant

### Form field

- persistent label
- helper/error below field
- visible focus state
- meaningful server validation feedback
- states: default/focus/filled/error/disabled as relevant

### Report action

- visually secondary to purchase/contact CTA
- use danger treatment carefully
- require appropriate confirmation/feedback
- states: default/confirm/submitting/success

---

## 12. Copy and Content Rules

Interface language is Indonesian.

Tone:

- concise
- natural
- polite
- useful
- concrete

### Prefer

```text
Cari produk di Bawean
Hubungi via WhatsApp
Merchant terverifikasi
Laporkan listing ini
Belum ada produk aktif.
```

### Avoid

```text
Eksplorasi ekosistem produk lokal
Mulai perjalanan transaksi Anda
100% aman
Oops! Tidak ada apa-apa di sini
Revolusi digital Bawean
```

Never claim:

- “100% safe”
- payment protection that does not exist
- platform-guaranteed transaction security
- merchant verification beyond what was actually checked

---

## 13. Accessibility Requirements

Accessibility is a release requirement, not optional polish.

Minimum:

- WCAG AA contrast for normal text/components
- status not communicated only through color
- keyboard operability
- visible focus
- logical focus order
- meaningful alt text for product photos
- decorative images use empty alt
- persistent form labels
- helper/error association
- modal focus trap
- Escape closes modal where appropriate
- focus returns to trigger
- minimum 44 × 44 px touch target
- 200% browser zoom must not break critical flows

---

## 14. Security Rules

Security-sensitive behavior must be enforced server-side.

### Required

- HTTPS in production
- secure/HttpOnly/SameSite cookies
- CSRF protection
- session rotation after login
- strong framework password hashing
- expiring single-use reset tokens
- policy/gate authorization for object access
- MIME + file signature validation
- image re-encoding where required
- short-lived signed URLs for private documents
- access log for sensitive documents
- rate limiting
- output escaping
- ORM/prepared queries
- clickjacking protection
- MFA for admin before public launch
- permission separation between moderator/super admin
- encrypted backups
- secrets outside repository
- dependency/security scanning before release

### Rate-limit at minimum

- login
- register
- password reset
- WhatsApp redirect/contact endpoint
- report submission
- reviews
- expensive search paths

### Never

- rely only on hidden buttons for authorization
- expose private documents with permanent public URL
- put secrets in git
- log password/token/private document content
- log WhatsApp conversation content
- store PII in analytics
- trust uploaded extension alone
- bypass object ownership checks

---

## 15. Privacy and Analytics

Collect the minimum data needed.

Do not expose exact home addresses or verification documents publicly.

### Never send to analytics

- phone number
- complete address
- password
- document name/content
- evidence content
- free-form private text
- WhatsApp message contents

Only use explicitly allowed analytics properties.

---

## 16. Performance Targets

Public critical paths must be designed against these targets:

```text
LCP mobile p75          <= 2.5s
server response p95     <= 800ms for normal browse/search pilot load
initial app JavaScript  <= 200KB gzip
availability target     99.5% monthly after pilot
```

Images must be:

- responsive
- optimized
- lazy-loaded where appropriate

Product upload baseline:

```text
max photos: 6
max original file: 5 MB / file before compression
```

Do not increase client-side JavaScript without clear user value.

Prefer server-rendered flows and Alpine only where interaction is required.

---

## 17. PWA / SEO Rules

### Public product/store pages

Include as appropriate:

- title
- meta description
- canonical
- Open Graph metadata
- structured data

### Indexing

- sitemap contains active public listings only
- account/admin pages use `noindex`

### PWA

- manifest
- correct app icons
- service worker
- limited public cache/app shell
- clear offline state

**Never silently queue sensitive write actions while offline.**

---

## 18. Testing Requirements

A feature is not done because the UI “works on my machine”.

Every requirement must have:

```text
implementation
+ test
+ acceptance evidence
```

### Minimum testing areas

#### Unit

- policy/permission
- status transitions
- price/location validation
- review eligibility
- report priority
- WhatsApp message builder

#### Feature/integration

- authentication
- seller/listing CRUD
- search/filter
- merchant verification
- reporting/moderation
- private-file access
- admin operations
- 30-day expiry scheduler
- public WhatsApp contact path

#### Security

- IDOR/object authorization
- upload abuse
- brute force/rate limit
- XSS
- CSRF
- privilege escalation
- signed URL expiry

#### Accessibility

- keyboard
- focus
- labels/errors
- contrast
- zoom 200%
- basic screen-reader smoke test

#### Compatibility

Critical flows must work on currently supported:

- Chrome Android
- Safari iOS
- Chrome desktop
- Edge desktop

Do not invent exact browser version policy until it is documented.

---

## 19. Critical Acceptance Scenarios

The implementation must preserve the PRD critical path, including at minimum:

1. guest search + local filter + product detail
2. guest WhatsApp CTA
3. new seller publishes a Pasar Bawean listing
4. seller marks item sold
5. seller submits merchant verification
6. admin processes/revises verification
7. authenticated user submits report with evidence
8. moderator cannot escalate themselves to super admin
9. user cannot edit another seller's product by direct URL
10. spoofed/non-image upload is rejected
11. listing form handles interrupted connection safely
12. zero-result search has useful recovery UI
13. keyboard user can complete search → WhatsApp flow
14. active listing share metadata is correct
15. backup can be restored to staging

When a relevant feature changes, rerun affected acceptance scenarios.

---

## 20. Definition of Done

A task may be marked `done` only if all applicable items are true.

### Functional

- requirement implemented
- business rule respected
- validation implemented
- permission/policy implemented
- error states handled

### UI

- mobile behavior works
- desktop behavior works
- loading state exists when needed
- empty state exists when needed
- error state exists when needed
- disabled/permission state exists when needed
- long-content state checked
- offline state handled where applicable
- no horizontal overflow at 360 px

### Data

- migration works from clean database
- rollback works
- constraints/indexes tested
- seed/factory updated where needed
- no N+1 introduced

### Security

- authorization server-side
- uploads validated
- sensitive data stays private
- no PII/secrets in logs
- important actions audited

### Quality

- automated tests pass
- critical acceptance scenario passes
- accessibility checked
- no unresolved S0/S1 defect

### Documentation

If product behavior changed:

- update PRD
- update Decision Log
- update Database/Technical Spec when affected
- update tests

---

## 21. Severity / Release Rules

```text
S0 Critical
Examples: data leak, auth bypass, broad data loss
Release: NO-GO

S1 High
Examples: cannot publish/contact/moderate, private-file exposure, data corruption
Release: NO-GO unless feature can be safely disabled and Product Owner explicitly approves

S2 Medium
Examples: filter issue, confusing state, one-viewport layout break
Release: only with workaround + owner + scheduled fix

S3 Low
Examples: minor polish/copy/spacing/non-critical analytics
Release: may enter backlog
```

---

## 22. Change-Control Rules

Never silently change product behavior.

For every scope/behavior change:

1. identify affected requirement
2. describe reason
3. assess impact on:
   - UX
   - database
   - backend
   - frontend
   - admin
   - privacy/security
   - analytics
   - tests
4. record decision in `docs/DECISION_LOG.md`
5. update affected documentation
6. update tests
7. only then implement

### Never use “while I am here” scope expansion

If a task is:

```text
Implement product favorites
```

do not also add:

```text
recommendation engine
social following
wishlist sharing
coupon system
```

unless explicitly requested.

---

## 23. Open Decisions — Do Not Invent

The baseline still contains decisions that require Product Owner/operator input.

At minimum:

- production-ready transparent logo assets
- initial hero/product photography and image consent
- minimum merchant verification documents
- prohibited/restricted goods policy
- production phone verification method
- official operator/contact/escalation chain
- hosting/domain final decision where not yet finalized
- legal copy/disclaimer final wording

Temporary implementation may use **clearly marked placeholders** and flexible structure where the source allows it.

Do not:

- invent legal policy
- invent identity-document requirements
- claim a verification method is active when it is not
- hard-code unapproved security claims
- lock architecture around an unresolved business decision unnecessarily

---

## 24. Agent Workflow

For every development task:

### Step 1 — Read

Read:

```text
AGENTS.md
+ relevant requirement
+ relevant database specification
+ relevant design/flow specification
```

### Step 2 — Restate the task internally

Identify:

- requirement ID if available
- role/user
- expected behavior
- business rules
- affected entities
- acceptance criteria
- security/privacy implications

### Step 3 — Inspect existing code

Before creating new code:

- search for existing component/service/model/policy
- reuse existing patterns
- do not duplicate logic
- do not rename unrelated files

### Step 4 — Implement the smallest complete slice

Prefer vertical slices that can be tested.

Example:

```text
migration/model
→ validation
→ policy
→ service/domain logic
→ controller/action
→ Blade UI
→ test
→ acceptance check
```

Exact layer usage must remain consistent with the actual repository architecture once bootstrapped.

### Step 5 — Validate

Run applicable:

- formatter/linter
- unit tests
- feature tests
- build
- static/security checks configured by repository

Do not claim a command passed unless it was actually run.

### Step 6 — Report

Summarize:

```text
Implemented:
Tests:
Files changed:
Requirement covered:
Known limitations:
Open decision/blocker:
```

---

## 25. Coding Behavior Rules

### Do

- follow Laravel conventions
- prefer framework-native features before adding dependencies
- keep controllers/actions focused
- centralize reusable business rules
- enforce authorization server-side
- validate all untrusted input
- use clear domain names from the PRD
- write tests for business-critical behavior
- keep changes scoped
- preserve backward-compatible database migrations where applicable
- use configuration/environment variables for environment-specific values

### Do not

- invent packages/frameworks
- introduce React/Vue/SPA without approved architecture change
- add a second backend framework
- replace Laravel authentication/authorization conventions without a requirement
- commit `.env`
- commit secrets/credentials
- hard-code production URL, secret, or phone verification provider
- bypass policies to make a feature “work”
- disable security validation to fix tests
- rewrite unrelated working code
- delete audit/history data for convenience
- invent requirements because they seem “standard”
- mark incomplete UI as production-ready

---

## 26. Seed / Demo Data Rules

Demo data must make Bawean Marketplace feel real.

Use realistic but safe demonstration data for:

- Sangkapura
- Tambak
- local categories
- varied prices
- varied stock
- conditions for Pasar Bawean
- realistic seller/merchant profiles

Avoid:

- lorem ipsum
- `Product 1`, `Product 2`
- identical prices
- fake “verified” claims without explicit demo labeling
- real personal data without permission

The release/demo baseline requires a meaningful set of quality example products across multiple categories and both target regions.

---

## 27. Product Experience Guardrail

The first question for every UI decision is:

> **Does this help a buyer find, evaluate, trust, or contact a seller more clearly?**

If not, it probably should not dominate the interface.

The first question for every seller/admin feature is:

> **Does this reduce operational friction without weakening trust and auditability?**

If not, reconsider the implementation.

---

## 28. Final Rule

**Never optimize for “looks finished” over “behaves correctly”.**

Bawean Marketplace must be:

```text
real data
+ real persistence
+ real authorization
+ real moderation workflow
+ real mobile usability
+ clear local identity
+ tested critical paths
```

not merely a visually complete demo.

When uncertain:

```text
read the source
→ identify the conflict/gap
→ ask for the smallest necessary decision
→ record it
→ implement
```

Do not guess.
