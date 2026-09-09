# Bawean Marketplace — Database Specification

**Version:** 1.0  
**Source baseline:** `DATABASE_DESIGN_BAWEAN_MARKETPLACE_V1.0(1).docx`  
**Source date:** 4 September 2026  
**Target:** Laravel + MySQL 8+ / MariaDB-compatible implementation where applicable  
**Repository status:** Developer-friendly database baseline

> **Source fidelity rule:** File ini menerjemahkan Database Design v1.0 ke Markdown untuk kebutuhan engineering. Schema, tabel, relasi, lifecycle, status, constraint, index, policy, scheduled job, seeder, dan pengujian dipertahankan sesuai dokumen sumber. Jangan diam-diam merekonsiliasi perbedaan dengan PRD. Gunakan `AGENTS.md` dan nantinya `docs/DECISION_LOG.md` untuk menentukan clarification/override yang sah.

> **Implementation rule:** File ini adalah spesifikasi database, bukan migration Laravel yang sudah dieksekusi. Saat migration dibuat, setiap deviasi dari spesifikasi harus memiliki alasan dan dicatat.

---

## Engineering Snapshot

- Database: MySQL 8+ dengan `utf8mb4`.
- Timezone aplikasi: `Asia/Jakarta`.
- Primary key: `bigint unsigned` auto-increment.
- Status/enumerasi: `varchar` + PHP backed enum + validation; hindari MySQL `ENUM`.
- Harga: integer Rupiah (`bigint unsigned`), bukan floating point.
- Nomor WhatsApp: format E.164 setelah normalisasi.
- File foto/dokumen: simpan path + metadata; file berada di Laravel Storage/object storage.
- Soft delete: `users`, `seller_profiles`, `products`.
- Dokumen merchant dan bukti laporan: private storage + authorization + signed URL singkat.
- Pasar Bawean: listing aktif 30 hari lalu expiry terjadwal.
- Katalog UMKM: hanya merchant terverifikasi yang dapat publish.

### Locked database-impacting product decisions

1. Pengunjung boleh membuka WhatsApp tanpa login.
2. Listing pribadi Pasar Bawean langsung tayang setelah validasi, kecuali rule kategori tertentu memerlukan review.
3. Merchant diverifikasi manual oleh admin.
4. Rating hanya dapat diberikan akun login.
5. Listing Pasar Bawean aktif selama 30 hari.

---

PRODUCT ENGINEERING SPECIFICATION

Database Design Bawean Marketplace

Rancangan basis data untuk web marketplace lokal yang siap dikembangkan

| Dokumen | Nilai |
| --- | --- |
| Versi | 1.0 |
| Tanggal | 4 September 2026 |
| Tahap | Database Design - setelah PRD, User Flow, Sitemap, Style Guide, dan Wireframe |
| Target implementasi | Laravel + MySQL; mobile-first; transaksi diarahkan ke WhatsApp |
| Status | Baseline siap dipakai untuk migration, model, policy, dan admin panel |

Keputusan produk yang dikunci Pembeli boleh menghubungi penjual melalui WhatsApp tanpa login; listing pribadi langsung tayang; merchant diverifikasi manual; rating hanya dari akun login; dan listing Pasar Bawean aktif selama 30 hari.

# 1. Ringkasan Desain

Dokumen ini menerjemahkan keputusan produk menjadi struktur data yang dapat langsung dijadikan acuan migration Laravel, model Eloquent, validasi, policy, scheduled job, dan dashboard admin. Desain sengaja tidak memasukkan pesanan, pembayaran, escrow, atau chat internal karena alur transaksi MVP berakhir pada kontak WhatsApp.

| Prinsip | Keputusan desain |
| --- | --- |
| Akses pembeli | Katalog, detail produk, profil penjual, dan klik WhatsApp tersedia tanpa login. |
| Identitas penjual | Setiap penjual memiliki akun dan satu seller_profile; akun biasa tetap dapat menjadi pembeli. |
| Dua ruang pasar | products.listing_space membedakan Katalog UMKM dan Pasar Bawean. |
| Kepercayaan | Verifikasi merchant, rating, laporan, dan audit moderasi disimpan sebagai domain terpisah. |
| Masa aktif | Listing Pasar memiliki expires_at 30 hari; listing UMKM tidak otomatis kedaluwarsa. |
| Kinerja | Indeks mengikuti kebutuhan mobile: status, ruang pasar, kategori, lokasi, harga, dan masa aktif. |

## 1.1 Ruang lingkup MVP

Autentikasi akun anggota dan admin.

Profil penjual pribadi serta upgrade menjadi merchant melalui verifikasi manual.

CRUD produk, foto, kategori, stok sederhana, kondisi barang, lokasi, dan metode serah-terima.

Katalog UMKM, Pasar Bawean, pencarian/filter, favorit, rating, kontak WhatsApp, dan laporan.

Panel admin untuk verifikasi merchant, laporan, suspensi listing, dan audit tindakan.

## 1.2 Di luar ruang lingkup saat ini

Order, keranjang, pembayaran, rekening bersama, refund, dan settlement.

Integrasi kurir, ongkir otomatis, live chat, serta notifikasi push kompleks.

Sistem iklan berbayar dan ranking produk berbasis pembelian.

# 2. Keputusan Wawancara dan Dampaknya

| Keputusan pengguna | Dampak basis data | Dampak sistem |
| --- | --- | --- |
| Klik WA tanpa login | contact_clicks.user_id nullable. | Endpoint pencatatan klik publik, rate-limited, lalu redirect ke wa.me. |
| Penjual pribadi tanpa approval | Produk Pasar dapat active segera setelah validasi. | Admin bekerja lewat laporan dan moderasi, bukan antrean persetujuan semua listing. |
| Verifikasi merchant manual | verification_requests + verified_by/verified_at. | Badge merchant hanya muncul setelah keputusan admin. |
| Rating hanya akun login | reviews.reviewer_user_id wajib dan unique per penjual. | Pengguna tamu dapat membaca rating, tetapi harus login untuk memberi/mengubah rating. |
| Masa aktif 30 hari | products.expires_at wajib untuk listing_space=pasar. | Scheduler harian mengubah active menjadi expired; penjual dapat memperpanjang. |

Aturan kepercayaan utama Listing pribadi tidak menunggu persetujuan admin, tetapi bukan berarti tanpa pengawasan. Tombol laporan tersedia pada detail produk dan profil penjual. Laporan barang ilegal berprioritas tinggi, dapat memicu suspensi sementara, dan selalu meninggalkan audit trail.

# 3. Model Domain

