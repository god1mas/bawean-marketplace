# Bawean Marketplace — Phase 10 Manual E2E QA Plan

**Version:** 1.0
**Date:** 10 September 2026
**Scope:** Phase 10.0 planning only
**Execution status:** `NOT STARTED`

This plan validates the implemented Bawean Marketplace v1 as one integrated
product. It does not authorize new features or production-readiness decisions.
Every case starts as `NOT TESTED`; the tester records evidence and defects in
the Notes field during Phase 10.1–10.10.

## 1. Execution rules

- Use isolated QA data. Do not reuse personal phone numbers, real verification
  documents, or real report evidence.
- Record browser, viewport, account, fixture ID, time, and screenshot/video
  reference for every failure.
- Verify persisted state through the UI where possible. Database inspection is
  supporting evidence, not a substitute for the user journey.
- Never expose or copy private evidence, internal notes, tokens, passwords, or
  reporter identity into bug trackers without access controls.
- Re-test the focused journey after a fix, then run the final regression gate.

Priority uses `P0` for release-critical paths, `P1` for important integrated
behavior, and `P2` for non-blocking polish. `M+A` means manual execution with
existing automated coverage; it does not mean this plan has executed either.

## 2. QA matrix

### 10.1 Guest and public marketplace flow

| ID | Phase/subphase | Role | Preconditions | Test steps | Expected result | Priority | Manual/automated | Result | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| PUB-01 | 10.1 | Guest | Public fixtures exist | Open `/` | Homepage loads, exposes discovery actions, and leaks no private seller data | P0 | M+A | NOT TESTED | — |
| PUB-02 | 10.1 | Guest | Active UMKM fixtures | Open `/umkm`; filter category/location/price | Only eligible verified-merchant products appear and filters persist | P0 | M+A | NOT TESTED | — |
| PUB-03 | 10.1 | Guest | Active Pasar fixtures | Open `/pasar`; filter condition/category/location | Eligible personal listings appear with useful condition, price, and location | P0 | M+A | NOT TESTED | — |
| PUB-04 | 10.1 | Guest | Mixed products | Search exact, partial, absent, and special-character terms at `/cari` | Results are relevant, escaped, paginated, and no-results recovery is useful | P0 | M+A | NOT TESTED | — |
| PUB-05 | 10.1 | Guest | Eligible product with images | Open `/produk/{slug}` | Detail shows canonical product, seller, price, location, safe images, and trust state | P0 | M+A | NOT TESTED | — |
| PUB-06 | 10.1 | Guest | Active public seller | Open `/penjual/{slug}` | Public profile and eligible listings render; private policy/contact metadata is absent | P0 | M+A | NOT TESTED | — |
| PUB-07 | 10.1 | Guest | Public product/contact number | Submit WhatsApp contact action | Safe normalized WhatsApp URL opens and a contact event is recorded without message content | P0 | M+A | NOT TESTED | — |
| PUB-08 | 10.1 | Guest | Product set includes draft, archived, sold, out-of-stock | Try catalogs, search, direct slug | Non-public lifecycle states cannot be discovered or contacted | P0 | M+A | NOT TESTED | — |
| PUB-09 | 10.1 | Guest | Expired Pasar and non-expiring UMKM fixtures | Browse/search/open both | Expired Pasar is hidden; eligible active UMKM remains visible | P0 | M+A | NOT TESTED | — |
| PUB-10 | 10.1 | Guest | Products in each moderation state | Browse/search/open direct slug | Pending, revision-required, suspended, and rejected products stay non-public | P0 | M+A | NOT TESTED | — |
| PUB-11 | 10.1 | Guest | Suspended/blocked/deleted owner and suspended seller fixtures | Browse/search/open their products and profiles | Related public content and contact actions are denied without leaking internal state | P0 | M+A | NOT TESTED | — |
| PUB-12 | 10.1 | Guest | Verified and unverified sellers | Compare cards/details/profiles | Verified badge appears only for currently eligible verified merchant | P1 | M+A | NOT TESTED | — |
| PUB-13 | 10.1 | Guest | High-risk report fixture | Open report form; submit valid `illegal_item`; retry invalid/limited input | Guest high-risk report succeeds generically, validation/rate limit works, and no account is required | P0 | M+A | NOT TESTED | — |
| PUB-14 | 10.1 | Guest | Normal-risk report reason | Attempt unauthenticated submission | Guest cannot use authenticated-only report reasons and receives safe guidance | P0 | M+A | NOT TESTED | — |

