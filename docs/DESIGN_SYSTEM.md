# Bawean Marketplace — Design System

**Version:** 1.0  
**Source baseline:** `STYLE_GUIDE_WIREFRAME_BAWEAN_MARKETPLACE_V1.0(1).docx`  
**Source date:** 4 September 2026  
**Implementation target:** Blade + Tailwind CSS + Alpine.js  
**Repository status:** Developer-friendly visual and interaction baseline

> **Source fidelity rule:** File ini menerjemahkan Style Guide + Wireframe v1.0 menjadi dokumentasi engineering. Arah visual, token, typography, layout, component contract, state, accessibility, photography, wireframe behavior, dan anti-template guardrail dipertahankan dari sumber. Jangan mengarang keputusan visual yang belum disetujui.

> **Authority rule:** Untuk keputusan visual implementasi, dokumen ini lebih spesifik daripada bagian UX/UI lama di PRD. Jika ada perbedaan token visual, gunakan Design System ini sampai Product Owner mencatat keputusan baru di `docs/DECISION_LOG.md`.

---

## Implementation Snapshot

- Buyer-first dan mobile-first.
- Baseline viewport pertama: `360 × 800 px`.
- Visual: startup lokal modern, hijau dominan + putih, ringan, transaksional.
- Identitas lokal muncul lewat konten Bawean, bukan dekorasi wisata.
- Katalog UMKM = grid produk.
- Pasar Bawean = daftar vertikal/list.
- Search, harga, lokasi, kondisi, reputasi, dan trust signal harus cepat terlihat.
- Plus Jakarta Sans sebagai font utama; Inter/system sans sebagai fallback.
- Lucide Icons, stroke 2 px.
- Radius utama 6–8 px.
- Tanpa gradient, orb, glassmorphism, nested card, atau chart dekoratif.
- Semua state dan accessibility adalah bagian dari Definition of Done.

---

## Canonical Design Tokens

### Colors

| Token | Value | Usage |
| --- | --- | --- |
| `primary-800` | `#145A3B` | Hover/pressed, heading beraksen |
| `primary-700` | `#176B46` | CTA utama, link aktif, icon utama |
| `primary-600` | `#1F7A50` | Accent pendukung, status aktif |
| `primary-100` | `#DDF3E7` | Selected chip, badge lembut |
| `primary-50` | `#F0F9F4` | Trust section, highlight ringan |
| `teal-700` | `#0F6B72` | Aksen sekunder dari logo |
| `gold-600` | `#B7791F` | Rating dan aksen terbatas |
| `ink` | `#17211D` | Teks utama |
| `muted` | `#5F6B66` | Metadata, placeholder |
| `border` | `#D9E2DD` | Divider, border input/card |
| `surface` | `#F6F8F7` | Latar section/panel |
| `danger` | `#B42318` | Error dan tindakan laporan |

#### Contrast rules

- Teks putih hanya pada `primary-700/800`, `teal-700`, dan `danger`.
- `primary-600` jangan dipakai sebagai tombol kecil dengan teks putih sebelum kontras diverifikasi.
- Rating memakai `gold-600` bersama angka/label; warna bukan satu-satunya pembeda.
- Success/warning/error selalu memakai label atau icon selain warna.
- Tidak ada gradient pada hero, button, card, dashboard, atau permukaan utama.

### Typography

**Primary font:** Plus Jakarta Sans  
**Fallback:** Inter, system sans-serif

| Role | Mobile | Desktop | Weight | Usage |
| --- | --- | --- | --- | --- |
| Display/H1 | 28/36 px | 36/44 px | 700 | Hero, max 2 lines |
| H1 page | 24/32 px | 30/38 px | 700 | Page title |
| H2 section | 20/28 px | 24/32 px | 700 | Section title |
| H3/card | 17/24 px | 18/26 px | 600 | Card/panel title |
| Body | 16/24 px | 16/24 px | 400 | Main text |
| Body compact | 14/20 px | 14/20 px | 400/500 | Cards/dashboard |
| Metadata | 13/18 px | 13/18 px | 400/600 | Location/rating/time |
| Label | 12/16 px | 12/16 px | 600 | Badge/helper |

Typography rules:

- letter spacing `0`;
- no negative tracking;
- product name max 2 lines on cards;
- price and location must not truncate;
- use sentence case except wordmark/short status labels;
- use tabular numerals for prices when available;
- long-form body minimum 16 px.

### Iconography

- Library: Lucide Icons.
- Stroke: 2 px.
- Default size: 20 px.
- Metadata size: 16 px.
- Bottom nav: 24 px.
- Icon-only controls require accessible labels and desktop tooltip.
- Do not create decorative icons from logo elements.

Recommended icons: `search`, `map-pin`, `star`, `badge-check`, `message-circle`, `flag`, `heart`, `plus`, `package`, `store`, `user`, `menu`, `chevron`, `more-horizontal`.

### Spacing and shape

| Token | Value | Usage |
| --- | --- | --- |
| `space-1` | 4 px | icon-label gap |
| `space-2` | 8 px | inside card |
| `space-3` | 12 px | mobile card-grid gap |
| `space-4` | 16 px | mobile screen padding / field gap |
| `space-6` | 24 px | between blocks |
| `space-8` | 32 px | mobile sections |
| `space-12` | 48 px | desktop sections |
| `radius-sm` | 6 px | input/chip/badge |
| `radius-md` | 8 px | card/button/modal |

- Touch target minimum: `44 × 44 px`.
- Primary CTA height: `48–52 px`.
- No nested cards.
- Use spacing/divider before heavy shadow.
- Shadow only for dropdown, bottom sheet, sticky CTA, dialog.

---

## Responsive Layout Contract