| Domain | Tabel | Tanggung jawab |
| --- | --- | --- |
| Identity | users | Akun, login, status akses, dan admin. |
| Seller | seller_profiles, verification_requests | Identitas penjual, lokasi, merchant, dan pemeriksaan manual. |
| Catalog | categories, products, product_images | Produk UMKM dan barang Pasar Bawean. |
| Engagement | favorites, contact_clicks | Produk tersimpan dan indikator niat kontak WhatsApp. |
| Trust | reviews, reports, report_status_histories | Reputasi, pelaporan, dan transparansi penanganan. |
| Governance | moderation_actions | Jejak tindakan admin yang tidak mudah dihapus. |

Merchant bukan role autentikasi terpisah. Semua akun non-admin adalah member; kemampuan menjual muncul ketika seller_profile dibuat, sedangkan status merchant berasal dari seller_type dan verification_status. Model ini mencegah duplikasi akun pembeli/penjual dan memudahkan satu orang berbelanja sekaligus menjual.

# 4. Entity Relationship Diagram

Gambar 1. Relasi inti. Satu pengguna memiliki maksimal satu profil penjual; profil memiliki banyak produk.

Gambar 2. Relasi kepercayaan. Rating, verifikasi, laporan, dan audit dipisahkan dari data katalog.

## 4.1 Kardinalitas penting

| Induk | Relasi | Anak | Catatan |
| --- | --- | --- | --- |
| users | 1 : 0..1 | seller_profiles | Akun pembeli tidak wajib menjadi penjual. |
| seller_profiles | 1 : N | products | Satu penjual dapat memiliki banyak listing. |
| categories | 1 : N | products | Kategori tidak dihapus jika sudah dipakai; dinonaktifkan. |
| products | 1 : N | product_images | Minimal satu foto saat publish; maksimal ditetapkan aplikasi. |
| users | N : N | products via favorites | Satu produk hanya sekali difavoritkan per akun. |
| users | N : N | seller_profiles via reviews | Satu rating aktif per akun per penjual. |
| seller_profiles | 1 : N | verification_requests | Riwayat pengajuan lama tetap tersimpan. |
| reports | 1 : N | report_status_histories | Semua perpindahan status dapat dilacak. |

# 5. Konvensi Data

| Konvensi | Ketentuan |
| --- | --- |
| Database | MySQL 8+, utf8mb4, timezone aplikasi Asia/Jakarta, timestamp disimpan konsisten. |
| Primary key | bigint unsigned auto-increment untuk kesederhanaan Laravel dan panel admin. |
| Status/enumerasi | varchar pendek + PHP backed enum + validation; hindari MySQL ENUM agar perubahan status mudah dimigrasikan. |
| Harga | bigint unsigned dalam Rupiah, tanpa floating point. |
| Nomor WhatsApp | Format E.164; normalisasi dilakukan sebelum simpan. |
| Foto/dokumen | Database menyimpan path dan metadata; file berada di Laravel Storage/object storage. |
| Penghapusan | Soft delete untuk users, seller_profiles, dan products; laporan/audit tidak dihapus dari panel biasa. |
| Privasi | Dokumen merchant dan bukti laporan memakai disk privat serta signed URL untuk admin. |

## 5.1 Aturan foreign key

CASCADE hanya untuk data turunan aman seperti product_images dan favorites ketika produk benar-benar dipurge.

RESTRICT untuk kategori yang masih digunakan, akun admin, laporan, dan audit moderasi.

SET NULL untuk reviewer/admin yang dihapus ketika histori keputusan tetap harus dipertahankan.

# 6. Spesifikasi Tabel Inti

## 6.1 users

Sumber identitas autentikasi. Penjual tidak dibuat sebagai role baru; kemampuan menjual berasal dari seller_profiles.

| Kolom | Tipe MySQL | Aturan | Kegunaan |
| --- | --- | --- | --- |
| id | bigint unsigned | PK | ID akun. |
| name | varchar(100) | wajib | Nama pengguna. |
| district | varchar(30) | wajib | Lokasi umum akun: Sangkapura atau Tambak; bukan lokasi publik penjual. |
| village | varchar(100) | wajib | Desa pengguna; terpisah dari lokasi seller_profiles. |
| email | varchar(150) | nullable, unique | Email login; minimal email atau nomor telepon wajib ada. |
| phone | varchar(20) | nullable, unique | Nomor E.164 untuk login/notifikasi, bukan otomatis nomor publik. |
| password | varchar(255) | wajib | Hash kata sandi Laravel. |
| role | varchar(20) | default member | member atau admin; status penjual berada di seller_profiles. |
| admin_level | varchar(20) | nullable, indexed | Capability admin: moderator atau super_admin; wajib null untuk member. Admin lama di-backfill ke super_admin agar akses operasional tidak terputus. |
| status | varchar(20) | default active | active, suspended, blocked. |
| email_verified_at | timestamp | nullable | Waktu verifikasi email. |
| phone_verified_at | timestamp | nullable | Waktu verifikasi nomor telepon. |
| last_login_at | timestamp | nullable | Audit aktivitas akun. |
| remember_token | varchar(100) | nullable | Token sesi Laravel. |
| created_at / updated_at | timestamp | wajib | Jejak waktu standar. |
| deleted_at | timestamp | nullable | Soft delete untuk pemulihan/audit. |

### Pemetaan implementasi Phase 1.1

`consent_at` ditambahkan sebagai `timestamp nullable` untuk menampung persetujuan
kebijakan yang diwajibkan PRD AUTH-01 dan Implementation Plan 5.3. Nilai null
berarti belum ada persetujuan tercatat; tidak ada default waktu otomatis.
Kewajiban consent saat registrasi tetap menjadi tanggung jawab flow registrasi.

DEC-P01 menetapkan phone + password sebagai identitas utama dan email opsional.
Nullability persistence `phone` tetap mengikuti tabel di atas dan Implementation
Plan 5.1; kewajiban nomor pada registrasi serta normalisasi E.164 ditegakkan di
layer aplikasi pada tahap berikutnya. Unique phone/email mencakup record yang
soft-deleted. Phase 1.1 hanya membuat kolom `deleted_at`; perilaku SoftDeletes
pada model termasuk Phase 1.2. Tidak ada implementasi OTP atau auth flow di sini.

### Klarifikasi Phase 1.3 — lokasi akun

Keputusan Product Owner 6 September 2026: registrasi member/pembeli wajib
menyimpan `district` dan `village` pada `users`, sesuai PRD AUTH-01. Tipe mengikuti
konvensi lokasi seller_profiles, tanpa tabel wilayah baru. Lokasi akun adalah
lokasi umum pengguna; lokasi publik/operasional penjual akan diatur terpisah saat
seller activation. Registrasi tidak membuat seller_profile.

### Tabel pendukung Phase 1.7: password_recovery_challenges