### 10.2 Authenticated member and buyer flow

| ID | Phase/subphase | Role | Preconditions | Test steps | Expected result | Priority | Manual/automated | Result | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| BUY-01 | 10.2 | Guest → member | Unique fake phone/email | Register with location, password confirmation, and consent | E.164 user is created as active member, consent stored, session authenticated | P0 | M+A | NOT TESTED | — |
| BUY-02 | 10.2 | Guest | Existing active member | Login using `08`, `628`, and `+628` variants across attempts | All normalize to one identity; successful login regenerates session | P0 | M+A | NOT TESTED | — |
| BUY-03 | 10.2 | Guest | Existing account | Attempt wrong password/unknown phone repeatedly | Message is generic, password is not flashed, normalized identity rate limit activates | P0 | M+A | NOT TESTED | — |
| BUY-04 | 10.2 | Active member | Authenticated session | POST `/keluar`; attempt GET `/keluar` | Session invalidated and CSRF token rotated; GET logout is unavailable | P0 | M+A | NOT TESTED | — |
| BUY-05 | 10.2 | Suspended/blocked/deleted members | Existing sessions | Open authenticated routes | Access is denied, stale session is revoked, public pages remain available | P0 | M+A | NOT TESTED | — |
| BUY-06 | 10.2 | Verified-phone active member | Recovery notifier test channel available | Request recovery, use valid code, set new password | Generic response, single-use expiry enforced, sessions revoked, new password works | P0 | M+A | NOT TESTED | — |
| BUY-07 | 10.2 | Unknown/unverified/inactive identities | Recovery form | Request recovery and compare visible responses | Responses do not enumerate accounts and no eligible challenge is created | P0 | M+A | NOT TESTED | — |
| BUY-08 | 10.2 | Active member + public product | Logged in | Add favorite twice; open favorites; remove it | Add is idempotent, owned list is correct, remove succeeds, no foreign access | P1 | M+A | NOT TESTED | — |
| BUY-09 | 10.2 | Active member | Contact event less than 24h old | Contact seller then submit review | Review is rejected until eligibility boundary is reached | P1 | M+A | NOT TESTED | — |
| BUY-10 | 10.2 | Eligible member + seller | Qualifying contact is at least 24h old | Submit review, then submit updated rating/text | One active review is upserted and public aggregate changes safely | P1 | M+A | NOT TESTED | — |
| BUY-11 | 10.2 | Active member + product | Logged in | Submit normal report with 0–3 valid evidence files; open `/laporan-saya` | Report persists once, evidence stays private, and safe status is visible to owner | P0 | M+A | NOT TESTED | — |
| BUY-12 | 10.2 | Member A and member B | A owns report/evidence | B guesses My Reports/evidence URL | B cannot access A’s report evidence or identity-linked data | P0 | M+A | NOT TESTED | — |

### 10.3 Personal seller flow