| Viewport | Grid | Gutter | Main behavior |
| --- | --- | --- | --- |
| 360–639 | 4 col | 16 px | Bottom nav; filter bottom sheet; UMKM 2 col; Pasar list |
| 640–767 | 6 col | 20 px | Larger cards; selected dialogs; bottom nav remains |
| 768–1023 | 8 col | 24 px | Top nav; filter drawer; 3-col products; 2-col forms allowed |
| 1024–1279 | 12 col | 24 px | Sidebar filter; 4-col products; persistent dashboard sidebar |
| ≥1280 | 12 col | 24 px | Max container 1200 px; extra space becomes margin |

Desktop extends mobile hierarchy. It must not introduce a different information architecture or add decorative content just because more space exists.

---

## Photography and Product Content

Bawean identity should come primarily from authentic product, seller, packaging, production, store, and location imagery.

| Asset | Specification |
| --- | --- |
| Hero | 16:9 or 3:1 desktop; 4:3 mobile crop; safe focal point |
| UMKM product card | 4:3; minimum 800×600; bright, product fully visible |
| Pasar Bawean item | 4:3; minimum 800×600; actual item, multiple angles encouraged for used goods |
| Avatar/store | 1:1; minimum 400×400; business logo or representative image with permission |
| Report evidence | JPG/PNG/PDF private; never public |

Quality gate:

- reject dark, blurry, extreme-crop, or unrelated images;
- neutral placeholder on image failure;
- never use gradient as image fallback;
- optimize WebP/AVIF;
- provide responsive `srcset`;
- preserve aspect ratio to prevent layout shift;
- informative images require meaningful alt text;
- demo assets must be real or clearly marked demonstration data.

---

## Core Component Contract

| Component | Core spec | Required states |
| --- | --- | --- |
| App header | logo/mark, search, account; sticky after scroll | default, scrolled, menu-open |
| Search | 44–48 px; natural placeholder; Enter submits | empty, typing, suggestion, loading, no-result |
| Category chip | 36–40 px; controlled radius | default, selected, focus, disabled |
| Product card | 4:3 image, 2-line name, price, location, rating | default, hover, saved, unavailable, skeleton |
| Market row | left image; condition, price, location, time, rating | available, sold, pending, removed |
| Trust block | seller, badge, location, rating, last active | verified, unverified, suspended |
| Primary button | primary-700; 48 px; radius 8 px | default, hover, pressed, focus, loading, disabled |
| Report action | danger outline; secondary to contact CTA | default, confirm, submitting, success |
| Form field | persistent label; helper/error below | default, focus, filled, error, disabled |
| Toast/banner | short dismissible feedback | success, warning, error, info |

### Product card contract

Information order:

```text
photo
→ product name
→ price
→ location
→ rating/reputation
```

- Verification status appears subtly, not as a giant banner.
- Do not show long descriptions on cards.
- Do not overload cards with multiple CTAs/badges.
- Mobile: 2-column grid, 12 px gap.
- Desktop: max 4 columns inside 1200 px container.

### Navigation

**Mobile:** top bar = mark + title/search + account; bottom nav = Beranda, UMKM, Pasar, Jual, Akun.  
**Desktop:** wordmark + wide search + account + secondary seller CTA; secondary nav = UMKM, Pasar Bawean, Tentang.

---

## State System

| Area | Loading | Empty | Error | Success |
| --- | --- | --- | --- | --- |
| Catalog | card-ratio skeleton | suggest filter changes | retry without losing query | stable product list |
| Detail | image/text skeleton | listing unavailable | contact cannot open | WhatsApp opened / favorite saved |
| Product form | upload progress | new draft | field-level errors | draft/product saved |
| Report | submitting | no reports | draft preserved | report number visible |
| Admin queue | table skeleton | queue complete | measurable retry | status updated |

Every P0 screen must handle relevant loading, empty, error, success, disabled, focus, permission, offline, and long-content states.

---

## Accessibility Contract

- Target: WCAG 2.2 AA.
- Text contrast: normal ≥ 4.5:1; large ≥ 3:1.
- All interactions keyboard-operable.
- Visible focus ring must not be removed.
- Touch target minimum 44×44 px.
- Labels must not rely on placeholder.
- Errors link to fields and are screen-reader friendly.
- Modal/bottom sheet traps focus.
- Escape closes modal/bottom sheet where appropriate.
- Focus returns to trigger after close.
- Respect `prefers-reduced-motion`.
- Animation for feedback only, around 120–200 ms.

---

## Anti-Template / Anti-AI Guardrails

| Avoid | Use instead |
| --- | --- |
| Giant gradient hero, orbs, glassmorphism | Real UMKM/product photography + simple contrast overlay |
| Every section as floating card | Full-width sections; cards only for repeated units |
| Generic slogans | Concrete copy about product, price, location, seller |
| Random icon in every title | Icons for familiar actions/metadata only |
| Radius 20–32 px everywhere | 6–8 px; pills only for chips/status |
| Decorative dashboard charts | Queue, status, SLA, direct actions |
| Generic/foreign dummy data | Realistic Bawean products, locations, conditions, merchants |
| Excessive animations | Motion only for useful interaction feedback |

---

STYLE GUIDE + WIREFRAME

BAWEAN MARKETPLACE

Mobile-first design specification untuk web marketplace siap pakai

Arah desain yang dikunci Modern seperti startup lokal, hijau dominan dan putih, berorientasi pembeli, sederhana, menonjolkan harga, lokasi, serta reputasi. Referensi rasa: efisiensi Tokopedia, tanpa meniru identitas visualnya.