Menyimpan challenge pemulihan password berbasis nomor terverifikasi, terpisah
dari `password_reset_tokens` bawaan Laravel yang memakai email. Migration:
`2026_09_06_000001_create_password_recovery_challenges_table.php`.

| Kolom | Tipe MySQL | Aturan | Kegunaan |
| --- | --- | --- | --- |
| user_id | bigint unsigned | PK, FK ke users.id, ON DELETE CASCADE | Maksimal satu challenge per akun; mengikuti hard delete akun. |
| phone | varchar(20) | wajib | Snapshot nomor E.164; token harus cocok dengan identitas ini saat reset. |
| token_hash | char(64) | wajib | SHA-256 dari token acak 256-bit; token plaintext tidak disimpan di database. |
| expires_at | timestamp | wajib, indexed | Batas penggunaan; default 15 menit dari penerbitan, dikonfigurasi di config/recovery.php. |
| created_at | timestamp | wajib | Waktu penerbitan challenge. |

Lifecycle implementasi yang diotorisasi pada Phase 1.7:

- Hanya akun aktif, tidak soft-deleted, dengan `phone_verified_at` terisi yang
  eligible pada request maupun reset. Recovery tidak mengubah status moderasi.
- Request baru mengganti challenge sebelumnya sehingga token lama tidak berlaku.
- Reset memeriksa kecocokan user/phone, hash token, dan expiry. Token ditolak
  ketika waktu sekarang mencapai atau melewati `expires_at`.
- Row lock dan transaksi menyatukan perubahan password, penghapusan challenge
  single-use, rotasi remember token, dan penghapusan session database lama akun.
- Jika notifier tidak mengirim atau gagal, challenge untuk token tersebut
  dihapus tanpa menghapus challenge lebih baru yang mungkin sudah terbit.
- Notifier tetap provider-agnostic; default delivery dinonaktifkan sampai adapter
  disetujui. Token plaintext tidak dicatat ke log.

## 6.2 seller_profiles

Profil publik penjual pribadi atau merchant, termasuk lokasi, nomor WhatsApp, badge verifikasi, dan cache reputasi.

| Kolom | Tipe MySQL | Aturan | Kegunaan |
| --- | --- | --- | --- |
| id | bigint unsigned | PK | ID profil penjual. |
| user_id | bigint unsigned | FK, unique | Satu akun memiliki maksimal satu profil penjual. |
| display_name | varchar(120) | wajib | Nama penjual atau nama toko yang tampil publik. |
| slug | varchar(150) | unique | URL profil penjual. |
| seller_type | varchar(20) | default personal | personal atau merchant. |
| bio | text | nullable | Deskripsi singkat penjual/usaha. |
| whatsapp_number | varchar(20) | wajib | Nomor publik untuk CTA WhatsApp. |
| district | varchar(30) | wajib | Sangkapura atau Tambak. |
| village | varchar(100) | wajib | Desa penjual. |
| address_text | varchar(255) | nullable | Petunjuk alamat; hindari alamat rumah terlalu rinci di ruang publik. |
| latitude / longitude | decimal(10,7) | nullable | Koordinat opsional untuk pengembangan pencarian terdekat. |
| verification_status | varchar(20) | default unverified | unverified, pending, verified, rejected. |
| operational_status | varchar(20) | default active, indexed | Status kemampuan menjual: active atau suspended; terpisah dari status akun dan verifikasi merchant. |
| verified_by / verified_at | FK + timestamp | nullable | Admin dan waktu verifikasi manual. |
| rating_average | decimal(3,2) | default 0 | Cache rata-rata rating yang terlihat publik. |
| rating_count | int unsigned | default 0 | Jumlah rating yang terlihat publik. |
| last_active_at | timestamp | nullable | Indikator aktivitas penjual. |
| seller_policy_accepted_at | timestamp | nullable | Waktu persetujuan kebijakan penjual, ditetapkan server saat aktivasi. |
| seller_policy_version | varchar(50) | nullable | Versi kebijakan penjual yang disetujui, ditetapkan server; versi development bukan copy legal final. |
| timestamps / deleted_at | timestamp | wajib/nullable | Audit dan soft delete. |

Seller policy consent tidak memakai `users.consent_at`. Aktivasi seller wajib
menerima persetujuan eksplisit, lalu server mengisi timestamp dan version.
Client tidak boleh mengirim nilai timestamp/version. DEC-P09 tetap memblokir
rilis publik sampai copy dan versi legal final disetujui.

## 6.3 categories

Taksonomi produk yang dapat berlaku untuk UMKM, Pasar Bawean, atau keduanya.

| Kolom | Tipe MySQL | Aturan | Kegunaan |
| --- | --- | --- | --- |
| id | bigint unsigned | PK | ID kategori. |
| parent_id | bigint unsigned | FK, nullable | Mendukung kategori bertingkat. |
| name | varchar(100) | wajib | Nama kategori. |
| slug | varchar(120) | unique | URL kategori. |
| marketplace_scope | varchar(20) | default all | all, umkm, atau pasar. |
| icon | varchar(80) | nullable | Nama ikon Lucide, bukan SVG tersimpan di database. |
| sort_order | smallint unsigned | default 0 | Urutan tampilan. |
| is_active | boolean | default true | Kategori dapat dinonaktifkan tanpa dihapus. |
| timestamps | timestamp | wajib | Jejak waktu standar. |

## 6.4 products

Tabel pusat katalog. Satu struktur digunakan untuk produk UMKM dan barang Pasar agar pencarian dan UI konsisten.

| Kolom | Tipe MySQL | Aturan | Kegunaan |
| --- | --- | --- | --- |
| id | bigint unsigned | PK | ID listing. |
| seller_profile_id | bigint unsigned | FK | Pemilik listing. |
| category_id | bigint unsigned | FK | Kategori aktif. |
| listing_space | varchar(20) | wajib | umkm atau pasar. |
| title | varchar(160) | wajib | Nama produk/barang. |
| slug | varchar(190) | unique | URL detail produk. |
| description | text | wajib | Deskripsi natural dan kondisi penting. |
| price | bigint unsigned | wajib | Harga Rupiah tanpa nilai pecahan. |
| condition | varchar(20) | wajib | new atau used. |
| stock_quantity | int unsigned | nullable | Stok; nullable untuk barang satuan/jasa. |
| unit | varchar(30) | nullable | pcs, bungkus, kilogram, layanan, dan sebagainya. |
| district / village | varchar | wajib | Snapshot lokasi listing agar pencarian stabil. |
| fulfillment_modes | json | wajib | Pilihan cod, pickup, local_delivery. |
| status | varchar(25) | default draft | Lifecycle komersial: draft, active, out_of_stock, sold, expired, archived. |
| moderation_status | varchar(25) | default none, indexed | State moderasi terpisah: none, pending_review, revision_required, suspended, rejected. |
| published_at | timestamp | nullable | Saat pertama kali tayang. |
| expires_at | timestamp | nullable, indexed | Wajib untuk Pasar; published_at + 30 hari. |
| renewed_at | timestamp | nullable | Terakhir diperpanjang oleh penjual. |
| is_featured | boolean | default false | Kurasi admin, bukan ranking berbayar pada MVP. |
| view_count | bigint unsigned | default 0 | Cache jumlah tampilan; analitik rinci dapat ditunda. |
| timestamps / deleted_at | timestamp | wajib/nullable | Audit dan soft delete. |