| ID | Phase/subphase | Role | Preconditions | Test steps | Expected result | Priority | Manual/automated | Result | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| SEL-01 | 10.3 | Active member | No seller profile | Open seller entry; submit profile without policy consent, then with consent | Consent is required; active personal seller is created with server-set policy version/time | P0 | M+A | NOT TESTED | — |
| SEL-02 | 10.3 | Personal seller | Active profile | Open seller dashboard and product list | Counts, status labels, actions, and owner products are consistent | P0 | M+A | NOT TESTED | — |
| SEL-03 | 10.3 | Personal seller | Active categories | Create valid Pasar draft without publishing | Draft persists privately with server-controlled lifecycle/moderation fields | P0 | M+A | NOT TESTED | — |
| SEL-04 | 10.3 | Personal seller | Own draft | Edit content, price, category, condition, and location | Valid fields update; privileged fields and foreign IDs cannot be injected | P0 | M+A | NOT TESTED | — |
| SEL-05 | 10.3 | Personal seller | Own/foreign products | Guess another product edit/update URL | Ownership policy returns denial and foreign product is unchanged | P0 | M+A | NOT TESTED | — |
| SEL-06 | 10.3 | Personal seller | Own draft | Upload valid JPEG/PNG/WebP; reorder/delete where supported | Files are validated, re-encoded/stored safely, ordered, and limited to six | P0 | M+A | NOT TESTED | — |
| SEL-07 | 10.3 | Personal seller | Own draft | Upload spoofed, oversized, unsupported, and malformed files | Upload is rejected without orphan/public unsafe artifact | P0 | M+A | NOT TESTED | — |
| SEL-08 | 10.3 | Personal seller | Complete own draft | Publish listing | Pasar becomes active with `expires_at=now+30 days`; public detail becomes visible | P0 | M+A | NOT TESTED | — |
| SEL-09 | 10.3 | Personal seller | Incomplete draft | Attempt publish | Action is rejected with field feedback; no partial lifecycle transition occurs | P0 | M+A | NOT TESTED | — |
| SEL-10 | 10.3 | Personal seller | Active listing | Mark out of stock, reactivate, then mark sold | Each allowed transition is reflected privately/publicly without altering moderation state | P0 | M+A | NOT TESTED | — |
| SEL-11 | 10.3 | Personal seller | Draft/active/sold product variants | Archive allowed product; attempt invalid replay | Archive hides public content and invalid/repeated transitions fail safely | P1 | M+A | NOT TESTED | — |
| SEL-12 | 10.3 | Personal seller | Pasar listing expired or inside final 3 days | Renew; attempt early renewal and UMKM renewal | Eligible renewal sets now+30 days; ineligible paths are rejected | P0 | M+A | NOT TESTED | — |
| SEL-13 | 10.3 | Personal seller | Product revision-required/rejected/suspended fixtures | Open list/edit actions and moderation message | Moderation badge has priority, safe reason is shown, only canonical remediation actions appear | P0 | M+A | NOT TESTED | — |
| SEL-14 | 10.3 | Personal seller | Revision-required product | Correct content and resubmit | Product returns to pending review without bypassing moderation | P0 | M+A | NOT TESTED | — |
| SEL-15 | 10.3 | Suspended seller | Existing authenticated owner | Open dashboard; edit draft; attempt publish/reactivate/renew/verification | Private remediation works; selling/public/verification actions stay blocked | P0 | M+A | NOT TESTED | — |
| SEL-16 | 10.3 | Personal seller | No active merchant application | Inspect dashboard CTA | Upgrade action appears only in eligible personal state and routes to real flow | P1 | M+A | NOT TESTED | — |

### 10.4 Merchant flow

| ID | Phase/subphase | Role | Preconditions | Test steps | Expected result | Priority | Manual/automated | Result | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| MER-01 | 10.4 | Personal seller | Active account/seller | Submit merchant request without required consent/data/evidence | Validation is actionable and no active partial request is left | P0 | M+A | NOT TESTED | — |
| MER-02 | 10.4 | Personal seller | Valid safe evidence | Submit merchant verification | Pending request and private evidence persist; seller is not verified yet | P0 | M+A | NOT TESTED | — |
| MER-03 | 10.4 | Applicant | Pending/reviewing request | Reopen seller verification page/dashboard | Generic upgrade CTA is absent and current status is clear | P1 | M+A | NOT TESTED | — |
| MER-04 | 10.4 | Applicant | Revision-required request | Update allowed fields/evidence and resubmit | Same request returns to pending; reviewer reason remains actionable; privileged fields blocked | P0 | M+A | NOT TESTED | — |
| MER-05 | 10.4 | Applicant/admin pair | Reviewing request with evidence | Admin approves | Request approved atomically; seller becomes merchant + verified with audit | P0 | M+A | NOT TESTED | — |
| MER-06 | 10.4 | Verified merchant | Approved state | Inspect dashboard/public profile | Upgrade CTA is absent; “Merchant terverifikasi” and public badge appear | P1 | M+A | NOT TESTED | — |
| MER-07 | 10.4 | Verified merchant | Active seller/categories | Create and publish UMKM listing | UMKM option is available and published item appears only in eligible UMKM surfaces | P0 | M+A | NOT TESTED | — |
| MER-08 | 10.4 | Personal/unverified seller | Product form | Attempt UMKM publish through UI/direct request | Server denies UMKM publication regardless of submitted fields | P0 | M+A | NOT TESTED | — |
| MER-09 | 10.4 | Verified merchant | Admin revokes verification | Revisit public/seller areas and attempt UMKM publication | Verified badge/UMKM eligibility disappear; seller type/history remain merchant | P0 | M+A | NOT TESTED | — |
| MER-10 | 10.4 | Revoked merchant | Canonical revocation audit, active account/seller | Submit reapplication | Fresh pending request is created; old approved request and revocation audit remain | P0 | M+A | NOT TESTED | — |
| MER-11 | 10.4 | Revoked merchant | Suspended account or seller | Attempt reapplication | Reapplication is denied without changing current state/history | P0 | M+A | NOT TESTED | — |
| MER-12 | 10.4 | Rejected applicant | Terminal request | Inspect status and attempt undocumented reapplication path | Safe terminal status appears; no invented reapplication/resubmission action is exposed | P1 | M+A | NOT TESTED | — |