| Atribut | Keputusan |
| --- | --- |
| Versi | 1.0 - Baseline desain |
| Tanggal | 4 September 2026 |
| Produk | Bawean Marketplace |
| Target utama | Semua pengguna; pengalaman pembeli diprioritaskan |
| Basis | PRD v1.0, survei final 51 responden, dan wawancara desain pemilik produk |
| Status | Siap menjadi acuan wireframe, UI design, dan implementasi frontend |

# 1. Design Brief

Tujuan desain adalah membuat Bawean Marketplace terasa seperti produk startup lokal yang benar-benar dapat digunakan, bukan halaman promosi lomba dan bukan template marketplace generik. Pengguna harus cepat memahami dua ruang produk, menemukan barang, menilai kedekatan lokasi dan reputasi penjual, lalu menghubungi penjual dengan percaya diri.

| Dimensi | Keputusan desain | Implikasi UI |
| --- | --- | --- |
| Kesan | Startup lokal modern | Rapi, ringan, transaksional, dan tidak memakai gaya visual instansi. |
| Prioritas | Pembeli lebih dahulu | Beranda, pencarian, katalog, dan detail produk mendapat hirarki tertinggi. |
| Identitas lokal | Datang dari konten | Nama wilayah, foto produk, merchant, dan bahasa; bukan ornamen wisata. |
| Katalog UMKM | Grid produk sederhana | Foto, nama, harga, lokasi, dan rating. Informasi tambahan masuk detail. |
| Pasar Bawean | Forum jual beli yang rapi | Daftar vertikal, waktu posting, kondisi, lokasi, dan reputasi penjual. |
| Dashboard | Panel operasional biasa | Ringkasan status, antrean, dan tindakan; grafik hanya bila berguna. |

## 1.1 Prinsip Pengalaman

- Temukan dulu: pencarian, kategori, harga, dan lokasi lebih menonjol daripada cerita merek.
- Percaya sebelum menghubungi: lokasi dan rating muncul dekat harga serta CTA.
- Dua pasar, satu sistem: UMKM dan Pasar Bawean berbeda secara struktur konten, tetapi memakai navigasi dan trust pattern yang konsisten.
- Sedikit keputusan per layar: satu tindakan utama, teks singkat, dan progressive disclosure untuk detail lanjutan.
- Mobile adalah baseline: desain dimulai pada lebar 360 px dan diperluas, bukan diperkecil dari desktop.
North-star interaction Dalam kurang dari 30 detik, pengguna baru harus dapat memahami platform, menemukan produk yang relevan, melihat lokasi dan reputasi penjual, lalu memilih untuk membuka detail atau menghubungi penjual.

# 2. Identitas dan Suara Merek

## 2.1 Kepribadian

| Kita ingin | Bukan |
| --- | --- |
| Modern dan praktis | Futuristis, glossy, atau pamer teknologi |
| Dekat dengan warga | Terlalu santai atau penuh bahasa gaul |
| Terpercaya | Kaku seperti dokumen pemerintah |
| Lokal lewat isi | Penuh motif, ikon pulau, dan dekorasi wisata |
| Sederhana | Kosong tanpa informasi penting |

## 2.2 Tone of Voice

Bahasa antarmuka menggunakan Bahasa Indonesia yang santai tetapi sopan. Kalimat aktif, ringkas, dan membantu pengguna mengambil keputusan. Hindari jargon startup, slogan panjang, atau kata yang membesar-besarkan dampak.

| Konteks | Gunakan | Hindari |
| --- | --- | --- |
| Search | Cari produk di Bawean | Eksplorasi ekosistem produk lokal |
| CTA | Hubungi penjual | Mulai perjalanan transaksi Anda |
| Kosong | Belum ada produk di kategori ini | Oops! Tidak ada apa-apa di sini |
| Error | Foto gagal diunggah. Coba lagi. | Terjadi kesalahan sistem yang tidak diketahui |

## 2.3 Pesan Utama

Copy beranda yang direkomendasikan H1: Bawean Marketplace. Supporting copy: Temukan produk UMKM dan barang warga Bawean dengan harga, lokasi, dan informasi penjual yang lebih jelas.

- Gunakan 'Katalog UMKM' untuk merchant terverifikasi atau usaha lokal.
- Gunakan 'Pasar Bawean' untuk barang baru/bekas dari akun pribadi.
- Gunakan 'Terverifikasi' hanya setelah keputusan admin; jangan memakai klaim 'aman 100%'.
- Gunakan 'Hubungi via WhatsApp' karena transaksi diselesaikan di luar platform pada v1.
# 3. Sistem Logo

Logo sumber yang diberikan pemilik produk: simbol rusa, pegunungan, laut, sirkulasi, dan keranjang.

Logo menjadi penanda identitas utama, tetapi bentuk dekoratifnya tidak diulang sebagai pola di setiap section agar antarmuka tetap modern.

| Varian | Pemakaian | Aturan |
| --- | --- | --- |
| Stacked lengkap | Cover, halaman Tentang, materi lomba | Gunakan bersama wordmark dan tagline bila ruang cukup. |
| Wordmark tanpa tagline | Header desktop | Tinggi visual sekitar 32 px; jangan mengecilkan tagline sampai tidak terbaca. |
| Symbol mark | Header mobile, favicon, avatar platform | Siapkan aset transparan terpisah sebelum implementasi. |
| Monokrom | Dokumen satu warna / latar terbatas | Gunakan hijau tua atau putih; jangan menghasilkan warna baru otomatis. |

## 3.1 Clear Space dan Ukuran

- Clear space minimum: 25% dari tinggi symbol mark di semua sisi.
- Ukuran minimum: symbol mark 24 px, wordmark 120 px, dan stacked lengkap 180 px.
- Jangan meregangkan, memutar, memberi bayangan, menambah gradient, atau menaruh logo di foto ramai tanpa bidang kontras.
Catatan aset produksi File saat ini berupa JPEG berlatar putih. Sebelum coding final, siapkan PNG transparan dan SVG untuk symbol mark, wordmark tanpa tagline, dan logo lengkap. Header produk sebaiknya tanpa tagline karena platform juga melayani Pasar Bawean.