## 6.5 product_images

Metadata foto produk; file asli tidak disimpan sebagai BLOB.

| Kolom | Tipe MySQL | Aturan | Kegunaan |
| --- | --- | --- | --- |
| id | bigint unsigned | PK | ID foto. |
| product_id | bigint unsigned | FK | Produk pemilik foto. |
| disk | varchar(30) | default public | Disk Laravel Storage. |
| path | varchar(255) | wajib | Path file, bukan binary image. |
| alt_text | varchar(180) | nullable | Teks alternatif aksesibilitas. |
| is_primary | boolean | default false | Satu foto utama per produk, dijaga service layer. |
| sort_order | smallint unsigned | default 0 | Urutan galeri. |
| created_at / updated_at | timestamp | wajib | Jejak waktu standar. |

# 7. Spesifikasi Interaksi dan Kepercayaan

## 7.1 favorites

Produk tersimpan milik pengguna login.

| Kolom | Tipe MySQL | Aturan | Kegunaan |
| --- | --- | --- | --- |
| id | bigint unsigned | PK | ID favorit. |
| user_id | bigint unsigned | FK | Hanya pengguna login. |
| product_id | bigint unsigned | FK | Produk yang disimpan. |
| created_at | timestamp | wajib | Waktu menyimpan. |
| unique(user_id, product_id) | constraint | unique | Mencegah favorit ganda. |

## 7.2 reviews

Rating reputasi penjual. Karena transaksi terjadi di WhatsApp, rating tidak diklaim sebagai verified purchase pada MVP.

| Kolom | Tipe MySQL | Aturan | Kegunaan |
| --- | --- | --- | --- |
| id | bigint unsigned | PK | ID rating/ulasan. |
| reviewer_user_id | bigint unsigned | FK, wajib | Rating hanya dari pengguna login. |
| seller_profile_id | bigint unsigned | FK, wajib | Reputasi melekat pada penjual. |
| product_id | bigint unsigned | FK, nullable | Produk konteks saat rating diberikan. |
| rating | tinyint unsigned | 1 sampai 5 | CHECK rating BETWEEN 1 AND 5. |
| comment | varchar(600) | nullable | Ulasan singkat dan sopan. |
| moderation_status | varchar(20) | default visible | visible atau hidden. |
| timestamps | timestamp | wajib | Rating dapat diperbarui oleh pemiliknya. |
| unique(reviewer, seller) | constraint | unique | Satu akun hanya memiliki satu rating aktif per penjual. |

Batas makna rating Rating menunjukkan reputasi komunitas, bukan bukti transaksi di dalam platform. UI harus menggunakan label 'rating pengguna' atau 'ulasan komunitas', bukan 'pembelian terverifikasi'.

## 7.3 reports

Laporan terhadap produk atau penjual. Laporan tamu diperbolehkan agar barang ilegal mudah dilaporkan, dengan CAPTCHA dan rate limit. Phase 8 tidak menyimpan fingerprint IP; `reporter_ip_hash` tetap nullable dan tidak diisi.

| Kolom | Tipe MySQL | Aturan | Kegunaan |
| --- | --- | --- | --- |
| id | bigint unsigned | PK | ID laporan. |
| report_number | varchar(24) | unique | Nomor publik, contoh LB-2026-000018. |
| reporter_user_id | bigint unsigned | FK, nullable | Nullable agar barang ilegal tetap mudah dilaporkan. |
| reporter_contact | varchar(150) | nullable | Kontak opsional untuk tindak lanjut laporan tamu. |
| reporter_ip_hash | char(64) | nullable | Disediakan untuk kompatibilitas schema; tetap null pada Phase 8 karena fingerprint IP belum diaktifkan. |
| product_id | bigint unsigned | FK, nullable | Target produk. |
| seller_profile_id | bigint unsigned | FK, nullable | Target penjual. |
| reason | varchar(30) | wajib | illegal_item, fraud, false_info, inappropriate, other. |
| description | text | wajib | Penjelasan singkat pelapor. |
| evidence_path | varchar(255) | nullable, legacy | Kompatibilitas desain satu-file lama; bukti baru memakai `report_evidences`. |
| priority | varchar(15) | default normal | normal, high, urgent. |
| status | varchar(20) | default pending | pending, reviewing, resolved, rejected. |
| assigned_admin_id | bigint unsigned | FK, nullable | Admin penanggung jawab. |
| resolution / admin_note | text | nullable | Keputusan internal dan ringkasan hasil. |
| resolved_at | timestamp | nullable | Waktu penyelesaian. |
| timestamps | timestamp | wajib | Jejak waktu standar. |
| target check | constraint | wajib | Tepat satu dari product_id atau seller_profile_id harus terisi. |

Status UI canonical: `pending` = **Menunggu ditinjau** (danger/merah), `reviewing` = **Sedang ditinjau** (warning/kuning), `resolved` = **Selesai ditinjau** (success/hijau), dan `rejected` = **Ditolak** (neutral/abu-abu). Tidak ada status `closed`.

## 7.4 report_status_histories

Riwayat append-only untuk halaman status laporan dan audit admin.

| Kolom | Tipe MySQL | Aturan | Kegunaan |
| --- | --- | --- | --- |
| id | bigint unsigned | PK | ID perubahan status. |
| report_id | bigint unsigned | FK | Laporan induk. |
| actor_user_id | bigint unsigned | FK, nullable | Admin/pelapor; nullable untuk proses sistem. |
| from_status | varchar(20) | nullable | Status sebelumnya. |
| to_status | varchar(20) | wajib | Status baru. |
| note | varchar(500) | nullable | Catatan yang aman ditampilkan atau catatan internal sesuai policy. |
| created_at | timestamp | wajib | Tidak dapat diedit setelah dibuat. |

### 7.4A report_evidences

Bukti laporan baru disimpan sebagai record terpisah sesuai DEC-034. Laporan lama tanpa bukti atau dengan `reports.evidence_path` tetap valid dan tidak memerlukan backfill.