### 10.5 Moderator and super-admin flow

| ID | Phase/subphase | Role | Preconditions | Test steps | Expected result | Priority | Manual/automated | Result | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| ADM-01 | 10.5 | Guest/member | No admin privilege | Open every `/admin` queue/detail by direct URL | Guest redirects to login; member receives 403; no admin data leaks | P0 | M+A | NOT TESTED | — |
| ADM-02 | 10.5 | Moderator | Active admin-level moderator | Open `/admin` and queues | Compact operational counts/links load without decorative or unauthorized data | P0 | M+A | NOT TESTED | — |
| ADM-03 | 10.5 | Moderator | Mixed product fixtures | Filter/search product queue and open detail | Server pagination/filtering and canonical state/history are correct | P1 | M+A | NOT TESTED | — |
| ADM-04 | 10.5 | Moderator | Eligible product | Apply review, revision, suspend, restore/clear, reject, and reopen in valid cases | Each transition requires confirmation/reason, locks state, and appends one audit | P0 | M+A | NOT TESTED | — |
| ADM-05 | 10.5 | Moderator | Active seller | Suspend then restore seller | Public seller content changes through operational state; products are not bulk-mutated | P0 | M+A | NOT TESTED | — |
| ADM-06 | 10.5 | Moderator | Pending merchant request | Claim request; second moderator attempts takeover | First reviewer is retained; takeover and stale action are rejected | P0 | M+A | NOT TESTED | — |
| ADM-07 | 10.5 | Moderator | Reviewing merchant request | Request revision/reject/approve valid separate fixtures | Atomic terminal/state outcomes and one audit per action are correct | P0 | M+A | NOT TESTED | — |
| ADM-08 | 10.5 | Moderator | Verified merchant | Revoke verification with safe subject/internal messages | Merchant becomes unverified, seller type/history remain, audit is appended | P0 | M+A | NOT TESTED | — |
| ADM-09 | 10.5 | Moderator | Pending reports of varied priority/age | Filter/sort queue; claim one | Queue is server-paginated; first reviewer ownership cannot be overwritten | P0 | M+A | NOT TESTED | — |
| ADM-10 | 10.5 | Moderator | Reviewing owned report | Resolve/reject and retry action | Only assigned reviewer decides; reporter sees safe result; replay adds no duplicate history | P0 | M+A | NOT TESTED | — |
| ADM-11 | 10.5 | Moderator | Ordinary active member | Suspend then restore account | Sessions/public seller content react immediately; role and admin level remain unchanged | P0 | M+A | NOT TESTED | — |
| ADM-12 | 10.5 | Moderator | Admin account target | Attempt suspend/block/admin-level mutation | Moderator cannot enforce admin accounts or mutate privileges | P0 | M+A | NOT TESTED | — |
| ADM-13 | 10.5 | Super admin | Ordinary member | Block then unblock | Super-admin-only action succeeds, sessions revoke, and audit/reversal are linked | P0 | M+A | NOT TESTED | — |
| ADM-14 | 10.5 | Super admin | Own account | Attempt self-suspend/block | Self-action is denied and state remains unchanged | P0 | M+A | NOT TESTED | — |
| ADM-15 | 10.5 | Super admin | Only active super admin | Attempt demotion/enforcement path | Last active super-admin protection rejects the action | P0 | M+A | NOT TESTED | — |
| ADM-16 | 10.5 | Moderator/admin | Private merchant/report evidence exists | Open authorized evidence; guess another/missing/path-manipulated ID | Authorized stream works; IDOR/path disclosure is denied | P0 | M+A | NOT TESTED | — |
| ADM-17 | 10.5 | Suspended/blocked admin | Existing admin session | Open admin route/action | `auth.active` revokes access before authorization or mutation | P0 | M+A | NOT TESTED | — |
| ADM-18 | 10.5 | Admin | Any mutation form | Attempt GET, missing CSRF, and privileged payload | No GET mutation exists; CSRF and prohibited fields are enforced | P0 | M+A | NOT TESTED | — |

### 10.6 Moderation and appeal end-to-end flow