# 4. Warna

Hijau menjadi warna dominan sesuai pilihan pemilik produk. Teal dan emas dari logo dipertahankan sebagai aksen fungsional agar identitas logo tetap nyambung tanpa membuat UI ramai.

| Token | Nilai | Pemakaian | Swatch |
| --- | --- | --- | --- |
| Primary 800 | #145A3B | Hover/pressed, heading beraksen |  |
| Primary 700 | #176B46 | CTA utama, link aktif, icon utama |  |
| Primary 600 | #1F7A50 | Accent pendukung, status aktif |  |
| Primary 100 | #DDF3E7 | Selected chip, badge lembut |  |
| Primary 50 | #F0F9F4 | Section trust, highlight ringan |  |
| Teal 700 | #0F6B72 | Aksen sekunder dari logo |  |
| Gold 600 | #B7791F | Rating, aksen terbatas |  |
| Ink | #17211D | Teks utama |  |
| Muted | #5F6B66 | Metadata, placeholder |  |
| Border | #D9E2DD | Divider, border input/card |  |
| Surface | #F6F8F7 | Latar section dan panel |  |
| Danger | #B42318 | Error dan tindakan laporan |  |

## 4.1 Aturan Kontras

- Teks putih hanya dipakai di Primary 700/800, Teal 700, dan Danger.
- Primary 600 digunakan sebagai aksen, bukan latar tombol kecil dengan teks putih bila kontras belum diverifikasi.
- Rating memakai Gold 600 bersama angka/label; warna tidak menjadi satu-satunya pembeda.
- Status error, warning, dan sukses selalu memakai ikon atau label teks selain warna.
- Tidak ada gradient pada permukaan utama, hero, tombol, card, atau dashboard.
# 5. Tipografi dan Ikon

Font produk yang direkomendasikan adalah Plus Jakarta Sans karena terasa modern, ramah, dan cocok untuk UI berbahasa Indonesia. Gunakan Inter sebagai fallback utama, lalu system sans-serif. Hindari mencampur lebih dari satu keluarga font.

| Role | Mobile | Desktop | Weight | Pemakaian |
| --- | --- | --- | --- | --- |
| Display/H1 | 28/36 px | 36/44 px | 700 | Judul hero; maksimal 2 baris |
| H1 halaman | 24/32 px | 30/38 px | 700 | Judul halaman |
| H2 section | 20/28 px | 24/32 px | 700 | Judul section |
| H3/card | 17/24 px | 18/26 px | 600 | Judul card/panel |
| Body | 16/24 px | 16/24 px | 400 | Teks utama |
| Body compact | 14/20 px | 14/20 px | 400/500 | Card dan dashboard |
| Metadata | 13/18 px | 13/18 px | 400/600 | Lokasi, rating, waktu |
| Label | 12/16 px | 12/16 px | 600 | Badge dan helper |

## 5.1 Aturan Tipografi

- Letter spacing 0 untuk semua teks; jangan memakai tracking negatif.
- Nama produk maksimal dua baris pada card; harga dan lokasi tidak boleh terpotong.
- Gunakan sentence case, kecuali wordmark dan label status pendek.
- Harga memakai tabular numerals bila tersedia agar daftar lebih mudah dipindai.
- Body minimum 16 px untuk konten panjang; 14 px hanya untuk UI ringkas dengan line-height 20 px.
## 5.2 Ikon

Gunakan Lucide Icons secara konsisten dengan stroke 2 px. Ikon utama: search, map-pin, star, badge-check, message-circle, flag, heart, plus, package, store, user, menu, chevron, dan more-horizontal.

- Ukuran umum 20 px; 16 px untuk metadata; 24 px untuk bottom navigation.
- Tombol ikon saja wajib memiliki tooltip di desktop dan accessible label.
- Jangan membuat ikon dekoratif baru dari bagian logo.
# 6. Layout Mobile-first

Baseline implementasi Semua layar dirancang pertama kali pada viewport 360 x 800 px. Desktop adalah perluasan grid dan kepadatan, bukan pengalaman baru yang berbeda.

| Rentang | Grid | Gutter | Perilaku utama |
| --- | --- | --- | --- |
| 360-639 px | 4 kolom | 16 px | Bottom nav; filter sebagai bottom sheet; produk UMKM 2 kolom; Pasar berupa list. |
| 640-767 px | 6 kolom | 20 px | Card lebih lega; modal tertentu dapat menjadi dialog; bottom nav tetap. |
| 768-1023 px | 8 kolom | 24 px | Top navigation; filter drawer; 3 kolom produk; form dapat 2 kolom. |
| 1024-1279 px | 12 kolom | 24 px | Sidebar filter; 4 kolom produk; dashboard sidebar tetap. |
| >=1280 px | 12 kolom | 24 px | Container maksimum 1200 px; ruang ekstra menjadi margin, bukan card lebih lebar. |

## 6.1 Spacing dan Bentuk

| Token | Nilai | Contoh penggunaan |
| --- | --- | --- |
| space-1 | 4 px | Jarak ikon-label kecil |
| space-2 | 8 px | Elemen dalam card |
| space-3 | 12 px | Gap card grid mobile |
| space-4 | 16 px | Padding layar mobile, field gap |
| space-6 | 24 px | Antar blok dalam section |
| space-8 | 32 px | Antar section mobile |
| space-12 | 48 px | Antar section desktop |
| radius-sm | 6 px | Input, chip, badge |
| radius-md | 8 px | Card, button, modal |