| Kolom | Tipe MySQL | Aturan | Kegunaan |
| --- | --- | --- | --- |
| id | bigint unsigned | PK | ID bukti. |
| report_id | bigint unsigned | FK, indexed, cascade delete | Laporan pemilik bukti. |
| disk | varchar(30) | default local | Disk Laravel privat. |
| path | varchar(255) | unique | Path acak buatan server; tidak diterima dari client. |
| original_filename | varchar(180) | wajib | Nama aman untuk respons unduhan terotorisasi. |
| mime_type | varchar(100) | wajib | MIME yang diperiksa server. |
| size | bigint unsigned | wajib | Ukuran file dalam byte. |
| timestamps | timestamp | wajib | Jejak waktu standar. |

Satu laporan dapat memiliki nol sampai tiga bukti JPEG, PNG, atau PDF, masing-masing maksimal 5 MB. File tidak memiliki URL publik dan hanya dapat diunduh setelah authorization.

## 7.5 verification_requests

Pengajuan upgrade merchant yang selalu diperiksa manual oleh admin.

| Kolom | Tipe MySQL | Aturan | Kegunaan |
| --- | --- | --- | --- |
| id | bigint unsigned | PK | ID pengajuan. |
| request_number | varchar(24) | unique | Nomor pengajuan merchant. |
| seller_profile_id | bigint unsigned | FK | Profil yang mengajukan upgrade. |
| active_seller_profile_id | bigint unsigned | nullable, unique, FK | Penanda constraint satu pengajuan aktif per profil; null untuk histori terminal. |
| business_name | varchar(150) | wajib | Nama UMKM/usaha. |
| owner_name | varchar(120) | wajib | Nama penanggung jawab. |
| business_category | varchar(100) | wajib | Kategori usaha saat pengajuan. |
| business_description | text | wajib | Ringkasan produk dan kegiatan usaha. |
| business_number | varchar(100) | nullable | NIB/nomor izin bila tersedia; bukan syarat wajib. |
| district / village / address | varchar | wajib | Lokasi usaha untuk pemeriksaan manual. |
| whatsapp_number | varchar(20) | wajib | Nomor yang dapat dihubungi admin. |
| status | varchar(20) | default pending | pending, reviewing, revision_required, approved, rejected. |
| reviewing_at | timestamp | nullable | Waktu pemeriksaan dimulai. |
| reviewed_by | bigint unsigned | FK, nullable | Admin pemeriksa. |
| admin_note | text | nullable | Catatan keputusan/perbaikan. |
| submitted_at / reviewed_at / timestamps | timestamp | wajib/nullable | Pengukuran SLA dan jejak waktu standar. |

`active_seller_profile_id` sama dengan `seller_profile_id` untuk status pending,
reviewing, dan revision_required. Unique constraint mencegah pengajuan aktif yang
bersaing; field menjadi null setelah status terminal agar riwayat lama tetap ada.

### 7.5A verification_evidences

Bukti pendukung ternormalisasi agar satu pengajuan dapat memiliki satu atau lebih
file tanpa membuat kolom dokumen berulang pada verification_requests.

| Kolom | Tipe MySQL | Aturan | Kegunaan |
| --- | --- | --- | --- |
| id | bigint unsigned | PK | ID bukti. |
| verification_request_id | bigint unsigned | FK, cascade delete | Pengajuan pemilik bukti. |
| category | varchar(40) | wajib | NIB, izin usaha, aktivitas/tempat usaha, atau dokumen usaha lain. |
| disk | varchar(30) | default local | Disk Laravel privat; bukan public disk. |
| path | varchar(255) | unique | Path acak buatan server, tidak pernah diterima dari client. |
| original_filename | varchar(180) | wajib | Nama aman untuk tampilan/download terotorisasi. |
| mime_type | varchar(100) | wajib | MIME hasil pemeriksaan server. |
| size | bigint unsigned | wajib | Ukuran file dalam byte. |
| timestamps | timestamp | wajib | Jejak waktu standar. |

Minimal satu bukti diwajibkan oleh DEC-026. JPEG, PNG, dan PDF diterima dengan
validasi MIME/ukuran. NIB dan KTP tidak wajib. Bukti tetap privat dan hanya dapat
diambil melalui route aplikasi setelah authorization.

## 7.6 contact_clicks

Pencatatan CTA WhatsApp sebagai indikator dampak tanpa memaksa pembeli login.

| Kolom | Tipe MySQL | Aturan | Kegunaan |
| --- | --- | --- | --- |
| id | bigint unsigned | PK | ID peristiwa klik. |
| product_id | bigint unsigned | FK | Produk sumber kontak. |
| seller_profile_id | bigint unsigned | FK | Penjual tujuan. |
| user_id | bigint unsigned | FK, nullable | Nullable karena klik WA tidak membutuhkan login. |
| session_hash | char(64) | nullable | Mengurangi hitungan klik berulang tanpa identitas langsung. |
| source | varchar(30) | nullable | home, catalog, search, favorite, direct. |
| clicked_at | timestamp | wajib | Waktu klik; cocok untuk indikator dampak. |

## 7.7 moderation_actions

Audit tindakan admin terhadap merchant, listing, rating, dan laporan.

| Kolom | Tipe MySQL | Aturan | Kegunaan |
| --- | --- | --- | --- |
| id | bigint unsigned | PK | ID audit moderasi. |
| admin_user_id | bigint unsigned | FK | Admin pelaksana. |
| action | varchar(40) | wajib | verify, reject, suspend, restore, hide_review, resolve_report, dan lain-lain. |
| product_id | bigint unsigned | FK, nullable | Target produk bila relevan. |
| seller_profile_id | bigint unsigned | FK, nullable | Target penjual bila relevan. |
| user_id | bigint unsigned | FK, nullable | Target akun bila relevan pada fase administrasi akun. |
| report_id | bigint unsigned | FK, nullable | Laporan sumber tindakan bila ada. |
| verification_request_id | bigint unsigned | FK, nullable | Pengajuan merchant yang menjadi konteks tindakan. |
| note | varchar(600) | wajib | Alasan tindakan admin. |
| reason_code | varchar(50) | nullable, indexed | Kategori alasan canonical untuk tindakan Phase 9; nullable agar histori Phase 8 tetap valid. |
| subject_message | varchar(600) | nullable | Pesan aman untuk subjek tindakan, terpisah dari catatan internal. |
| reverses_moderation_action_id | bigint unsigned | FK self, nullable, unique | Menunjuk tepat satu tindakan yang dibalik tanpa mengubah histori lama. |
| metadata | json | nullable | Snapshot status lama/baru atau konteks tambahan. |
| created_at | timestamp | wajib | Log append-only. |