| ID | Phase/subphase | Role | Preconditions | Test steps | Expected result | Priority | Manual/automated | Result | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| MOD-01 | 10.6 | Reporter → moderator → seller | Public product | Submit report, claim it, suspend linked product, inspect seller/public views | Report/history/action commit together; product hides; seller sees safe reason only | P0 | M+A | NOT TESTED | — |
| MOD-02 | 10.6 | Two moderators | Product with report-linked suspension | Add independent general suspension; restore report-linked source | Product remains suspended because independent source is active | P0 | M+A | NOT TESTED | — |
| MOD-03 | 10.6 | Moderator | Product with two report-linked suspensions | Restore one source, then the other | First restore preserves suspension; final eligible restore clears projection once | P0 | M+A | NOT TESTED | — |
| MOD-04 | 10.6 | Seller → moderator | Rejected product | Confirm seller cannot resubmit; admin reopens | Rejected remains non-public/non-resubmittable until audited admin reopen | P0 | M+A | NOT TESTED | — |
| MOD-05 | 10.6 | Affected owner → reviewer | Appealable product/seller/merchant action | Submit appeal, claim, uphold | One appeal exists; enforcement remains; safe decision visible | P0 | M+A | NOT TESTED | — |
| MOD-06 | 10.6 | Affected owner → reviewer | Separate appeal fixture | Submit, claim, overturn | Canonical projection reverses only if current ledger/state remains compatible | P0 | M+A | NOT TESTED | — |
| MOD-07 | 10.6 | Reviewer | Enforcement changed after appeal submission | Attempt overturn older action | Later independent enforcement is preserved and unsafe reversal is rejected | P0 | M+A | NOT TESTED | — |
| MOD-08 | 10.6 | Operator/admin | Suspended/blocked account action | Record operator-assisted appeal; process it | Appellant derives from enforcement target; submission does not restore/login account | P0 | M+A | NOT TESTED | — |
| MOD-09 | 10.6 | Any affected role | Existing moderation records | Attempt second appeal/repeated claim/decision | Unique appeal and terminal/reviewer ownership rules prevent replay | P0 | M+A | NOT TESTED | — |
| MOD-10 | 10.6 | Admin/auditor | Completed enforcement and reversal | Inspect ledger/database evidence | Original records are unchanged; reversal is a new linked record with canonical actor/time/state | P0 | M+A | NOT TESTED | — |

### 10.7 Responsive and accessibility manual QA

Run each case at 360 px, 768 px, and 1280 px unless the case states otherwise.

| ID | Phase/subphase | Role | Preconditions | Test steps | Expected result | Priority | Manual/automated | Result | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| A11Y-01 | 10.7 | Guest/member | Browser responsive tools | Traverse header, mobile menu, bottom nav, footer | No overlap/overflow; active state and auth state are clear; desktop has no bottom nav | P0 | Manual | NOT TESTED | — |
| A11Y-02 | 10.7 | Guest | Public fixtures with long names | Browse homepage/catalog/search/detail/seller | Cards/grid/list wrap safely; price/location remain readable; images retain ratio | P0 | Manual | NOT TESTED | — |
| A11Y-03 | 10.7 | Member/seller | Validation errors available | Complete auth, report, seller, and product forms by keyboard | Labels, errors, hints, focus order, controls, and submit feedback are usable | P0 | Manual | NOT TESTED | — |
| A11Y-04 | 10.7 | Admin | Large queue/long reason fixtures | Use admin filters, details, confirmation forms | Queues avoid horizontal trapping; long content wraps; actions remain reachable | P0 | Manual | NOT TESTED | — |
| A11Y-05 | 10.7 | Seller | Large product list/moderation copy | Use dashboard/list/editor/image controls | Status/actions are understandable, touch targets ≥44 px, bottom nav covers nothing | P0 | Manual | NOT TESTED | — |
| A11Y-06 | 10.7 | All | Keyboard only | Follow skip link and tab through representative public/private pages | Landmarks/headings are logical, focus is visible, no keyboard trap occurs | P0 | Manual | NOT TESTED | — |
| A11Y-07 | 10.7 | All | Screen reader available | Check form errors, alerts, badges, menus, icon-only controls | Names/roles/states are announced; status is not conveyed by color alone | P1 | Manual | NOT TESTED | — |
| A11Y-08 | 10.7 | All | Browser zoom | Repeat critical journey at 200% zoom | Critical content/actions reflow without loss, overlap, or two-axis scrolling | P0 | Manual | NOT TESTED | — |
| A11Y-09 | 10.7 | All | Reduced-motion OS preference | Open menus/password toggles/loading states | Useful interaction remains; nonessential motion is removed/reduced | P1 | Manual | NOT TESTED | — |