- Tinggi touch target minimum 44 px; CTA utama 48-52 px.
- Card tidak bersarang di dalam card; section penuh tidak dibungkus card dekoratif.
- Gunakan divider dan spacing untuk kelompok konten, bukan shadow berat.
- Shadow hanya untuk dropdown, bottom sheet, sticky CTA, dan dialog; bukan setiap card produk.
# 7. Fotografi dan Konten Produk

Identitas Bawean paling kuat muncul dari foto produk, penjual, kemasan, dan lokasi yang benar. Hero memakai foto nyata UMKM/produk Bawean dengan overlay gelap tipis agar copy terbaca. Hindari ilustrasi abstrak dan foto stok yang tidak dapat dikenali sebagai konteks produk.

| Kebutuhan | Spesifikasi | Catatan |
| --- | --- | --- |
| Hero | 16:9 atau 3:1 desktop; 4:3 mobile crop | Foto produk/aktivitas UMKM; focal point aman saat crop. |
| Card UMKM | 4:3, minimal 800 x 600 px | Latar terang, produk utuh, tidak blur, tanpa teks promosi menutupi produk. |
| Pasar Bawean | 4:3, minimal 800 x 600 px | Foto barang aktual; dorong beberapa sudut untuk barang bekas. |
| Avatar/toko | 1:1, minimal 400 x 400 px | Logo usaha atau wajah representatif dengan izin. |
| Bukti laporan | JPG/PNG/PDF privat | Tidak pernah tampil di halaman publik. |

## 7.1 Quality Gate

- Tidak ada foto gelap, blur, crop ekstrem, atau tidak sesuai produk.
- Sediakan placeholder netral bila foto gagal dimuat; jangan memakai gradient sebagai pengganti foto.
- Optimalkan WebP/AVIF dan sediakan srcset; pertahankan aspect-ratio agar layout tidak bergeser.
- Setiap foto informatif memiliki alt text yang menyebut objek, bukan menyalin nama file.
Foto untuk demo lomba Gunakan produk yang benar-benar ada atau tandai jelas sebagai data demonstrasi. Lebih baik 12 produk lokal dengan foto konsisten daripada puluhan listing generik.

# 8. Sistem Komponen

| Komponen | Spesifikasi inti | State wajib |
| --- | --- | --- |
| App header | Logo/mark, search, akun; sticky setelah scroll | default, scrolled, menu open |
| Search | 44-48 px; placeholder natural; submit via Enter | empty, typing, suggestion, loading, no result |
| Category chip | Tinggi 36-40 px; radius 6/20 sesuai tipe | default, selected, focus, disabled |
| Product card | Foto 4:3; nama 2 baris; harga; lokasi; rating | default, hover, saved, unavailable, skeleton |
| Market row | Foto kiri; kondisi, harga, lokasi, waktu, rating | available, sold, pending, removed |
| Trust block | Seller, badge, lokasi, rating, last active | verified, unverified, suspended |
| Primary button | Hijau 700; tinggi 48 px; radius 8 px | default, hover, pressed, focus, loading, disabled |
| Report action | Outline danger; tidak bersaing dengan CTA beli | default, confirm, submitting, success |
| Form field | Label selalu terlihat; helper/error di bawah | default, focus, filled, error, disabled |
| Toast/banner | Pesan singkat dan dapat ditutup | success, warning, error, info |

## 8.1 Product Card

- Urutan informasi: foto -> nama -> harga -> lokasi -> rating/reputasi.
- Status verifikasi dapat muncul sebagai ikon kecil setelah nama toko, bukan banner besar.
- Jangan tampilkan deskripsi panjang, tombol ganda, atau terlalu banyak badge pada card.
- Pada mobile, grid dua kolom dengan gap 12 px. Pada desktop, maksimal empat kolom dalam container 1200 px.
## 8.2 Navigasi

| Mobile | Desktop |
| --- | --- |
| Top bar: mark, judul/search, akun. Bottom nav: Beranda, UMKM, Pasar, Jual, Akun. | Header: wordmark, search lebar, akun, CTA Mulai jual. Navigasi sekunder: UMKM, Pasar Bawean, Tentang. |

# 9. State, Aksesibilitas, dan Anti-template

## 9.1 State Wajib

| Area | Loading | Kosong | Error | Sukses |
| --- | --- | --- | --- | --- |
| Katalog | Skeleton mengikuti rasio card | Saran ubah filter | Coba lagi tanpa hilangkan query | Produk tampil stabil |
| Detail | Skeleton foto dan teks | Listing tidak tersedia | Kontak gagal dibuka | WA dibuka / favorit tersimpan |
| Form produk | Progress upload | Draft baru | Error per field | Draft/produk tersimpan |
| Laporan | Submitting state | Belum ada laporan | Draft tetap tersimpan | Nomor laporan tampil |
| Admin queue | Table skeleton | Antrean selesai | Retry terukur | Status diperbarui |

## 9.2 Aksesibilitas

- Target WCAG 2.2 AA; contrast teks normal minimal 4.5:1 dan teks besar 3:1.
- Seluruh interaksi dapat digunakan lewat keyboard; focus ring terlihat dan tidak dihapus.
- Touch target minimum 44 x 44 px dengan jarak yang cukup.
- Label form tidak mengandalkan placeholder; error mengarah ke field dan dibacakan screen reader.
- Bottom sheet dan modal mengunci fokus, dapat ditutup dengan Escape, dan mengembalikan fokus ke pemicu.
- Gunakan reduced-motion; animasi hanya untuk feedback 120-200 ms.
## 9.3 Guardrail Agar Tidak Terlihat Buatan AI