`moderation_actions` bersifat append-only pada application layer: record yang sudah dibuat tidak dapat diubah atau dihapus. State akhir ditentukan sebelum record audit ditulis sehingga metadata before/after disimpan sekali.

Moderasi produk umum dan moderasi terkait laporan memakai ledger yang sama tetapi tetap memiliki action berbeda. Pemulihan hanya membersihkan proyeksi `moderation_status=suspended` bila tidak ada penangguhan umum atau berbasis laporan lain yang masih aktif. Penangguhan seller mengubah `seller_profiles.operational_status` saja dan tidak mengubah lifecycle maupun moderation state produk secara massal.

## 7.8 moderation_appeals

Satu banding in-app per tindakan enforcement, terpisah dari report workflow.

| Kolom | Tipe MySQL | Aturan | Kegunaan |
| --- | --- | --- | --- |
| id | bigint unsigned | PK | ID banding. |
| moderation_action_id | bigint unsigned | FK, unique | Enforcement canonical yang dibanding. |
| appellant_user_id | bigint unsigned | FK, indexed | Pemilik subjek terdampak; diturunkan server-side. |
| status | varchar(20) | indexed, default pending | pending, reviewing, upheld, overturned. |
| reason | text | wajib | Alasan banding dari pemohon/operator. |
| assigned_admin_id | bigint unsigned | FK, nullable | Pemeriksa pertama yang mengambil banding. |
| decision_note | text | nullable | Hasil aman yang dapat disampaikan kepada pemohon. |
| resolved_at | timestamp | nullable | Waktu keputusan terminal. |
| timestamps | timestamp | wajib | Waktu pencatatan/perubahan workflow. |

Banding account suspended/blocked dicatat operator sesuai `DEC-049`; client tidak
dapat memilih appellant. Pengajuan banding tidak mengubah enforcement. Reversal
hanya terjadi setelah keputusan overturned dan pemeriksaan state/ledger terkini.

# 8. Lifecycle dan Aturan Bisnis

## 8.1 Produk Pasar Bawean

| Peristiwa | Status/field | Aturan |
| --- | --- | --- |
| Penjual menerbitkan | active | Langsung tayang setelah validasi konten; published_at=now dan expires_at=now+30 hari. |
| Penjual menandai terjual | sold | Tidak tampil di hasil aktif, tetapi tetap ada di dashboard dan histori. |
| Melewati 30 hari | expired | Scheduler harian mengubah listing active menjadi expired. |
| Penjual memperpanjang | active | expires_at=now+30 hari dan renewed_at=now; foto/data dapat diperbarui. |
| Laporan serius | moderation_status=suspended | Admin dapat menangguhkan sementara tanpa mencampur state moderasi dengan lifecycle komersial; tidak otomatis hilang hanya karena satu laporan. |
| Penjual mengarsipkan | archived | Listing disembunyikan tanpa menghapus data. |

## 8.2 Katalog UMKM

Hanya seller_profile dengan seller_type=merchant dan verification_status=verified yang dapat menerbitkan listing_space=umkm.

Pengajuan merchant yang pending atau rejected tidak menghapus kemampuan pengguna menjual sebagai pribadi di Pasar Bawean.

Produk UMKM tidak memiliki masa kedaluwarsa 30 hari, tetapi stok kosong dan aktivitas lama perlu terlihat di dashboard penjual.

## 8.3 Verifikasi merchant

| Dari | Ke | Pemicu |
| --- | --- | --- |
| unverified | pending | Penjual mengirim verification_request lengkap. |
| pending | reviewing | Admin membuka dan mengambil antrean. |
| reviewing | approved | Admin menyetujui; seller_type=merchant dan verification_status=verified. |
| reviewing | revision_required | Admin memberi alasan perbaikan yang dapat ditindaklanjuti. |
| reviewing | rejected | Admin memberi alasan; pengajuan menjadi histori terminal. |
| revision_required | pending | Seller memperbaiki dan mengirim ulang pengajuan yang sama. |
| verified | unverified | Pencabutan manual karena pelanggaran; wajib moderation_action. |

Setelah pencabutan, seller tetap bertipe `merchant` dan histori pengajuan serta
audit pencabutan dipertahankan. Akun aktif dengan seller aktif dapat membuat
pengajuan baru hanya bila ledger memiliki tindakan pencabutan canonical; status
verifikasi berubah ke `pending` dan pengajuan baru kembali melalui review
manual. Pengajuan lama tidak digunakan ulang dan tidak ada pemulihan otomatis.

Reason code Phase 9 adalah identifier teknis yang stabil, bukan rumusan hukum
final. Reason laporan `illegal_item` hanya menaikkan prioritas antrean dan tidak
otomatis menghasilkan keputusan pelanggaran atau tindakan moderasi.

## 8.4 Pelaporan barang ilegal

Reason illegal_item otomatis memberi priority=urgent dan notifikasi admin.

Sistem tidak menyatakan sebuah barang ilegal secara otomatis; admin meninjau bukti dan kebijakan kategori terlarang.

Admin dapat suspend listing selama pemeriksaan, restore bila tidak terbukti, atau archive/block bila terbukti.

Setiap perubahan membuat report_status_history dan moderation_action dalam satu database transaction.

# 9. Indeks, Constraint, dan Pencarian

| Tabel | Indeks/constraint | Tujuan |
| --- | --- | --- |
| users | unique(email), unique(phone), index(status) | Login dan kontrol akses. |
| seller_profiles | unique(user_id), unique(slug), index(verification_status, district) | Profil, badge, dan filter lokasi. |
| categories | unique(slug), index(parent_id, is_active, sort_order) | Navigasi kategori. |
| products | index(status, listing_space, category_id), index(district, village), index(price), index(expires_at) | Katalog mobile, filter, dan job kedaluwarsa. |
| products | FULLTEXT(title, description) bila MySQL search dipakai | Pencarian MVP; dapat diganti Meilisearch pada skala lebih besar. |
| product_images | index(product_id, sort_order) | Galeri terurut. |
| favorites | unique(user_id, product_id) | Cegah duplikasi. |
| reviews | unique(reviewer_user_id, seller_profile_id), index(seller_profile_id, moderation_status) | Satu rating per penjual dan kalkulasi reputasi. |
| reports | index(status, priority, created_at), index(product_id), index(seller_profile_id) | Antrean admin dan investigasi target. |
| verification_requests | index(status, submitted_at), index(seller_profile_id) | Antrean verifikasi manual. |
| contact_clicks | index(product_id, clicked_at), index(seller_profile_id, clicked_at) | Metrik kontak produk/penjual. |

Urutan default katalog active lebih dulu, lalu is_featured, kemudian published_at terbaru. Rating tidak boleh menjadi satu-satunya ranking agar penjual baru tetap memperoleh kesempatan tampil.