### 10.8 UX/UI polish and integration issues

| ID | Phase/subphase | Role | Preconditions | Test steps | Expected result | Priority | Manual/automated | Result | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| UX-01 | 10.8 | All | Representative success/error states | Compare copy, badge, alert, button, input, empty/loading/error states | Indonesian copy and design tokens are consistent and no contradictory status appears | P1 | Manual | NOT TESTED | — |
| UX-02 | 10.8 | Guest → seller → merchant | One account progresses through roles | Inspect navigation and CTA after each transition | Account/seller/merchant entries follow canonical state without stale or broken CTA | P0 | Manual | NOT TESTED | — |
| UX-03 | 10.8 | Seller/admin | Moderated fixtures | Compare lifecycle/moderation labels and explanation | Active+suspended presents moderation as primary without changing underlying lifecycle | P1 | M+A | NOT TESTED | — |
| UX-04 | 10.8 | All | Slow/offline simulation | Submit representative safe form once, interrupt/retry navigation | No duplicate sensitive mutation, misleading success, or silently queued write occurs | P0 | Manual | NOT TESTED | — |
| UX-05 | 10.8 | All | Empty and maximum-content fixtures | Inspect empty, no-results, long text, maximum images/evidence | Recovery actions are useful and layouts remain stable without fabricated data | P1 | Manual | NOT TESTED | — |

### 10.9 Final regression

| ID | Phase/subphase | Role | Preconditions | Test steps | Expected result | Priority | Manual/automated | Result | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| REG-01 | 10.9 | QA | Phase 10 fixes complete | Run the complete automated suite serially on test DB | All tests/assertions pass with no concurrent runner | P0 | Automated | NOT TESTED | — |
| REG-02 | 10.9 | QA | Final code | Run Pint, Vite production build, and route audit | Formatter/build pass; no debug, GET mutation, or unprotected admin route | P0 | Automated | NOT TESTED | — |
| REG-03 | 10.9 | QA | Verified test database | Run fresh → rollback relevant migrations → migrate | Schema lifecycle passes only against confirmed test database | P0 | Automated | NOT TESTED | — |
| REG-04 | 10.9 | QA/Product Owner | All P0 cases recorded | Review defects, evidence, discrepancies, and blockers | No open S0/S1; accepted S2 has owner/workaround; closure decision is explicit | P0 | Manual | NOT TESTED | — |

## 3. Test-data requirements

Use clearly fake phone numbers and files. Keep passwords in the QA secret store,
not this document.

| Account ID | Role/state | Required characteristics |
| --- | --- | --- |
| ACC-GUEST | Guest | Fresh and returning anonymous browser sessions |
| ACC-MEMBER-A/B | Active members | Verified phones; distinct favorite/report/review ownership |
| ACC-UNVERIFIED | Active member | `phone_verified_at=null` for recovery eligibility check |
| ACC-SUSPENDED | Suspended member | Existing database session captured before state change |
| ACC-BLOCKED | Blocked member | Existing database session captured before state change |
| ACC-SELLER | Personal seller | Active profile, accepted `v1-dev` seller policy |
| ACC-SELLER-SUSP | Personal seller | Suspended profile with safe subject-facing reason |
| ACC-APPLICANT | Personal seller | Separate pending, reviewing, revision-required, rejected fixtures |
| ACC-MERCHANT | Merchant | Approved, verified, active seller with UMKM products |
| ACC-REVOKED | Merchant | Unverified after canonical revocation, with historical approved request |
| ACC-MOD-A/B | Moderators | Active admin role + moderator level; separate reviewer identities |
| ACC-SUPER-A/B | Super admins | Two active accounts for last-admin and self-action tests |

## 4. Required fixtures

### Products and listings

- At least five active categories and products in Sangkapura and Tambak.
- Eligible UMKM and Pasar listings with varied prices and new/used conditions.
- Each commercial status: draft, active, out_of_stock, sold, expired, archived.
- Each moderation status: none, pending_review, revision_required, suspended,
  rejected; include active+suspended to verify presentation priority.
- Pasar expiry fixtures: expired, inside H-3, outside H-3.
- Long title/location/description, zero image, one image, six images, and unsafe
  upload samples with non-sensitive synthetic content.