| Hindari | Lakukan |
| --- | --- |
| Hero gradient besar, orb, glassmorphism | Foto UMKM/produk nyata dengan overlay sederhana |
| Semua section menjadi card mengambang | Section full-width; card hanya untuk item berulang |
| Slogan generik dan berlebihan | Copy spesifik tentang produk, harga, lokasi, dan penjual |
| Ikon acak di setiap judul | Ikon hanya untuk tindakan dan metadata yang dikenal |
| Radius 20-32 px di semua benda | 6-8 px untuk komponen utama; pill hanya chip/status |
| Dashboard penuh chart dekoratif | Antrean, status, SLA, dan tindakan nyata |
| Data dummy asing/generik | Nama produk, wilayah, kondisi, dan merchant Bawean yang masuk akal |

# 10. Sitemap Desain

Wireframe mencakup jalur utama pembeli, penjual, merchant, dan admin. Route dapat disesuaikan saat implementasi Laravel, tetapi nama halaman dan hirarki navigasi harus konsisten.

| Area | Route referensi | Halaman | Prioritas |
| --- | --- | --- | --- |
| Publik | / | Beranda | P0 |
| Publik | /umkm | Katalog UMKM | P0 |
| Publik | /pasar | Pasar Bawean | P0 |
| Publik | /cari | Hasil pencarian + filter | P0 |
| Publik | /produk/{slug} | Detail produk/barang | P0 |
| Publik | /penjual/{slug} | Profil penjual/merchant | P0 |
| Akun | /masuk dan /daftar | Autentikasi | P0 |
| Pembeli | /favorit | Produk tersimpan | P1 |
| Pembeli | /laporan-saya | Status laporan | P0 |
| Penjual | /seller | Dashboard penjual | P0 |
| Penjual | /seller/produk/tambah | Tambah/edit produk | P0 |
| Penjual | /seller/upgrade-merchant | Pengajuan merchant | P0 |
| Admin | /admin | Dashboard operasional | P0 |
| Admin | /admin/verifikasi | Antrean verifikasi | P0 |
| Admin | /admin/laporan | Antrean laporan | P0 |

Aturan akses Katalog, detail produk, dan profil penjual dapat dibuka tanpa login. Login diperlukan untuk menjual, menyimpan favorit, memberi ulasan, mengajukan merchant, dan membuat laporan.

# 11. Beranda Mobile

Layar pertama menjelaskan Bawean Marketplace melalui foto produk/UMKM, lalu memberi akses cepat ke pencarian dan kategori. Bagian awal produk sudah terlihat agar halaman terasa sebagai marketplace aktif.

Low-fidelity wireframe. Ukuran dan warna di dalam gambar adalah panduan struktur, bukan visual final.

## Keputusan interaksi

- Hero kompak 160-190 px; H1 memakai nama produk, bukan slogan abstrak.
- Search berada tepat setelah hero dan tetap mudah dijangkau setelah scroll.
- Kategori muncul sebelum rekomendasi; produk UMKM memakai grid dua kolom.
- Bottom navigation tersedia pada layar <768 px.
# 12. Beranda Desktop

Desktop mempertahankan urutan mobile: header dan search, hero foto, kategori, lalu produk. Lebar tambahan dipakai untuk grid dan navigasi, bukan untuk menambah dekorasi.

Low-fidelity wireframe. Ukuran dan warna di dalam gambar adalah panduan struktur, bukan visual final.

## Keputusan interaksi

- Container maksimum 1200 px dan tetap memiliki ruang tepi yang nyaman.
- Search menjadi kontrol dominan di header; CTA penjual tetap sekunder.
- Hero menggunakan foto nyata sebagai background dengan overlay kontras.
- Produk maksimal empat kolom agar informasi harga dan lokasi tetap terbaca.
# 13. Katalog dan Filter

Katalog membantu pembeli menyaring kategori, lokasi, harga, dan rating tanpa memenuhi layar ponsel. Filter kompleks masuk bottom sheet.

Low-fidelity wireframe. Ukuran dan warna di dalam gambar adalah panduan struktur, bukan visual final.

## Keputusan interaksi

- Query dan filter dipertahankan saat pengguna membuka detail lalu kembali.
- Chip hanya menampilkan filter yang sering dipakai; opsi lengkap ada di bottom sheet.
- Jumlah hasil diperbarui di CTA bottom sheet sebelum diterapkan.
- State tanpa hasil menawarkan reset filter atau perluasan lokasi.
# 14. Detail Produk

Detail UMKM dan barang Pasar Bawean memakai kerangka yang konsisten, tetapi barang pribadi menonjolkan kondisi, waktu pembaruan, dan opsi transaksi lokal.

Low-fidelity wireframe. Ukuran dan warna di dalam gambar adalah panduan struktur, bukan visual final.

## Keputusan interaksi

- Lokasi dan reputasi ditempatkan sebelum blok penjual dan CTA.
- CTA WhatsApp sticky di mobile, tetapi tidak menutup konten atau bottom navigation.
- Tombol Laporkan memakai gaya outline danger dan memerlukan konfirmasi.
- Barang bekas wajib menampilkan kondisi serta foto aktual yang cukup.
# 15. Pasar Bawean dan Profil Penjual

Pasar Bawean dirancang sebagai forum jual beli lokal yang rapi: daftar vertikal, informasi waktu dan lokasi, serta reputasi penjual. Profil menjadi pusat bukti kepercayaan.

Low-fidelity wireframe. Ukuran dan warna di dalam gambar adalah panduan struktur, bukan visual final.

## Keputusan interaksi

- List row lebih cocok daripada grid untuk membandingkan kondisi, lokasi, dan waktu posting.
- Label UMKM/akun pribadi dan status verifikasi selalu jelas.
- Profil menampilkan lokasi, rating, aktivitas terakhir, dan produk aktif.
- Jangan menampilkan data pribadi sensitif seperti nomor telepon secara langsung.
# 16. Pelaporan