# 10. Keamanan dan Privasi

| Risiko | Kontrol minimum |
| --- | --- |
| Spam laporan tamu | CAPTCHA, rate limit per session/IP hash, batas ukuran bukti, dan validasi server-side. |
| Manipulasi rating | Login wajib, satu rating per akun per penjual, cooldown perubahan, kemampuan admin menyembunyikan penyalahgunaan. |
| Nomor WhatsApp terekspos | Penjual menyetujui nomor publik; nomor akun login dan nomor publik dipisahkan. |
| Dokumen merchant bocor | Private storage, authorization admin, signed URL singkat, dan tidak masuk response API publik. |
| Barang ilegal | Kategori terlarang, keyword warning, laporan urgent, suspensi manual, dan audit keputusan. |
| Mass assignment | DTO/Form Request whitelist, policy per resource, dan ownership check seller_profile_id. |
| File berbahaya | Validasi MIME sebenarnya, ukuran, random filename, image re-encode, dan malware scan bila tersedia. |
| Kehilangan data | Backup otomatis, uji restore, soft delete, dan retensi audit. |

## 10.1 Retensi yang disarankan

contact_clicks detail: 12 bulan, lalu agregasi statistik dapat dipertahankan.

reporter_ip_hash: maksimal 30 hari kecuali dibutuhkan untuk investigasi keamanan aktif.

Bukti laporan dan dokumen merchant: tinjau berkala; hapus saat tidak lagi dibutuhkan secara operasional/legal.

moderation_actions dan report_status_histories: pertahankan selama akun/produk terkait masih berada dalam masa audit.

# 11. Rencana Implementasi Laravel

## 11.1 Urutan migration

users

seller_profiles dan categories

products dan product_images

favorites dan reviews

verification_requests

reports dan report_status_histories

contact_clicks dan moderation_actions

## 11.2 Model dan relasi Eloquent

| Model | Relasi utama |
| --- | --- |
| User | hasOne SellerProfile; hasMany Favorites, Reviews, Reports; admin actions. |
| SellerProfile | belongsTo User; hasMany Products, Reviews, VerificationRequests, ContactClicks. |
| Category | belongsTo parent; hasMany children and Products. |
| Product | belongsTo SellerProfile/Category; hasMany ProductImages, Favorites, ContactClicks; may have Reports. |
| Report | belongsTo optional reporter, product or seller, assigned admin; hasMany ReportStatusHistories. |
| VerificationRequest | belongsTo SellerProfile and optional reviewer admin. |

## 11.3 Policy dan service

ProductPolicy: hanya pemilik aktif atau admin yang dapat mengubah, menjual, memperpanjang, atau mengarsipkan listing.

MerchantPublishingService: menolak listing UMKM jika merchant belum verified.

PublishProductService: mengisi published_at dan expires_at secara atomik sesuai listing_space.

ReviewService: upsert rating per user/seller dan menghitung ulang cache rating dalam transaction.

ReportWorkflowService: mengubah status laporan, menyimpan history, dan mencatat moderation_action.

## 11.4 Scheduled jobs

| Job/command | Jadwal | Perilaku |
| --- | --- | --- |
| products:expire-pasar | Setiap hari 00.15 WIB | Update active menjadi expired jika listing_space=pasar dan expires_at<=now. |
| products:expiry-reminder | Harian | Notifikasi penjual H-3 sebelum kedaluwarsa. |
| ratings:recalculate | Malam hari + event-driven | Rekonsiliasi cache rating_average dan rating_count. |
| privacy:purge-session-hashes | Harian | Hapus reporter/session hash melewati retensi. |

# 12. Endpoint dan Kebutuhan Data

| Akses | Route | Data utama |
| --- | --- | --- |
| Publik | GET /, /katalog, /pasar | Produk active, foto utama, harga, lokasi, rating penjual. |
| Publik | GET /produk/{slug} | Detail, galeri, kondisi, fulfillment, penjual, status verifikasi. |
| Publik | POST /produk/{id}/contact | Catat contact_click lalu kembalikan URL WhatsApp. |
| Publik | POST /laporan | Target, alasan, deskripsi, bukti opsional, CAPTCHA/rate-limit. |
| Login | POST /favorit, /rating | user_id dari session; jangan diterima dari form. |
| Penjual | resource /dashboard/produk | Ownership via seller_profile, publish rules, expiry. |
| Penjual | POST /dashboard/merchant | Buat verification_request pending. |
| Admin | resource /admin/verifikasi | Review manual dan audit tindakan. |
| Admin | resource /admin/laporan | Assign, suspend/restore, resolve/reject. |

## 12.1 Query katalog minimum

Selalu filter status=active dan deleted_at IS NULL.

Katalog UMKM: listing_space=umkm serta penjual verified.

Pasar Bawean: listing_space=pasar dan expires_at>now.

Filter utama: category_id, district, village, price range, condition, dan seller rating.

Response list hanya membawa foto utama; galeri penuh dimuat pada halaman detail agar hemat data mobile.

# 13. Seeder dan Data Awal

| Seeder | Isi minimum |
| --- | --- |
| AdminSeeder | Satu admin awal dari environment variable; wajib mengganti password pada login pertama. |
| CategorySeeder | Kuliner, Oleh-oleh, Kerajinan, Hasil Laut, Pertanian, Jasa, Elektronik, Kendaraan, Rumah Tangga, Fashion, Lainnya. |
| DemoSellerSeeder | Profil penjual Sangkapura dan Tambak; bedakan personal, merchant verified, dan pending. |
| DemoProductSeeder | Produk lokal serta barang bekas realistis; foto harus jelas dan berlisensi/berizin. |
| PolicySeeder | Daftar kategori/barang yang dilarang dan reason laporan. |

Data demo Data contoh untuk lomba harus ditandai sebagai demonstrasi. Ketika platform dipakai publik, hanya produk yang benar-benar dimiliki atau disetujui penjual yang boleh ditampilkan.

# 14. Pengujian Database

| Skenario uji | Hasil yang wajib |
| --- | --- |
| Tamu klik WhatsApp | Redirect berhasil dan contact_click tersimpan dengan user_id null. |
| Penjual pribadi publish Pasar | Listing langsung active; expires_at tepat 30 hari. |
| Penjual pribadi publish UMKM | Ditolak sampai merchant verified. |
| Scheduler kedaluwarsa | Hanya listing Pasar active yang melewati expires_at menjadi expired. |
| Perpanjang listing | Status kembali active dan expires_at diperbarui 30 hari dari waktu renewal. |
| Tamu memberi rating | Ditolak 401/redirect login. |
| User memberi rating kedua | Record lama di-update; tidak muncul duplikasi. |
| Lapor barang ilegal | Priority urgent; laporan dan history awal tercipta dalam transaction. |
| Admin suspend listing | Produk tidak muncul publik dan moderation_action tercatat. |
| Admin approve merchant | seller_type dan verification_status berubah atomik; reviewer tercatat. |
| Akses dokumen merchant | Seller pemilik dan admin berwenang dapat mengakses melalui route terkontrol; guest/seller lain menerima 403/404 aman. |
| Hapus kategori terpakai | Operasi ditolak atau kategori dinonaktifkan. |