- Owners in active, suspended, blocked, soft-deleted, seller-suspended, merchant
  verified, and merchant-revoked states.

### Moderation, report, and verification

- Guest high-risk and authenticated normal reports, with 0 and 3 evidence files.
- Pending/reviewing/resolved/rejected reports and two reports against one product.
- Independent general and report-linked product suspensions that coexist.
- Product, seller, account, and merchant-revocation moderation actions, each with
  reason code, subject message, internal note, metadata, and reversible variants.
- Pending/reviewing/upheld/overturned appeals plus a stale-state reversal case.
- Merchant verification requests in pending, reviewing, revision_required,
  rejected, approved, and revoked-then-reapplied histories.
- Synthetic private JPEG/PNG/PDF evidence with distinguishable ownership; never
  use real identity documents.

## 5. Browser and device matrix

| Target | Viewport/device | Required coverage |
| --- | --- | --- |
| Chrome Android | Physical representative Android, minimum 360 px CSS width | All P0 guest, buyer, and seller journeys |
| Safari iOS | Physical current supported iPhone | Registration/login, catalogs/detail, WhatsApp, seller forms |
| Chrome desktop | 1280 px and 200% zoom | Public, seller, all admin/moderation workflows |
| Edge desktop | 1280 px | Public discovery and critical admin paths |
| Responsive intermediate | 768 px | Navigation transition, grids, forms, seller/admin layouts |

Exact browser-version support remains intentionally unspecified. Record actual
OS/browser versions in the execution evidence.

## 6. Suggested execution order

1. Prepare isolated accounts and fixtures; verify private storage and test URLs.
2. Run authentication and public visibility cases before creating new state.
3. Run buyer interactions and reporting.
4. Activate a seller and complete the personal listing lifecycle.
5. Submit, review, approve, revoke, and reapply for merchant verification.
6. Run admin account/seller/product/report actions with two reviewers.
7. Run appeal and multi-source enforcement journeys last because they mutate
   shared moderation fixtures.
8. Repeat critical journeys at 360, 768, and 1280 px plus keyboard/zoom checks.
9. Triage integration issues, re-test focused cases, then execute REG-01–REG-04.

## 7. Severity and bug report

| Severity | Classification | Phase 10 disposition |
| --- | --- | --- |
| S0 Critical | Data exposure/loss, auth bypass, arbitrary admin action | Immediate no-go; stop affected testing and preserve evidence |
| S1 High | Critical journey unavailable, private-file exposure, corrupt enforcement | No-go unless safely disabled and explicitly approved |
| S2 Medium | Material UX/state/filter/responsive defect with workaround | Owner decision, documented workaround, scheduled fix |
| S3 Low | Minor copy, spacing, or non-critical presentation defect | May enter backlog; does not silently change behavior |

Bug template:

```text
Bug ID:
QA case ID:
Title:
Severity / priority:
Environment (URL, commit, DB fixture):
Role/account fixture:
Browser / OS / viewport / zoom:
Preconditions:
Steps:
Expected:
Actual:
Reproducibility:
Evidence reference (privacy-safe):
Data/state impact:
Security/privacy impact:
Workaround:
Owner/status:
Retest result:
```

## 8. Phase 10 exit criteria

Phase 10 may close only when:

1. every P0 case has an evidence-backed result;
2. all six roles have completed their critical journeys;
3. public visibility, ownership, role, reviewer, and privacy boundaries pass;
4. mobile 360 px, tablet 768 px, desktop 1280 px, keyboard, and 200% zoom checks
   have recorded results on the required browser matrix;
5. no S0/S1 defect remains open;
6. any accepted S2 has a Product Owner decision, workaround, and follow-up;
7. the final automated suite, Pint, Vite build, route audit, and safe migration
   lifecycle pass from the final working tree;
8. documentation discrepancies are resolved by the source-of-truth hierarchy,
   never by silently changing product behavior;
9. production blockers remain explicitly separate from Phase 10 closure; and
10. Product Owner records the final Phase 10/UAT closure decision.

## 9. Known limitations and documentation discrepancies

DEC-051 makes this QA program the authoritative current Phase 10 scope. The
following table classifies every route/capability ambiguity found against the
current 89-route application.