Pelaporan dibuat singkat agar pengguna berani melapor, tetapi tetap terstruktur untuk membantu moderasi. Bukti disimpan privat dan status dapat dilacak.

Low-fidelity wireframe. Ukuran dan warna di dalam gambar adalah panduan struktur, bukan visual final.

## Keputusan interaksi

- Alasan memakai pilihan terstruktur; detail naratif tetap tersedia.
- Laporan tidak dapat dikirim tanpa alasan dan persetujuan bahwa data benar.
- Setelah berhasil, tampilkan nomor laporan dan estimasi penanganan.
- Identitas pelapor tidak tampil kepada penjual yang dilaporkan.
# 17. Dashboard dan Tambah Produk

Dashboard penjual berfungsi sebagai daftar kerja. Angka hanya mendukung keputusan, sedangkan tindakan utama adalah menambah, memperbaiki, memperbarui stok, atau menutup listing.

Low-fidelity wireframe. Ukuran dan warna di dalam gambar adalah panduan struktur, bukan visual final.

## Keputusan interaksi

- Tidak ada grafik pada rilis awal kecuali metrik benar-benar dapat ditindaklanjuti.
- Form buat/edit produk memakai satu halaman yang mobile-first.
- Draft disimpan melalui tindakan eksplisit **Simpan Draft**; error upload tidak menghapus field lain.
- Ruang penjualan UMKM/Pasar dipilih sebelum kategori agar aturan listing tepat.
# 18. Upgrade Merchant

Penjual pribadi dapat mengajukan status merchant dengan manfaat, persyaratan, dan progres yang jelas. Alur tidak menjanjikan persetujuan otomatis.

Low-fidelity wireframe. Ukuran dan warna di dalam gambar adalah panduan struktur, bukan visual final.

## Keputusan interaksi

- Persyaratan final mengikuti keputusan operator pada PRD; wireframe menampung dokumen usaha secara generik.
- Status pending, needs revision, approved, dan rejected memiliki penjelasan tindakan berikutnya.
- Catatan admin ditulis dengan bahasa yang bisa ditindaklanjuti.
- Badge merchant baru tampil setelah approval.
# 19. Dashboard Admin

Panel admin desktop berorientasi pada antrean dan SLA. Setiap angka ringkasan dapat dibuka menjadi daftar terfilter, sehingga dashboard bukan pajangan statistik.

Low-fidelity wireframe. Ukuran dan warna di dalam gambar adalah panduan struktur, bukan visual final.

## Keputusan interaksi

- Urutkan antrean berdasarkan risiko dan kedekatan SLA.
- Keputusan approve/reject meminta alasan dan dicatat di audit log.
- Informasi sensitif hanya tersedia pada role yang berwenang.
- Tabel tetap scannable pada 1024 px; di tablet dapat berubah menjadi list operasional.
# 20. Handoff ke UI dan Development

## 20.1 Urutan Eksekusi

| Tahap | Output | Gate selesai |
| --- | --- | --- |
| 1. Asset brand | SVG/PNG transparan: mark, wordmark, logo lengkap | Tajam pada 24 px sampai 240 px |
| 2. UI kit | Token, button, input, chip, card, badge, nav, modal | Semua state dan accessibility tercakup |
| 3. High-fidelity mobile | 360 px untuk seluruh P0 | Review alur pembeli, penjual, admin |
| 4. Responsive | 768, 1024, 1280 px | Tidak ada overlap, clipping, atau perubahan hirarki |
| 5. Prototype | Alur klik tugas utama | Bisa diuji tanpa penjelasan designer |
| 6. Frontend | Blade/Tailwind/Alpine sesuai PRD | Komponen memakai token, bukan style ad hoc |

## 20.2 Definition of Done Desain

- Semua halaman P0 memiliki mobile, tablet, dan desktop behavior yang terdokumentasi.
- Setiap komponen memiliki default, hover, focus, active, loading, disabled, error, empty, dan success yang relevan.
- Harga, lokasi, dan rating terlihat pada card serta detail tanpa interaksi tambahan.
- Katalog UMKM dan Pasar Bawean dapat dibedakan dalam kurang dari lima detik.
- Tidak ada gradient, decorative orb, glassmorphism, nested card, atau copy generik.
- UI lulus pemeriksaan WCAG 2.2 AA, keyboard, screen reader dasar, dan touch target.
- Foto produk memiliki sumber/izin, alt text, rasio stabil, dan fallback.
- Wireframe dan high-fidelity screen memetakan route serta requirement PRD.
## 20.3 Keputusan yang Masih Dibutuhkan

| ID | Keputusan | Dampak desain |
| --- | --- | --- |
| D-01 | Aset logo produksi transparan | Header, favicon, loading, dan materi publik |
| D-02 | Foto hero dan produk awal | Kualitas beranda dan demo |
| D-03 | Dokumen minimum merchant | RESOLVED: minimal satu bukti usaha; NIB/KTP tidak wajib |
| D-04 | Daftar barang dilarang/terbatas | Form listing, warning, dan moderasi |
| D-05 | Metode verifikasi nomor | Onboarding dan recovery akun |
| D-06 | Nama operator resmi | Footer, kebijakan, dan kontak dukungan |

Baseline disetujui secara implisit Selama keputusan terbuka belum final, implementasi boleh memakai placeholder yang jelas dan struktur fleksibel. Jangan mengunci copy hukum atau klaim keamanan tanpa persetujuan pemilik produk/operator. Minimum bukti merchant mengikuti DEC-026.

## 20.4 Checklist Review Visual