# 15. Definition of Done

Seluruh migration dapat dijalankan dari database kosong dan rollback tanpa error.

Semua foreign key, unique constraint, index, dan check constraint teruji.

Factory dan seeder menyediakan data Sangkapura/Tambak untuk pengujian mobile.

Policy mencegah penjual mengubah produk milik akun lain dan melindungi area admin.

Klik WhatsApp publik, rating login, verifikasi manual, laporan, dan expiry 30 hari lolos feature test.

Dokumen privat tidak muncul di response publik atau URL permanen.

Query katalog tidak menghasilkan N+1 dan memakai eager loading foto utama/penjual.

Backup dan prosedur restore diuji sebelum peluncuran publik.

Kesiapan tahap berikutnya Dengan dokumen ini, tahap Database Design selesai. Langkah berikutnya adalah menyusun arsitektur teknis dan backlog implementasi, kemudian membuat proyek Laravel, migration, model, policy, seed data, antarmuka mobile-first, testing, dan deployment.

# Lampiran A. Matriks Status

| Entitas | Status | Arti |
| --- | --- | --- |
| Product lifecycle | draft | Belum terlihat publik. |
| Product lifecycle | active | Tampil di katalog/pencarian hanya ketika moderation_status=none. |
| Product lifecycle | out_of_stock | Stok habis; tidak termasuk hasil active default. |
| Product lifecycle | sold | Ditandai terjual oleh penjual. |
| Product lifecycle | expired | Masa 30 hari Pasar selesai. |
| Product lifecycle | archived | Disembunyikan pemilik/admin. |
| Product moderation | none | Tidak ada state moderasi yang memblokir publikasi. |
| Product moderation | pending_review | Menunggu tinjauan sesuai rule yang berlaku. |
| Product moderation | revision_required | Memerlukan revisi sebelum dapat diterbitkan. |
| Product moderation | suspended | Ditangguhkan admin dan tidak tampil publik. |
| Product moderation | rejected | Ditolak dan tidak tampil publik. |
| Verification | pending | Pengajuan diterima. |
| Verification | reviewing | Sedang diperiksa admin. |
| Verification | revision_required | Seller perlu memperbaiki pengajuan yang sama. |
| Verification | approved | Merchant disetujui. |
| Verification | rejected | Ditolak dengan alasan. |
| Report | pending | Menunggu admin. |
| Report | reviewing | Sedang ditangani. |
| Report | resolved | Tindakan/keputusan selesai. |
| Report | rejected | Tidak terbukti/tidak relevan. |

# Lampiran B. Checklist Sebelum Coding

Tetapkan metode login utama: email, nomor telepon, atau keduanya.

Tetapkan daftar kategori terlarang dan prosedur eskalasi laporan urgent.

Tetapkan batas jumlah/ukuran foto produk dan bukti laporan.

Tetapkan SLA verifikasi merchant serta siapa admin pemeriksanya.

Tetapkan aturan perpanjangan listing Pasar dan batas frekuensinya.

Tetapkan penyedia penyimpanan file serta domain produksi.

Tetapkan kebijakan privasi dan syarat penggunaan sebelum pengguna publik mendaftar.

---

## Repository Implementation Map

Bagian ini tidak menambah requirement baru. Ini memetakan spesifikasi sumber ke artefak Laravel yang nantinya harus dibuat.

```text
database/
├── migrations/
│   ├── users
│   ├── seller_profiles
│   ├── categories
│   ├── products
│   ├── product_images
│   ├── favorites
│   ├── reviews
│   ├── verification_requests
│   ├── reports
│   ├── report_status_histories
│   ├── contact_clicks
│   └── moderation_actions
├── factories/
└── seeders/

app/
├── Models/
├── Policies/
├── Services/
├── Enums/
└── Console/Commands/
```

### Migration order

1. `users`
2. `seller_profiles`, `categories`
3. `products`, `product_images`
4. `favorites`, `reviews`
5. `verification_requests`
6. `reports`, `report_status_histories`
7. `contact_clicks`, `moderation_actions`

### Required domain services

- `MerchantPublishingService` — menolak publish UMKM ketika merchant belum verified.
- `PublishProductService` — mengisi `published_at` dan `expires_at` secara atomik sesuai `listing_space`.
- `ReviewService` — upsert rating per user/seller dan hitung ulang cache reputasi dalam transaction.
- `ReportWorkflowService` — transisi status laporan + history + moderation action dalam transaction.

### Required scheduled commands

- `products:expire-pasar` — setiap hari 00.15 WIB.
- `products:expiry-reminder` — harian, H-3 expiry.
- `ratings:recalculate` — malam hari + event-driven.
- `privacy:purge-session-hashes` — harian sesuai retensi.

### Database implementation gate

Database layer belum dianggap selesai sampai:

- seluruh migration bisa dijalankan dari database kosong;
- rollback berjalan tanpa error;
- FK, unique, index, dan check constraint diuji;
- policy ownership teruji;
- expiry 30 hari teruji;
- public WhatsApp click dengan `user_id = null` teruji;
- rating guest ditolak;
- merchant verification manual teruji;
- laporan barang ilegal membuat priority urgent sesuai rule;
- dokumen privat tidak bocor ke public response;
- query katalog bebas N+1 untuk jalur utama;
- seeder menyediakan data realistis Sangkapura dan Tambak;
- backup dan restore pernah diuji.

---

## Open Decisions Before Coding

Dokumen sumber masih meminta keputusan berikut sebelum implementasi production dikunci:

- metode login utama: email, nomor telepon, atau keduanya;
- daftar kategori/barang terlarang dan prosedur eskalasi urgent;
- batas jumlah/ukuran foto produk dan bukti laporan;
- SLA verifikasi merchant dan admin pemeriksa;
- aturan perpanjangan listing Pasar dan batas frekuensinya;
- provider penyimpanan file dan domain production;
- kebijakan privasi dan syarat penggunaan.

Jangan mengarang nilai final untuk keputusan di atas. Gunakan placeholder/config yang fleksibel sampai Product Owner memutuskan dan keputusan dicatat di `docs/DECISION_LOG.md`.