| ID | Document expectation | Current implementation | Classification | Phase 10 disposition |
| --- | --- | --- | --- | --- |
| GAP-01 | Historical Phase 10 = P1 Engagement | Current PO direction = integrated manual E2E QA | Resolved by DEC-051 | Use Phase 10.0–10.10 QA scope |
| GAP-02 | Seller paths use `/dashboard/...` | Equivalent `/seller` and `/seller/produk` paths exist | Equivalent/implemented | Test implemented named routes |
| GAP-03 | Central `/admin/audit` route | Target histories and append-only actions appear within authorized admin details | Equivalent/implemented | Test histories and ledger through current details |
| GAP-04 | Historical Phase 10 favorites/reviews | Favorites and contact-qualified review upsert already shipped | Equivalent/implemented | Keep BUY-08–BUY-10 |
| GAP-05 | `/akun` account/profile settings | No account-settings route/controller | Genuine missing v1 requirement | Exclude from execution; schedule before v1 release |
| GAP-06 | `/ulasan-saya` contribution-management page | Review submit/update exists on seller profile; no member review list | Deferred P1 | Test current review flow only |
| GAP-07 | Merchant/store profile management | Seller activation/public profile exist; no seller-profile update route | Genuine missing v1 requirement | Exclude from execution; schedule before v1 release |
| GAP-08 | Seller analytics/statistics page | Operational product counts exist; no analytics page | Deferred P1 | Do not invent analytics test |
| GAP-09 | Admin category/subcategory/rule management (`ADMIN-03`) | Category seeder and seller consumption exist; no admin CRUD | Genuine missing v1 requirement | Exclude from execution; schedule before v1 release |
| GAP-10 | Admin-managed legal/help/static content (`ADMIN-06`) | No routes; final legal content is unresolved | Decision-blocked | Await DEC-P04/DEC-P09 and implementation |
| GAP-11 | Audited masked CSV export (`ADMIN-07`) | No export route/service | Genuine missing v1 requirement | Schedule or explicitly descope before release |
| GAP-12 | Configurable queue SLA alerts (`ADMIN-08`) | Queue states/counts exist; no SLA alert | Decision-blocked | Await operator/SLA decision |
| GAP-13 | Production phone ownership verification | Timestamp/gates exist; no provider flow | Decision-blocked | Use verified fixtures; await provider decision |
| GAP-14 | Admin MFA before public launch | Admin authorization tiers exist; MFA does not | Decision-blocked | Public-release blocker outside feature QA |
| GAP-15 | General notification UI/provider | Synchronous feedback exists; no notification center/provider | Deferred P1 | Test synchronous feedback only |
| GAP-16 | PWA/SEO release foundation | Not represented in current application closure | Later readiness phase | Schedule before release; do not claim coverage |
| GAP-17 | Deployment, monitoring, backup/restore, CI/CD | Not application journeys in current checkpoint | Later readiness phase | Validate during staging/production readiness |

| Classification | Count |
| --- | ---: |
| Resolved by DEC-051 | 1 |
| Equivalent/implemented | 3 |
| Genuine missing v1 requirement | 4 |
| Deferred P1 | 3 |
| Decision-blocked | 4 |
| Later readiness phase | 2 |
| **Total** | **17** |

No existing QA case was removed or changed into a test for an unavailable
feature. The 100 cases already target implemented behavior; this table supplies
the explicit exclusion and closure boundary. Phase 10.1 may begin, but Phase 10
closure cannot be interpreted as v1 release approval while genuine gaps and
production blockers remain unresolved.

- Phone verification has a persistence/eligibility boundary, but no production
  OTP/provider flow. Recovery can be manually tested only with an eligible
  verified-phone fixture and a non-network test notifier.
- Final prohibited/restricted-goods legal definitions and copy (`DEC-P04`), final
  legal consent copy (`DEC-P09`), admin MFA, operator/escalation/SLA, hosting,
  production storage, monitoring, backup restore, CI/CD, and production OTP
  provider remain production-readiness work outside Phase 10.0.
- Browser/device execution is deliberately deferred to Phase 10.1–10.10. This
  document does not claim that any manual case has passed.

## 10. Planning baseline totals

The matrix contains **100 test cases**:

| Primary group | Cases |
| --- | ---: |
| Guest/public | 14 |
| Member/buyer | 12 |
| Personal seller | 16 |
| Merchant | 12 |
| Moderator/super admin | 18 |
| Cross-role moderation/appeal | 10 |
| Shared responsive/accessibility | 9 |
| Shared UX/integration | 5 |
| Final QA/regression | 4 |
| **Total** | **100** |

Phase 10.1–10.10 remain unexecuted. Every result placeholder is `NOT TESTED`.