| Pemeriksaan | Lulus bila |
| --- | --- |
| Terasa startup | Produk, search, dan alur transaksi lebih dominan daripada elemen lomba/pemerintah. |
| Tidak generik | Konten, lokasi, foto, kondisi, dan copy nyata terasa spesifik Bawean. |
| Sederhana | Satu CTA utama per konteks; metadata penting tetap terbaca. |
| Mobile-first | Layar 360 px lengkap tanpa horizontal scroll atau kontrol terlalu kecil. |
| Trustworthy | Lokasi, rating, status verifikasi, kondisi, dan pelaporan muncul pada titik keputusan. |
| Konsisten | Warna, typography, radius, spacing, icon, dan state berasal dari token yang sama. |

---

## Frontend Implementation Map

Bagian ini memetakan design baseline ke struktur implementasi frontend tanpa menambah requirement produk baru.

```text
resources/
├── css/
│   └── app.css
├── views/
│   ├── components/
│   │   ├── app-header.blade.php
│   │   ├── search.blade.php
│   │   ├── category-chip.blade.php
│   │   ├── product-card.blade.php
│   │   ├── market-row.blade.php
│   │   ├── trust-block.blade.php
│   │   ├── button.blade.php
│   │   ├── form-field.blade.php
│   │   ├── modal.blade.php
│   │   ├── bottom-sheet.blade.php
│   │   └── toast.blade.php
│   ├── public/
│   ├── seller/
│   └── admin/
└── js/
    └── app.js
```

### Tailwind token mapping

Saat Tailwind dikonfigurasi, gunakan token di atas sebagai semantic project tokens. Jangan membuat arbitrary color/radius/spacing tanpa kebutuhan yang terdokumentasi.

Contoh naming yang diharapkan:

```text
brand-primary-800
brand-primary-700
brand-primary-600
brand-primary-100
brand-primary-50
brand-teal-700
brand-gold-600
ui-ink
ui-muted
ui-border
ui-surface
ui-danger
```

### Blade component policy

- Shared components must consume design tokens.
- Avoid page-local duplicated button/input/card styling.
- Component variants must map to documented states.
- Alpine.js is used only where interaction requires local state.
- Do not convert the frontend into a SPA without an approved architecture decision.

---

## Screen Behavior Contract

### Home mobile

- Compact hero 160–190 px.
- H1 uses product name, not abstract slogan.
- Search directly after hero.
- Categories before recommendations.
- UMKM grid: 2 columns.
- Bottom navigation below 768 px.

### Home desktop

- Preserve mobile information order.
- Max container 1200 px.
- Search dominates header.
- Seller CTA remains secondary.
- Real photo hero with simple overlay.
- Product grid max 4 columns.

### Catalog and filters

- Preserve query/filter when navigating detail → back.
- Show only common filter chips inline.
- Complex filters in bottom sheet on mobile.
- Bottom-sheet CTA shows updated result count before apply.
- No-result state offers reset or wider location.

### Product detail

- UMKM and Pasar share a consistent structure.
- Pasar emphasizes condition, update time, local transaction options.
- Location and reputation appear before seller/contact decision.
- WhatsApp CTA sticky on mobile without covering content/bottom nav.
- Report is outline-danger and requires confirmation.
- Used items require clear condition + sufficient real photos.

### Pasar Bawean and seller profile

- Pasar uses vertical list rows, not product grid.
- Merchant/personal account and verification state are clear.
- Profile shows location, rating, last activity, active listings.
- Do not reveal sensitive phone/private data directly.

### Reporting

- Structured reason selection + narrative detail.
- Cannot submit without reason and truth/accuracy consent.
- Success shows report number and handling estimate.
- Reporter identity is not exposed to reported seller.

### Seller dashboard and listing form

- Dashboard is a work queue, not a chart showcase.
- Product create/edit uses a single-page, mobile-first form.
- Draft is saved through the explicit **Simpan Draft** action.
- Upload error does not clear other fields.
- Select UMKM/Pasar space before category.

### Merchant upgrade

- Do not imply auto-approval.
- Pending / needs-revision / approved / rejected states explain next action.
- Admin notes must be actionable.
- Merchant badge only after approval.

### Admin dashboard

- Queue and SLA first.
- Summary numbers link to filtered operational lists.
- Sort queues by risk and SLA proximity.
- Approve/reject requires reason and audit trail.
- Sensitive data only for authorized roles.
- Tables remain scannable at 1024 px; tablet may switch to operational list.

---

## Design Release Gate

Design/frontend is not complete until:

- all P0 screens document mobile/tablet/desktop behavior;
- every component has all relevant states;
- price, location, and rating are visible without extra interaction;
- UMKM and Pasar are distinguishable within 5 seconds;
- no gradient, decorative orb, glassmorphism, nested card, or generic copy remains;
- WCAG 2.2 AA checks pass;
- keyboard and basic screen-reader checks pass;
- touch targets are valid;
- product photos have permission/source, alt text, stable ratio, fallback;
- wireframes/high-fidelity screens map to routes and PRD requirements;
- 360 px screens have no horizontal overflow;
- shared components use tokens rather than ad-hoc values.

---

## Open Design Decisions

| ID | Decision | Impact |
| --- | --- | --- |
| D-01 | Production transparent logo assets | Header, favicon, loading, public material |
| D-02 | Initial hero/product photography | Home quality and competition demo |
| D-03 | Minimum merchant documents | RESOLVED: at least one business evidence; NIB/KTP not required |
| D-04 | Prohibited/restricted goods list | Listing form, warnings, moderation |
| D-05 | Phone verification method | Onboarding and account recovery |
| D-06 | Official operator name | Footer, policy, support contact |

Until these are finalized, use clearly labeled placeholders and flexible structures. Do not lock legal copy, merchant-document requirements, or security claims without Product Owner/operator approval.
