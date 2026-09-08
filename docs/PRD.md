# Bawean Marketplace — Product Requirements Document

**Version:** 1.0  
**Source baseline:** `PRD_BAWEAN_MARKETPLACE_V1.0(1).docx`  
**Source date:** 4 September 2026  
**Repository status:** Developer-friendly Markdown baseline

> **Conversion policy:** Dokumen ini mempertahankan isi, requirement ID, prioritas, aturan bisnis, acceptance criteria, metrik, dan framing dari PRD v1.0. Perbedaan yang muncul pada dokumen spesialis yang dibuat sesudah PRD tidak direkonsiliasi diam-diam di file ini. Gunakan `AGENTS.md` dan `docs/DECISION_LOG.md` untuk menentukan override/clarification yang sah.

---

PRODUCT REQUIREMENTS DOCUMENT

BAWEAN

MARKETPLACE

Platform pasar digital lokal untuk UMKM dan warga Pulau Bawean

Produk yang akan dibangun Web marketplace siap pakai dengan katalog publik, pencarian lokal, akun pembeli dan penjual, dashboard merchant, kontak WhatsApp, verifikasi, reputasi, pelaporan, serta dashboard admin.

| Dokumen | Nilai |
| --- | --- |
| Versi | 1.0 - Baseline untuk implementasi |
| Tanggal | 4 September 2026 |
| Status | Siap menjadi acuan desain dan pengembangan |
| Pemilik produk | Tim Bawean Marketplace |
| Target pengguna | Pembeli, penjual pribadi, UMKM/merchant, dan admin |
| Dasar kebutuhan | Survei final 51 responden: 15 penjual/UMKM dan 36 calon pembeli |

Dokumen ini memisahkan kebutuhan wajib, kebutuhan lanjutan, dan asumsi. Perubahan scope setelah baseline harus dicatat pada decision log.

# Peta Dokumen

Urutan ini dirancang agar product owner, designer, developer, QA, dan operator membaca bagian yang paling relevan bagi pekerjaannya.

| Bagian | Topik | Tujuan |
| --- | --- | --- |
| 01 | Ringkasan Eksekutif | Masalah, solusi, keputusan inti, dan definisi MVP. |
| 02 | Konteks dan Validasi | Temuan survei dan hubungan langsung ke kebutuhan produk. |
| 03 | Visi, Sasaran, dan Metrik | Tujuan bisnis, hasil pengguna, KPI, serta non-goals. |
| 04 | Pengguna dan Peran | Persona, jobs-to-be-done, hak akses, dan kebutuhan utama. |
| 05 | Scope Rilis | Fitur wajib, fitur berikutnya, dan batas produk. |
| 06 | Arsitektur Informasi | Sitemap, inventaris halaman, dan navigasi. |
| 07 | Alur Pengguna | Alur pembeli, penjual, merchant, laporan, dan admin. |
| 08 | Kebutuhan Fungsional | Requirement bernomor dan acceptance criteria. |
| 09 | Aturan Bisnis | Status, verifikasi, listing, reputasi, dan moderasi. |
| 10 | Data dan Privasi | Entitas, relasi, penyimpanan, dan retensi. |
| 11 | Spesifikasi UX/UI | Design system, halaman, state, dan anti-AI guardrails. |
| 12 | Spesifikasi Teknis | Arsitektur aplikasi, keamanan, performa, dan deployment. |
| 13 | Analitik dan Eksperimen | Event tracking, dashboard KPI, dan hipotesis. |
| 14 | QA dan Acceptance | Skenario uji kritis serta release gate. |
| 15 | Peluncuran dan Operasi | Seed data, SOP, dukungan, dan rollout. |
| 16 | Roadmap, Risiko, dan DoD | Tahapan, mitigasi, keputusan terbuka, dan selesai. |

Keputusan baseline Survei 51 responden diperlakukan sebagai dasar kebutuhan final untuk rilis awal. PRD ini tidak mensyaratkan penambahan responden sebelum pengembangan dimulai.

# 1. Ringkasan Eksekutif

Bawean Marketplace adalah web marketplace lokal yang menyatukan etalase UMKM dan Pasar Bawean untuk jual beli barang warga. Produk ini menyelesaikan tiga masalah utama: informasi produk lokal tersebar, kepercayaan transaksi belum terstruktur, dan penjual lokal belum memiliki jalur pertumbuhan digital yang sederhana.

Product promise Warga dapat menemukan produk Bawean yang relevan, menilai kredibilitas penjual, dan memulai transaksi melalui kanal yang sudah mereka gunakan, yaitu WhatsApp, dalam waktu kurang dari tiga menit.

## 1.1 Keputusan Produk Utama

| Area | Keputusan |
| --- | --- |
| Model | Marketplace discovery dan trust layer; transaksi awal diselesaikan pembeli dan penjual melalui WhatsApp, COD, pengambilan, atau transfer yang disepakati. |
| Ruang pasar | Dua ruang yang jelas: Katalog UMKM untuk merchant dan Pasar Bawean untuk penjual pribadi/barang baru atau bekas. |
| Kepercayaan | Verifikasi, lokasi, kondisi barang, reputasi, pelaporan, dan moderasi adalah fitur inti, bukan pelengkap. |
| Akses | Katalog dapat dilihat tanpa login. Login diperlukan untuk menjual, menyimpan favorit, mengulas, mengajukan verifikasi, dan membuat laporan. |
| Teknologi | Monolit Laravel dengan MySQL/MariaDB, Blade, Tailwind CSS, dan interaksi ringan Alpine.js. PWA responsif menjadi target rilis. |
| Batas rilis | Tidak ada dompet, escrow, payment gateway, kurir otomatis, atau chat internal pada rilis pertama. |

## 1.2 Definisi MVP Siap Pakai

MVP pada dokumen ini bukan mockup. MVP harus menyimpan data secara persisten, memiliki autentikasi dan role, memungkinkan penjual mengelola listing, menyediakan katalog publik, dan memberi admin alat operasional untuk verifikasi serta moderasi.

- Pembeli dapat mencari, memfilter, membuka detail, menyimpan produk, menghubungi penjual via WhatsApp, dan melaporkan konten.
- Penjual pribadi dapat membuat profil dan listing Pasar Bawean, mengelola stok/status, serta mengajukan upgrade merchant.
- Merchant dapat mengelola profil usaha, katalog UMKM, metode pemenuhan, dan reputasi.
- Admin dapat memoderasi produk, memproses verifikasi, menangani laporan, mengelola kategori, dan melihat ringkasan aktivitas.
- Sistem memiliki logging, validasi input, keamanan dasar, backup, performa mobile, dan state kosong/loading/error yang layak produksi.
## 1.3 Pembeda Utama

| Dibanding | Bawean Marketplace unggul pada |
| --- | --- |
| WhatsApp/Facebook/TikTok | Katalog dapat dicari; harga, stok, kondisi, lokasi, profil penjual, dan status verifikasi tersedia dalam format konsisten. |
| Marketplace nasional | Konteks Pulau Bawean, filter wilayah/desa, COD/pengambilan lokal, merchant lokal, serta moderasi yang dekat dengan komunitas. |
| Direktori UMKM | Penjual dapat mengelola listing sendiri, pembeli dapat berinteraksi, dan ada Pasar Bawean C2C dengan lapisan kepercayaan. |

# 2. Konteks dan Validasi Kebutuhan

Data berikut menjadi baseline prioritas produk. Angka dibulatkan satu desimal dan berasal dari survei internal final Bawean Marketplace.

## 2.1 Ringkasan Data

| Kelompok | Jumlah | Temuan kunci | Implikasi produk |
| --- | --- | --- | --- |
| Penjual/UMKM | 15 | 86,7% menilai platform bermanfaat; 86,7% bersedia mendaftar jika gratis/mudah/pasti; 100% menilai verifikasi minimal cukup penting. | Onboarding gratis dan sederhana; verifikasi menjadi fondasi trust. |
| Calon pembeli | 36 | 61,1% berminat menggunakan; 47,2% sulit menemukan produk; 94,4% menilai fitur laporan penting. | Pencarian dan pelaporan masuk prioritas tertinggi. |
| Total | 51 | Validasi kebutuhan mencakup sisi penawaran dan permintaan. | Scope tidak hanya fokus pada tampilan katalog, tetapi juga operasi penjual dan moderasi. |

## 2.2 Bukti Masalah dan Traceability

| ID | Bukti kebutuhan | Angka | Requirement terkait |
| --- | --- | --- | --- |
| EV-01 | Pembeli sulit menemukan produk yang dicari | 47,2% | DISC-01 s.d. DISC-07 |
| EV-02 | Pembeli sulit menemukan produk dari wilayah tertentu | 33,3% | DISC-04, PROD-03 |
| EV-03 | Kualitas produk tidak diketahui | 30,6% | PROD-02, TRUST-01 s.d. TRUST-05 |
| EV-04 | Harga dan posting lama sulit ditemukan | 27,8% masing-masing | DISC-02, PROD-01, SELL-07 |
| EV-05 | Lokasi, stok, dan kredibilitas tidak diketahui | 25,0% masing-masing | PROD-03, PROD-04, TRUST-01 |
| EV-06 | Informasi terpenting: harga, foto, deskripsi, reputasi | 75,0%; 63,9%; 61,1%; 61,1% | PROD-01 s.d. PROD-05 |
| EV-07 | Lokasi penjual minimal cukup penting | 97,2% | DISC-04, PROD-03 |
| EV-08 | Pelaporan listing/penjual mencurigakan penting | 94,4% memberi nilai 4-5 | REPORT-01 s.d. REPORT-08 |
| EV-09 | Penjual memakai dan memilih WhatsApp | 73,3% promosi; 66,7% komunikasi | CONTACT-01 s.d. CONTACT-04 |
| EV-10 | Penjual tertarik naik menjadi merchant | 73,3% | VERIFY-01 s.d. VERIFY-07 |
| EV-11 | Minat barang bekas | 47,2% tertarik; 41,7% mungkin | MARKET-01 s.d. MARKET-05 |

## 2.3 Problem Statement

Produk lokal Bawean saat ini banyak dipasarkan melalui kanal sosial dan percakapan. Kanal tersebut efektif untuk relasi, tetapi kurang efektif sebagai katalog bersama: informasi cepat tenggelam, sulit dibandingkan, dan tidak memiliki struktur kepercayaan yang konsisten. Marketplace nasional memiliki mekanisme transaksi yang lengkap, tetapi tidak dibangun untuk pencarian hiper-lokal, pengambilan/COD antardesa, atau pertumbuhan penjual lokal Bawean.

Opportunity statement Bangun infrastruktur pasar digital lokal yang mempertahankan kebiasaan WhatsApp, lalu menambahkan pencarian, struktur informasi, verifikasi, reputasi, dan moderasi di atasnya.

# 3. Visi, Sasaran, dan Metrik

## 3.1 Visi Produk

Menjadi pintu utama untuk menemukan dan mempercayai produk, jasa, UMKM, dan penjual warga Bawean, sekaligus membangun jalur digital yang realistis dari penjual pribadi menuju merchant lokal.

## 3.2 Prinsip Produk

| Prinsip | Konsekuensi desain dan produk |
| --- | --- |
| Local-first | Wilayah, desa, COD/pengambilan, produk khas, dan profil usaha lokal selalu terlihat, bukan sekadar metadata tersembunyi. |
| Trust before scale | Kualitas listing, verifikasi, laporan, dan moderasi didahulukan sebelum mengejar jumlah pengguna. |
| WhatsApp-compatible | Platform memperbaiki discovery tanpa memaksa warga meninggalkan kanal komunikasi yang sudah familiar. |
| Mobile and low-friction | Alur penting harus nyaman pada layar kecil, hemat data, dan dapat selesai dengan sedikit langkah. |
| Two markets, one identity | Katalog UMKM dan Pasar Bawean jelas berbeda, tetapi memakai akun, reputasi, pencarian, dan sistem laporan yang konsisten. |
| Human-operated | Keputusan sensitif seperti verifikasi dan laporan memiliki jejak audit dan dapat ditinjau manusia. |

## 3.3 Sasaran Rilis Awal

- Mengurangi waktu menemukan produk lokal yang relevan hingga pengguna dapat membuka detail produk dalam maksimal tiga menit.
- Membuat penjual dapat menerbitkan listing lengkap pertama dalam maksimal sepuluh menit setelah akun siap.
- Membuat status penjual, lokasi, kondisi barang, stok, dan metode pemenuhan terlihat sebelum pembeli menghubungi penjual.
- Menyediakan jalur laporan yang dapat ditindaklanjuti admin dengan status dan bukti yang terdokumentasi.
- Mengubah minat upgrade merchant menjadi alur pengajuan dan persetujuan yang terukur.
## 3.4 North Star dan KPI

| Metrik | Definisi | Target pilot 90 hari | Sumber |
| --- | --- | --- | --- |
| Qualified Contact Rate | Persentase sesi detail produk yang berujung klik WhatsApp setelah pengguna melihat informasi inti. | >= 12% | contact_seller_clicked / product_detail_viewed |
| Search Success Rate | Pencarian yang menghasilkan pembukaan detail produk tanpa pencarian ulang berulang. | >= 65% | search_performed dan detail view |
| Listing Completion | Listing baru yang memenuhi seluruh field wajib dan berhasil dipublikasikan. | >= 80% | listing_started ke listing_published |
| Merchant Activation | Merchant terverifikasi yang memiliki minimal 3 listing aktif. | >= 60% | verification_approved dan active listings |
| Report Resolution SLA | Laporan prioritas normal diputuskan dalam dua hari kerja. | >= 90% | report timestamps |
| Repeat Visitor 30D | Pengguna yang kembali dalam 30 hari setelah sesi pertama. | >= 25% | anonymous/user analytics |

Catatan target: angka pilot adalah sasaran operasional awal, bukan hasil yang telah tercapai. Target ditinjau ulang setelah 30 hari data nyata.

## 3.5 Non-Goals Rilis Awal

- Memproses uang pengguna, menahan dana, atau bertindak sebagai rekening bersama.
- Menjamin keberhasilan, kualitas, atau keamanan setiap transaksi di luar platform.
- Menggantikan marketplace nasional untuk pengiriman antarpulau berskala besar.
- Membangun chat real-time, sistem lelang, iklan berbayar, atau algoritma rekomendasi kompleks.
- Menyediakan aplikasi native Android/iOS terpisah pada rilis pertama.
# 4. Pengguna, Jobs-to-be-Done, dan Peran

## 4.1 Persona Utama

| Persona | Konteks | Tujuan | Hambatan | Kebutuhan utama |
| --- | --- | --- | --- | --- |
| Pembeli lokal | Warga Sangkapura/Tambak, dominan memakai ponsel dan WhatsApp. | Menemukan barang/jasa dekat dengan cepat. | Posting tenggelam; harga, stok, lokasi, dan kredibilitas tidak jelas. | Search, filter wilayah, detail lengkap, trust signal, WhatsApp. |
| Pembeli diaspora | Orang Bawean di luar pulau yang mencari produk/oleh-oleh lokal. | Menemukan merchant dan memahami opsi pengiriman. | Informasi merchant dan pengiriman tersebar. | Katalog merchant, profil usaha, opsi kirim, kontak. |
| Penjual pribadi | Warga yang menjual barang baru/bekas secara insidental. | Menerbitkan barang dan mendapat calon pembeli. | Tidak punya etalase; risiko penipuan dan spam. | Listing sederhana, kondisi, lokasi, status terjual, laporan. |
| UMKM/merchant | Usaha lokal dengan katalog dan stok yang berubah. | Membangun kepercayaan dan mendapat permintaan. | Promosi terbatas; pengelolaan katalog memakan waktu. | Profil usaha, verifikasi, katalog, stok, statistik dasar. |
| Admin/operator | Tim pengelola platform dan moderator lokal. | Menjaga kualitas, keamanan, dan kecepatan layanan. | Bukti tidak lengkap; antrean verifikasi/laporan. | Queue, filter, audit log, template keputusan, dashboard. |

## 4.2 Jobs-to-be-Done

| ID | Saat... | Saya ingin... | Agar... |
| --- | --- | --- | --- |
| JTBD-01 | Saya membutuhkan produk tertentu di Bawean | mencari dan menyaring berdasarkan nama, kategori, harga, kondisi, dan wilayah | saya tidak perlu bertanya di banyak grup. |
| JTBD-02 | Saya tertarik pada sebuah listing | melihat harga, foto, kondisi, lokasi, stok, pemenuhan, dan reputasi | saya bisa memutuskan apakah layak menghubungi penjual. |
| JTBD-03 | Saya siap bertanya atau membeli | membuka WhatsApp dengan pesan dan tautan produk otomatis | percakapan dimulai dengan konteks yang jelas. |
| JTBD-04 | Saya ingin menjual barang | membuat listing lengkap dari ponsel | produk saya dapat ditemukan dengan rapi. |
| JTBD-05 | Usaha saya mulai berkembang | mengajukan akun merchant dan verifikasi | saya memperoleh etalase usaha dan kepercayaan lebih. |
| JTBD-06 | Saya melihat listing mencurigakan | mengirim laporan dengan kategori dan bukti | pengelola dapat menindaklanjuti tanpa membuat saya terekspos. |

## 4.3 Role dan Akses

| Kemampuan | Tamu | Pembeli | Penjual pribadi | Merchant | Admin |
| --- | --- | --- | --- | --- | --- |
| Lihat dan cari produk | Ya | Ya | Ya | Ya | Ya |
| Klik WhatsApp | Ya | Ya | Ya | Ya | Ya |
| Favorit dan ulasan | Tidak | Ya | Ya | Ya | Ya |
| Buat listing Pasar | Tidak | Tidak | Ya | Ya | Ya |
| Kelola katalog UMKM | Tidak | Tidak | Tidak | Ya | Ya |
| Ajukan merchant/verifikasi | Tidak | Tidak | Ya | N/A | Ya |
| Kelola pengguna/kategori | Tidak | Tidak | Tidak | Tidak | Ya |
| Putuskan laporan/verifikasi | Tidak | Tidak | Tidak | Tidak | Ya |

# 5. Scope Rilis

## 5.1 Scope Wajib v1.0

| Epic | Termasuk dalam v1.0 | Outcome |
| --- | --- | --- |
| Public discovery | Beranda commerce-first; search; kategori; filter; Katalog UMKM; Pasar Bawean; detail produk; profil penjual. | Produk lokal dapat ditemukan dan dibandingkan. |
| Identity and account | Register/login/logout; pemulihan password; profil; role; persetujuan kebijakan; pengaturan privasi dasar. | Aksi sensitif memiliki identitas dan kontrol akses. |
| Seller workspace | Dashboard; CRUD produk; upload foto; stok/status; metode bayar/pemenuhan; arsip/terjual. | Penjual dapat mengelola etalase secara mandiri. |
| Merchant and verification | Upgrade merchant; pengajuan data usaha; unggah dokumen privat; review admin; badge dan alasan penolakan. | Jalur pertumbuhan dan sinyal kepercayaan nyata. |
| Trust and safety | Ulasan terbatas; laporan produk/penjual/ulasan; bukti; queue moderasi; tindakan dan audit log. | Masalah dapat dilaporkan dan ditangani. |
| Admin operations | Dashboard; pengguna; listing; kategori; verifikasi; laporan; konten statis; setting; audit log. | Platform dapat dioperasikan tanpa edit database manual. |
| Quality foundation | Responsive; PWA; SEO; a11y dasar; analytics; logging; backup; rate limit; image optimization. | Produk stabil untuk pilot dan demo lomba. |

## 5.2 Prioritas MoSCoW

| Prioritas | Isi |
| --- | --- |
| Must | Public catalog, search/filter, detail lengkap, WhatsApp, autentikasi, seller CRUD, role, admin moderation, verifikasi, laporan, lokasi, kondisi, stok, payment/fulfillment info, logging, backup. |
| Should | Favorit, ulasan v1, seller analytics dasar, share card/link, PWA installable, notifikasi email/in-app, bulk status update. |
| Could | Import produk CSV, kupon merchant, featured listing terkurasi, dark mode, Bahasa Bawean microcopy terpilih setelah validasi. |
| Won't in v1 | Payment gateway, escrow, wallet, chat internal, kurir terintegrasi, rekomendasi AI, native app, iklan otomatis. |

## 5.3 Release Gate

- Seluruh skenario prioritas kritis pada Bagian 14 lulus di mobile dan desktop.
- Tidak ada defect keamanan severity kritis/tinggi yang terbuka.
- Admin dapat memproses verifikasi dan laporan tanpa bantuan developer.
- Minimal 20 produk contoh berkualitas dari sedikitnya 5 kategori dan dua wilayah tersedia untuk demo/pilot.
- Backup dan prosedur restore telah diuji setidaknya satu kali.
- Tautan WhatsApp, kebijakan privasi, syarat penggunaan, dan disclaimer transaksi berfungsi dari lingkungan produksi.
# 6. Arsitektur Informasi

## 6.1 Navigasi Utama

| Area | Halaman/route | Akses | Tujuan |
| --- | --- | --- | --- |
| Publik | /, /cari, /umkm, /pasar, /produk/{slug}, /penjual/{slug} | Semua | Discovery dan evaluasi produk. |
| Akun | /masuk, /daftar, /lupa-password, /akun | Tamu/pengguna | Identitas dan pengaturan. |
| Pembeli | /favorit, /ulasan-saya, /laporan-saya | Login | Menyimpan dan mengelola kontribusi. |
| Penjual | /dashboard, /dashboard/produk, /dashboard/produk/tambah | Penjual/merchant | Mengelola listing dan status. |
| Merchant | /dashboard/toko, /dashboard/verifikasi, /dashboard/statistik | Merchant/pengaju | Profil usaha dan pertumbuhan. |
| Admin | /admin, /admin/verifikasi, /admin/laporan, /admin/produk, /admin/pengguna, /admin/kategori, /admin/audit | Admin | Operasi dan trust & safety. |
| Legal/help | /tentang, /cara-kerja, /keamanan, /kebijakan-privasi, /syarat, /bantuan | Semua | Transparansi dan dukungan. |

## 6.2 Struktur Navigasi Responsif

| Viewport | Navigasi | Aturan |
| --- | --- | --- |
| Mobile < 768 px | Top bar: logo, search, akun. Bottom nav: Beranda, UMKM, Pasar, Jual, Akun. | Search selalu mudah dijangkau; CTA Jual hanya untuk pengguna login, tamu diarahkan ke daftar. |
| Tablet 768-1023 px | Top navigation ringkas dan filter drawer. | Grid produk 2-3 kolom sesuai lebar aktual. |
| Desktop >= 1024 px | Header penuh dengan search di tengah dan menu utama; filter sidebar pada listing. | Konten maksimum 1200 px; grid produk 4 kolom; dashboard memakai sidebar. |

## 6.3 Inventaris Halaman Prioritas

| Halaman | Elemen wajib | CTA utama |
| --- | --- | --- |
| Beranda | Search dominan, kategori, produk dekat, UMKM pilihan, Pasar terbaru, trust strip, CTA jual. | Cari produk / Jual barang |
| Hasil pencarian | Query, count, chips filter, sort, card produk, empty state, pagination/load more. | Buka produk |
| Katalog UMKM | Kategori usaha, filter wilayah, merchant verified, koleksi produk. | Lihat produk / toko |
| Pasar Bawean | Kondisi baru/bekas, kategori risiko, lokasi, waktu posting, status tersedia. | Lihat detail |
| Detail produk | Galeri, harga, kondisi, stok, deskripsi, lokasi, fulfillment, seller card, review, report. | Hubungi WhatsApp |
| Profil penjual | Identitas publik, badge, lokasi, usia akun, rating, listing aktif, kebijakan toko. | Lihat produk / Hubungi |
| Dashboard penjual | Ringkasan listing, status, performa, tindakan cepat, notifikasi moderasi. | Tambah produk |
| Admin queue | Filter prioritas/status, bukti, riwayat, keputusan, catatan internal, audit trail. | Setujui / Tolak / Tindak |

# 7. Alur Pengguna Kritis

## 7.1 Pembeli Menemukan dan Menghubungi Penjual

Pembeli membuka beranda atau link produk yang dibagikan.

Pembeli memasukkan kata kunci atau memilih kategori.

Pembeli memfilter wilayah, harga, kondisi, dan status penjual.

Pembeli membuka detail lalu memeriksa harga, foto, deskripsi, stok, lokasi, fulfillment, dan reputasi.

Pembeli menekan Hubungi via WhatsApp.

Sistem mencatat event non-sensitif dan membuka pesan otomatis berisi nama produk, kode listing, serta tautan.

## 7.2 Penjual Membuat Listing

Pengguna daftar/login dan melengkapi nama, nomor WhatsApp, kecamatan, desa, serta persetujuan kebijakan.

Pengguna memilih Jual Barang dan ruang Pasar Bawean.

Pengguna mengunggah foto, mengisi nama, kategori, harga, kondisi, deskripsi, stok/status, lokasi, pembayaran, dan fulfillment.

Sistem menampilkan preview dan pemeriksaan kelengkapan.

Listing berstatus pending jika kategori/akun membutuhkan review; selain itu diterbitkan sesuai rule moderasi.

Penjual dapat mengubah stok, menandai terjual, mengedit, atau mengarsipkan listing.

## 7.3 Upgrade Menjadi Merchant

Penjual memilih Upgrade Merchant dari dashboard.

Penjual mengisi nama usaha, kategori, alamat, deskripsi, jam layanan, area layanan, dan bukti usaha.

Dokumen identitas/bukti disimpan privat dan tidak muncul di profil publik.

Admin memeriksa data, meminta perbaikan, menyetujui, atau menolak dengan alasan.

Saat disetujui, seller profile menjadi merchant terverifikasi, badge sesuai level verifikasi tampil, dan akses katalog UMKM terbuka. Merchant bukan role autentikasi terpisah.

## 7.4 Melaporkan Konten

Pengguna login memilih Laporkan pada produk, penjual, atau ulasan.

Pengguna memilih kategori, menulis penjelasan, dan dapat menambah bukti.

Sistem memberi nomor laporan dan menyembunyikan identitas pelapor dari pihak terlapor.

Admin menilai prioritas, melihat riwayat, lalu mengambil tindakan dengan alasan tercatat.

Pelapor melihat status: diterima, ditinjau, selesai, atau ditolak. Detail internal tidak dibuka.

## 7.5 Admin Memoderasi

Admin membuka antrean berdasarkan prioritas, usia kasus, kategori, atau jumlah laporan terkait.

Admin memeriksa bukti, profil, listing, dan tindakan sebelumnya.

Admin memilih tindakan: tidak ada pelanggaran, minta perbaikan, sembunyikan listing, batasi akun, atau eskalasi.

Sistem mewajibkan alasan, mencatat aktor/waktu/perubahan, dan mengirim notifikasi yang sesuai.

# 8. Kebutuhan Fungsional

P0 = wajib untuk release; P1 = wajib sesudah alur P0 stabil dalam rilis yang sama; P2 = kandidat rilis lanjutan. ID tidak boleh diubah setelah implementasi dimulai.

## 8.1 Autentikasi dan Akun

| ID | P | Requirement | Acceptance criteria ringkas |
| --- | --- | --- | --- |
| AUTH-01 | P0 | Tamu dapat mendaftar dengan nama, nomor WhatsApp/telepon unik, password, kecamatan, desa, dan persetujuan kebijakan. | Validasi field; nomor dinormalisasi; duplikasi ditolak; consent bertimestamp. |
| AUTH-02 | P0 | Pengguna dapat login/logout dan mempertahankan sesi yang aman. | Kredensial salah tidak mengungkap akun; session rotation; logout mengakhiri sesi. |
| AUTH-03 | P0 | Pengguna dapat memulihkan password melalui kanal terverifikasi yang tersedia. | Token sekali pakai, kedaluwarsa, dan rate-limited. |
| AUTH-04 | P0 | Pengguna dapat mengubah profil publik dan nomor kontak dengan re-verification. | Perubahan sensitif meminta password dan mencatat audit. |
| AUTH-05 | P0 | Sistem menerapkan role buyer, personal_seller, merchant, moderator/admin. | Route dan tindakan ditolak server-side jika role tidak sesuai. |
| AUTH-06 | P1 | Pengguna dapat mengunduh ringkasan data dan meminta penghapusan akun. | Permintaan tercatat; data yang wajib disimpan dipseudonimkan sesuai kebijakan. |
| AUTH-07 | P0 | Admin dapat menonaktifkan/mengaktifkan akun dengan alasan. | Akun nonaktif tidak dapat login/berinteraksi; listing disembunyikan sesuai rule. |

## 8.2 Discovery dan Katalog

| ID | P | Requirement | Acceptance criteria ringkas |
| --- | --- | --- | --- |
| DISC-01 | P0 | Search menerima nama produk, kategori, deskripsi ringkas, dan nama penjual. | Hasil relevan; query kosong kembali ke browse; karakter khusus aman. |
| DISC-02 | P0 | Hasil dapat diurutkan terbaru, harga terendah/tertinggi, dan paling relevan. | Pilihan sort bertahan selama sesi/filter. |
| DISC-03 | P0 | Filter kategori dan ruang UMKM/Pasar tersedia. | Jumlah hasil diperbarui; kombinasi filter bekerja. |
| DISC-04 | P0 | Filter kecamatan dan desa tersedia. | Desa bergantung kecamatan; lokasi kosong tidak boleh diterbitkan. |
| DISC-05 | P0 | Filter rentang harga, kondisi baru/bekas, seller verified, COD, pickup, dan pengiriman tersedia. | Nilai invalid ditolak; chip aktif dapat dihapus satu-satu/reset. |
| DISC-06 | P0 | Card produk menampilkan foto, nama, harga, lokasi, kondisi, badge, dan status stok yang relevan. | Tidak ada card tanpa placeholder; teks panjang terpotong konsisten. |
| DISC-07 | P0 | Sistem menyediakan empty, loading, error, dan no-result state yang dapat dipulihkan. | Pengguna mendapat aksi reset/filter ulang, retry, atau kembali. |
| DISC-08 | P1 | Pengguna login dapat menyimpan dan menghapus favorit. | State sinkron lintas perangkat; listing nonaktif tetap berlabel. |
| DISC-09 | P1 | Produk dan toko memiliki URL stabil yang dapat dibagikan. | Share menghasilkan judul/foto/deskripsi sosial yang benar. |

## 8.3 Detail Produk dan Kontak

| ID | P | Requirement | Acceptance criteria ringkas |
| --- | --- | --- | --- |
| PROD-01 | P0 | Detail menampilkan nama, harga, harga satuan bila relevan, foto, deskripsi, kategori, dan tanggal pembaruan. | Field wajib selalu ada; harga diformat rupiah; data tersanitasi. |
| PROD-02 | P0 | Barang menampilkan kondisi dan catatan kondisi; barang bekas wajib memiliki catatan cacat/kelengkapan. | Bekas tidak dapat terbit tanpa catatan kondisi. |
| PROD-03 | P0 | Lokasi menampilkan kecamatan dan desa; alamat rinci bersifat opsional dan dikontrol penjual. | Koordinat/alamat pribadi tidak dibuka tanpa consent. |
| PROD-04 | P0 | Status tersedia, stok sederhana, serta metode COD/pickup/pengiriman terlihat sebelum kontak. | Out of stock/sold menonaktifkan CTA kontak atau memberi peringatan jelas. |
| PROD-05 | P0 | Seller card menampilkan nama, tipe akun, badge, lokasi, usia akun, dan ringkasan reputasi. | Badge hanya berasal dari status server, bukan input penjual. |
| CONTACT-01 | P0 | CTA WhatsApp membuka nomor penjual dengan pesan produk otomatis. | Pesan berisi nama, kode listing, URL; format nomor internasional valid. |
| CONTACT-02 | P0 | Klik WhatsApp dicatat sebagai event tanpa menyimpan isi percakapan. | Tidak ada message content atau contact list yang direkam. |
| CONTACT-03 | P0 | Tautan kontak dilindungi dari scraping dasar dan abuse. | Redirect server-side, rate limit, dan nomor tidak muncul di HTML list. |
| CONTACT-04 | P1 | Pengguna dapat menyalin tautan produk atau memakai share sheet perangkat. | Fallback copy link tersedia bila share API tidak didukung. |

## 8.4 Seller Workspace dan Listing

| ID | P | Requirement | Acceptance criteria ringkas |
| --- | --- | --- | --- |
| SELL-01 | P0 | Pengguna dapat mengaktifkan mode penjual pribadi setelah melengkapi profil wajib. | Role berubah sekali via flow; acceptance kebijakan penjual tercatat. |
| SELL-02 | P0 | Penjual dapat membuat draft listing dari mobile. | Draft disimpan melalui tindakan eksplisit **Simpan Draft**; field wajib diberi label; data tidak hilang saat validasi gagal. |
| SELL-03 | P0 | Listing mendukung 1-6 foto, cover, urutan, crop ringan, dan kompresi. | Tipe file tervalidasi; metadata berbahaya dibuang; cover wajib. |
| SELL-04 | P0 | Penjual mengisi nama, ruang pasar, kategori, harga, kondisi, deskripsi, stok/status, lokasi, fulfillment, dan metode bayar. | Preview cocok dengan detail publik; invalid state tidak dapat publish. |
| SELL-05 | P0 | Penjual dapat edit, duplikasi, arsip, hapus sesuai kebijakan, tandai terjual, dan ubah stok. | Perubahan publik tercatat; delete memakai soft delete. |
| SELL-06 | P0 | Dashboard menampilkan listing berdasarkan status dan tindakan yang dibutuhkan. | Filter draft/pending/active/rejected/sold/archived tersedia. |
| SELL-07 | P0 | Listing memiliki last updated dan dapat kedaluwarsa setelah periode configurable. | Notifikasi sebelum expiry; re-activate meminta konfirmasi data masih benar. |
| SELL-08 | P1 | Penjual melihat view detail, klik WhatsApp, favorit, dan tren sederhana. | Data agregat; tidak menampilkan identitas visitor. |
| SELL-09 | P0 | Penjual menerima alasan bila listing ditolak/disembunyikan dan dapat mengedit ulang. | Alasan publik aman; catatan internal tetap privat. |
| SELL-10 | P1 | Merchant dapat mengelola profil toko, jam layanan, area layanan, dan kebijakan singkat. | Perubahan sensitif pada nama/lokasi dapat memicu review ulang. |

## 8.5 Pasar Bawean dan Merchant

| ID | P | Requirement | Acceptance criteria ringkas |
| --- | --- | --- | --- |
| MARKET-01 | P0 | Listing penjual pribadi ditempatkan di Pasar Bawean dan diberi label baru/bekas. | Tidak muncul sebagai produk UMKM kecuali pemilik menjadi merchant. |
| MARKET-02 | P0 | Kategori berisiko dapat memerlukan field/bukti tambahan atau review sebelum terbit. | Rule configurable per kategori; status pending jelas. |
| MARKET-03 | P0 | Barang elektronik/gadget meminta identitas model, kondisi, kelengkapan, dan foto aktual. | Tidak dapat publish bila field risiko kosong. |
| MARKET-04 | P0 | Kendaraan/aksesori meminta kondisi dan bukti kepemilikan bila diwajibkan admin; bukti selalu privat. | Bukti tidak pernah tampil publik. |
| MARKET-05 | P0 | Halaman keamanan menampilkan panduan pemeriksaan barang dan transaksi. | Link terlihat pada detail barang bekas dan sebelum WhatsApp. |
| VERIFY-01 | P0 | Penjual pribadi dapat mengajukan upgrade merchant. | Satu pengajuan aktif per akun; progres tersimpan. |
| VERIFY-02 | P0 | Form merchant memuat profil usaha, kategori, alamat, area layanan, kontak, dan bukti. | Dokumen privat; tipe/ukuran file tervalidasi. |
| VERIFY-03 | P0 | Admin dapat approve, reject, atau request revision dengan alasan. | Keputusan, aktor, waktu, dan bukti dicatat. |
| VERIFY-04 | P0 | Badge memiliki level dan tooltip makna yang eksplisit. | Tidak memakai kata 'aman dijamin'; badge menunjukkan pemeriksaan yang dilakukan. |
| VERIFY-05 | P0 | Verifikasi dapat kedaluwarsa/dicabut bila data berubah atau ada pelanggaran. | Profil dan listing memperbarui badge segera. |
| VERIFY-06 | P1 | Merchant dapat melihat status dan daftar perbaikan pengajuan. | Setiap item perbaikan dapat ditandai selesai sebelum submit ulang. |

## 8.6 Reputasi, Pelaporan, dan Moderasi

| ID | P | Requirement | Acceptance criteria ringkas |
| --- | --- | --- | --- |
| TRUST-01 | P0 | Profil menampilkan badge, usia akun, jumlah listing aktif, dan rating bila jumlah ulasan memenuhi threshold. | Rating tidak tampil sebagai angka tunggal jika sampel terlalu sedikit. |
| TRUST-02 | P1 | Ulasan hanya dapat dibuat akun yang pernah menekan WhatsApp pada produk, setelah jeda minimum 24 jam. | Satu ulasan per akun per produk; label tidak menyatakan transaksi terverifikasi. |
| TRUST-03 | P1 | Ulasan memuat rating 1-5, teks, waktu, dan balasan penjual satu kali. | Edit memiliki batas waktu; riwayat moderasi tersimpan. |
| TRUST-04 | P1 | Ulasan dapat dilaporkan dan dimoderasi. | Ulasan disembunyikan hanya oleh rule/tindakan admin; keputusan tercatat. |
| TRUST-05 | P0 | Trust label menjelaskan apa yang diverifikasi dan apa yang tidak dijamin. | Tooltip/modal tersedia dari setiap badge. |
| REPORT-01 | P0 | Pengguna login dapat melaporkan produk, penjual, atau ulasan. | Target, kategori, narasi, dan consent terkirim; duplicate warning. |
| REPORT-02 | P0 | Laporan mendukung hingga 3 bukti privat. | File divalidasi, dipindai, dan hanya dapat diakses role berwenang. |
| REPORT-03 | P0 | Pelapor mendapat nomor dan status laporan. | Status dapat dilihat tanpa membuka catatan internal. |
| REPORT-04 | P0 | Identitas pelapor tidak terlihat oleh terlapor. | Response publik tidak memuat nama/nomor pelapor. |
| REPORT-05 | P0 | Sistem menggabungkan sinyal duplicate target dan menghitung prioritas. | Admin melihat jumlah laporan terkait; tidak auto-ban hanya dari jumlah. |
| REPORT-06 | P0 | Admin dapat mengambil tindakan bertingkat dan wajib memberi alasan. | No action, revision, hide, restrict, suspend, escalate tersedia sesuai permission. |
| REPORT-07 | P0 | Setiap tindakan menghasilkan audit log immutable secara aplikasi. | Before/after, actor, target, timestamp, reason tercatat. |
| REPORT-08 | P0 | Pengguna dapat banding satu kali atas tindakan akun/listing tertentu. | Banding masuk queue terpisah dan diputus admin berbeda bila tersedia. |

## 8.7 Admin dan Operasi

| ID | P | Requirement | Acceptance criteria ringkas |
| --- | --- | --- | --- |
| ADMIN-01 | P0 | Dashboard menampilkan antrean verifikasi, laporan terbuka, listing pending, dan health ringkas. | Angka terhubung ke filter queue; timezone konsisten. |
| ADMIN-02 | P0 | Admin dapat mencari/filter pengguna, produk, laporan, dan verifikasi. | Pagination server-side; query besar tidak membekukan UI. |
| ADMIN-03 | P0 | Admin dapat mengelola kategori, subkategori, field wajib, dan rule review. | Perubahan tidak merusak listing lama; ada validasi dependency. |
| ADMIN-04 | P0 | Admin dapat meninjau riwayat target dan tindakan sebelumnya. | Timeline menampilkan sumber perubahan dan tautan objek. |
| ADMIN-05 | P0 | Hak moderator dan super admin dibedakan. | Moderator tidak dapat mengangkat admin atau mengubah setting keamanan. |
| ADMIN-06 | P0 | Admin dapat mengelola halaman bantuan, keamanan, syarat, dan privasi. | Versi kebijakan dan tanggal efektif tersimpan. |
| ADMIN-07 | P0 | Export CSV terbatas tersedia untuk kebutuhan operasional non-sensitif. | Permission, filter, audit, dan masking PII diterapkan. |
| ADMIN-08 | P0 | Sistem memberi notifikasi untuk queue melewati SLA. | Alert in-app/email dapat dikonfigurasi. |

# 9. Aturan Bisnis dan State Model

## 9.1 Status Listing

| Status | Makna | Transisi yang diizinkan |
| --- | --- | --- |
| draft | Belum dikirim/publik. | pending_review atau active bila auto-publish diizinkan. |
| pending_review | Menunggu pemeriksaan otomatis/manual. | active, revision_required, rejected. |
| revision_required | Perlu diperbaiki penjual. | draft lalu pending_review. |
| active | Dapat ditemukan publik. | out_of_stock, sold, hidden, archived, expired. |
| out_of_stock | Tidak tersedia sementara. | active atau archived. |
| sold | Terjual; disimpan sebagai riwayat terbatas. | archived atau active jika stok diperbarui. |
| hidden | Disembunyikan admin/rule. | active, revision_required, rejected. |
| expired | Melewati masa aktif. | pending_review/active setelah konfirmasi. |
| archived | Tidak publik atas pilihan pemilik. | draft atau active sesuai validasi. |
| rejected | Tidak memenuhi kebijakan. | draft hanya bila admin mengizinkan revisi. |

## 9.2 Level Verifikasi

| Label publik | Pemeriksaan minimum | Yang tidak dijamin |
| --- | --- | --- |
| Nomor terverifikasi | Kontrol atas nomor kontak melalui mekanisme verifikasi yang tersedia. | Identitas hukum, kualitas barang, atau keberhasilan transaksi. |
| Identitas ditinjau | Data identitas privat diperiksa admin dan cocok dengan profil dasar. | Semua listing selalu benar atau bebas risiko. |
| Merchant terverifikasi | Identitas, keberadaan usaha, kontak, dan informasi usaha ditinjau. | Platform tidak menjamin kualitas setiap produk/transaksi. |

## 9.3 Aturan Listing

- Harga wajib numerik dan lebih besar dari nol, kecuali kategori jasa yang secara eksplisit mengizinkan 'hubungi untuk harga'. Penggunaan pengecualian harus minimal.
- Foto cover wajib foto aktual untuk barang bekas. Foto stok generik harus diberi label pada kategori yang mengizinkan.
- Lokasi publik minimum adalah kecamatan dan desa; alamat rumah lengkap tidak wajib dipublikasikan.
- Nomor WhatsApp diwarisi dari profil dan tidak ditulis bebas per listing untuk mengurangi penyalahgunaan.
- Produk yang dilarang hukum atau kebijakan platform tidak boleh diterbitkan. Daftar final memerlukan review legal sebelum peluncuran publik.
- Admin dapat membuat kategori membutuhkan review, field tambahan, bukti kepemilikan privat, atau batas listing.
- Batas default yang disarankan: penjual pribadi 10 listing aktif; merchant 100 listing aktif. Nilai harus configurable.
## 9.4 Prioritas Laporan dan SLA

| Prioritas | Contoh | Respons awal | Target keputusan |
| --- | --- | --- | --- |
| Kritis | Ancaman keselamatan, kebocoran data, dugaan barang ilegal berisiko tinggi. | <= 2 jam operasional | <= 8 jam operasional/eskalasi |
| Tinggi | Penipuan berulang, pemalsuan identitas, bukti kuat pelanggaran. | <= 8 jam operasional | <= 1 hari kerja |
| Normal | Deskripsi menyesatkan, kategori salah, spam, ulasan tidak pantas. | <= 1 hari kerja | <= 2 hari kerja |
| Rendah | Duplikat, kualitas foto, koreksi metadata. | <= 2 hari kerja | <= 5 hari kerja |

## 9.5 Aturan Ulasan v1

- Ulasan bukan bukti transaksi karena pembayaran tidak diproses platform. Label harus jujur: 'pengguna pernah membuka kontak produk'.
- Ulasan baru boleh dibuat setelah 24 jam sejak event kontak dan maksimal 30 hari setelahnya.
- Satu akun satu ulasan per produk; pengguna dapat mengedit dalam 7 hari selama belum dimoderasi.
- Rating agregat tampil setelah minimal 3 ulasan agar tidak memberi kesan presisi palsu.
- Penjual dapat memberi satu balasan; balasan tidak boleh memuat data pribadi pelapor/pembeli.
# 10. Data, Model Informasi, dan Privasi

## 10.1 Entitas Inti

| Entitas | Field inti | Catatan |
| --- | --- | --- |
| users | id, name, phone, email?, password_hash, role, district_id, village_id, status, consent_at | Nomor unik; soft delete; PII. |
| seller_profiles | user_id, public_name, bio, public_location, whatsapp_enabled, account_type | Data publik dipisahkan dari identitas privat. |
| merchant_profiles | seller_id, business_name, slug, category, address_private, service_area, hours, verification_status | Profil usaha dan status pengajuan. |
| verification_requests | merchant_id, level, status, submitted_at, reviewed_by, reason | Tidak menyimpan file langsung. |
| verification_documents | request_id, type, storage_key, hash, expiry?, access_log | Private bucket; encrypted; akses terbatas. |
| categories | id, parent_id, name, market_space, required_fields_json, review_rule | Konfigurasi field dan risiko. |
| products | seller_id, category_id, market_space, name, slug, price, condition, description, stock, status, location, fulfillment | Soft delete; timestamps; moderation fields. |
| product_images | product_id, storage_key, position, alt_text, width, height | Varian thumbnail dan detail. |
| favorites | user_id, product_id, created_at | Unique pair. |
| contact_events | user_id?, product_id, seller_id, timestamp, session_hash | Tidak menyimpan isi WhatsApp. |
| reviews | user_id, product_id, seller_id, rating, text, status, contact_event_id | Eligibility dan moderasi. |
| reports | reporter_id, target_type, target_id, category, description, priority, status | Identitas pelapor privat. |
| report_evidence | report_id, storage_key, mime, hash | Private bucket; malware scan. |
| moderation_actions | actor_id, target_type, target_id, action, reason_code, note, before_json, after_json | Audit append-only pada level aplikasi. |
| notifications | user_id, channel, template, payload_minimal, read_at, sent_at | Payload minim data sensitif. |
| analytics_events | event, anonymous_id/user_id?, object_id?, timestamp, metadata_allowlist | Consent dan minimisasi. |
| settings/content_pages | key/slug, value/body, version, effective_at, updated_by | Kebijakan dan konfigurasi admin. |

## 10.2 Relasi Kunci

- Satu user memiliki nol atau satu seller_profile; seller_profile dapat memiliki nol atau satu merchant_profile.
- Satu seller memiliki banyak products; satu product memiliki banyak product_images, favorites, contact_events, reviews, dan reports.
- Reports memakai polymorphic target untuk product, seller, atau review; tindakan moderasi memakai pola target yang sama.
- Verification documents selalu terkait request, bukan profil publik, agar lifecycle dan penghapusan dapat dikontrol.
- District dan village memakai master data terpisah untuk menjaga filter lokasi konsisten.
## 10.3 Klasifikasi dan Retensi

| Kelas data | Contoh | Akses | Retensi awal |
| --- | --- | --- | --- |
| Publik | Nama toko, desa/kecamatan, listing, badge, ulasan yang lolos. | Semua | Selama aktif; arsip sesuai kebijakan. |
| Internal | Catatan moderasi, metrik agregat, alasan review. | Admin berwenang | 24 bulan, lalu tinjau/pseudonimkan. |
| Pribadi | Nomor telepon, email, alamat rinci. | Pemilik dan admin terbatas | Selama akun aktif + masa pemulihan 90 hari. |
| Sangat sensitif | Dokumen identitas/bukti kepemilikan. | Admin verifikator terbatas | Hapus 90 hari setelah keputusan final, kecuali wajib disimpan. |
| Keamanan | Login log, rate-limit log, audit tindakan. | Super admin/security | 90 hari untuk log teknis; audit penting 24 bulan. |

Prinsip privasi Kumpulkan data paling sedikit yang dibutuhkan, jelaskan tujuan, batasi akses, catat setiap akses dokumen sensitif, dan jangan menampilkan alamat rumah atau dokumen verifikasi kepada publik.

# 11. Spesifikasi UX/UI

## 11.1 Arah Visual

Tampilan harus terasa sebagai layanan pasar lokal yang matang: hangat, praktis, terang, dan berakar pada Bawean. Identitas lokal hadir melalui fotografi produk, nama wilayah, bahasa yang natural, dan ritme konten, bukan melalui ornamen budaya yang ditempel secara dekoratif.

| Token | Nilai | Penggunaan |
| --- | --- | --- |
| Primary | #0B5D66 Deep Sea | Header, link utama, CTA primer, focus ring. |
| Secondary | #2F7D5D Island Green | Badge merchant, success, kategori terpilih. |
| Accent | #D96C4A Coral | Peringatan terkontrol dan sorotan terbatas; bukan warna dominan. |
| Ink | #17313A | Teks utama dan icon. |
| Surface | #FFFFFF / #F4F6F5 | Latar dan section alternatif. |
| Border | #CED9D7 | Divider, input, dan card border. |
| Typography | Plus Jakarta Sans atau Inter; fallback system sans | Heading 600-700; body 400-500; tanpa letter spacing negatif. |
| Radius | 6 px card/input; 8 px modal | Tidak menggunakan pill untuk semua komponen. |
| Spacing | Basis 4 px; ritme utama 8/12/16/24/32 | Konsisten di seluruh halaman. |
| Imagery | Foto nyata 4:3, terang, tidak blur, objek terlihat penuh | Produk harus dapat dinilai, bukan sekadar atmosfer. |

## 11.2 Anti-AI Design Guardrails

| Hindari | Gunakan |
| --- | --- |
| Hero generik dengan gradient besar, orb, glassmorphism, dan slogan kosong. | Beranda langsung membuka pencarian, kategori, dan produk lokal nyata pada viewport pertama. |
| Semua section menjadi card mengambang atau card di dalam card. | Section full-width/unframed; card hanya untuk unit berulang seperti produk dan antrean. |
| Icon dekoratif pada setiap kalimat. | Icon Lucide untuk aksi familiar; label teks untuk tindakan penting/asing. |
| Copy bombastis seperti 'revolusi ekosistem digital'. | Copy konkret: 'Cari produk dari Sangkapura dan Tambak'. |
| Foto stok pantai sebagai visual produk/merchant. | Foto produk, pemilik usaha, proses produksi, toko, dan lokasi aktual dengan izin. |
| Dummy data lorem ipsum dan harga seragam. | Nama produk, desa, kondisi, variasi harga, stok, dan detail realistis Bawean. |
| Animasi di setiap card dan hover berlebihan. | Motion 120-200 ms untuk feedback, drawer, modal, dan perubahan state. |
| Dashboard penuh grafik tanpa keputusan operasional. | Queue, status, SLA, dan tindakan admin yang dapat langsung dilakukan. |
| Teks kecil atau layout desktop yang dipaksa mengecil. | Mobile-first; wrap lebih dulu; target sentuh minimum 44 x 44 px. |

## 11.3 Komposisi Beranda

Header dengan logo, search, navigasi UMKM/Pasar, Jual, dan Akun.

Hero full-bleed memakai foto pasar/produk Bawean yang nyata; judul literal 'Bawean Marketplace'; search dan dua CTA ringkas di atas foto dengan kontras aman.

Kategori utama berbentuk icon+label sederhana, maksimal 8 sebelum 'Lihat semua'.

Produk dekat Anda, menggunakan lokasi yang dipilih pengguna tanpa meminta GPS paksa.

UMKM terverifikasi pilihan, dengan foto produk sebagai visual utama.

Pasar Bawean terbaru, menonjolkan kondisi, lokasi, dan waktu diperbarui.

Trust strip: arti badge, cara transaksi aman, dan tombol laporan.

CTA penjual dan footer legal/help.

## 11.4 Product Card Contract

| Elemen | Aturan |
| --- | --- |
| Foto | Aspect ratio 4:3; object-fit cover; placeholder netral; badge kondisi tidak menutupi objek utama. |
| Nama | Maksimal 2 baris; nama spesifik; tidak seluruhnya huruf kapital. |
| Harga | Paling menonjol setelah nama; format Rp dengan pemisah ribuan; satuan bila relevan. |
| Lokasi | Kecamatan atau desa + kecamatan; jangan tampilkan alamat lengkap. |
| Trust | Badge merchant/identitas hanya bila status aktif; tooltip makna tersedia. |
| Status | Terjual/habis/menunggu harus terbaca tanpa mengandalkan warna saja. |
| Interaksi | Seluruh card membuka detail; favorit tombol terpisah dengan aria-label; tidak ada CTA ganda yang bersaing. |

## 11.5 State dan Feedback

| State | Perilaku minimum |
| --- | --- |
| Loading | Skeleton dengan ukuran stabil; tidak menggeser layout; spinner hanya untuk aksi kecil. |
| Empty | Jelaskan kondisi dan satu tindakan yang relevan, misalnya reset filter atau tambah produk. |
| No result | Pertahankan query, tampilkan chip aktif, saran ejaan/kategori, dan tombol hapus filter. |
| Error | Bahasa manusia, retry, kode referensi untuk support; tidak membuka stack trace. |
| Success | Toast singkat dan perubahan state terlihat; aksi destruktif menyediakan undo bila aman. |
| Offline | Tampilkan konten cache terbatas dan jelaskan tindakan yang membutuhkan koneksi. |
| Permission denied | Jelaskan role/aksi yang dibutuhkan tanpa mengungkap data target. |

## 11.6 Copy dan Microcopy

| Konteks | Gunakan | Hindari |
| --- | --- | --- |
| Search | Cari kerupuk ikan, HP bekas, atau jasa travel | Eksplorasi solusi terbaik untuk Anda |
| CTA kontak | Hubungi via WhatsApp | Mulai perjalanan belanja |
| Badge | Merchant terverifikasi | 100% aman |
| Laporan | Laporkan listing ini | Tandai bahaya |
| Empty seller | Belum ada produk aktif. Tambah produk pertama. | Oops, masih kosong nih! |
| Harga | Rp45.000 / bungkus | Harga terbaik hanya hari ini |

## 11.7 Aksesibilitas

- Kontras teks/komponen memenuhi WCAG AA untuk ukuran normal; status tidak disampaikan hanya lewat warna.
- Semua kontrol dapat digunakan keyboard, memiliki focus state terlihat, dan urutan fokus mengikuti visual.
- Foto produk memiliki alt text ringkas; gambar dekoratif memakai alt kosong.
- Form memiliki label persisten, helper/error text terhubung, dan ringkasan error setelah submit.
- Modal mengunci fokus, dapat ditutup dengan Escape, dan mengembalikan fokus ke pemicu.
- Target sentuh minimum 44 x 44 px dan zoom browser 200% tidak merusak alur utama.
# 12. Spesifikasi Teknis dan Non-Fungsional

## 12.1 Arsitektur yang Direkomendasikan

| Lapisan | Pilihan | Alasan |
| --- | --- | --- |
| Application | Laravel monolith | Auth, policy, queue, validation, storage, scheduler, dan admin workflow dapat dibangun dalam satu codebase yang mudah dioperasikan. |
| UI | Blade + Tailwind CSS + Alpine.js | Server-rendered, cepat, SEO-friendly, dan interaksi cukup untuk marketplace v1 tanpa kompleksitas SPA. |
| Database | MySQL/MariaDB | Relasi kuat, transaksi, indeks pencarian dasar, dan dukungan hosting luas. |
| Search | Database full-text/index terstruktur pada v1; adapter disiapkan untuk search engine jika skala menuntut. | Menghindari infrastruktur tambahan sebelum data cukup. |
| Storage | Object storage S3-compatible + private/public buckets | Foto produk dapat di-CDN; dokumen verifikasi tetap privat. |
| Queue/cache | Redis bila tersedia; database queue/cache sebagai fallback pilot | Image processing, notifikasi, dan rate limit tidak membebani request utama. |
| Deployment | Managed VPS/container dengan HTTPS, reverse proxy, CI/CD, staging, dan production | Mudah dipelihara tim kecil dan dapat dipresentasikan stabil. |

Arsitektur keputusan Jangan memulai dengan microservices. Pisahkan domain di dalam monolith melalui module/service boundaries agar dapat diekstrak nanti bila volume dan tim benar-benar membutuhkannya.

## 12.2 Kontrak Modul

| Modul | Tanggung jawab | Tidak boleh |
| --- | --- | --- |
| Identity | Auth, role, profile, consent, account status. | Mengubah listing langsung tanpa service/domain rule. |
| Catalog | Category, product, image, location, search/filter. | Menentukan status verifikasi secara manual dari input seller. |
| Merchant | Business profile, upgrade, verification lifecycle. | Mengekspos dokumen private melalui URL publik. |
| Trust & Safety | Reviews, reports, moderation actions, appeals, audit. | Menghapus jejak keputusan penting secara hard delete. |
| Engagement | Favorites, contact events, notifications, analytics. | Merekam isi WhatsApp atau data di luar allowlist. |
| Admin | Queue dan tindakan lintas modul melalui permission. | Bypass policy tanpa audit reason. |

## 12.3 Target Performa dan Reliabilitas

| Area | Target |
| --- | --- |
| LCP mobile | <= 2,5 detik pada p75 untuk halaman publik utama setelah cache hangat dan gambar teroptimasi. |
| Respons server | p95 <= 800 ms untuk browse/search umum pada beban pilot, tidak termasuk upload. |
| Ukuran halaman awal | JavaScript aplikasi <= 200 KB gzip; gambar hero/produk responsive dan lazy-loaded. |
| Upload | Maksimal 6 foto per produk; maksimal 5 MB/file sebelum kompresi; progres dan retry tersedia. |
| Availability | Target 99,5% bulanan setelah pilot; maintenance terjadwal diumumkan. |
| Backup | Database harian 14 hari dan mingguan 8 minggu; storage versioning/lifecycle; restore drill per kuartal. |
| Observability | Structured logs, error tracking, uptime check, queue health, disk/storage alert. |

## 12.4 Keamanan Minimum

- HTTPS wajib; cookie secure, HttpOnly, SameSite; CSRF protection; session rotation setelah login.
- Password di-hash dengan algoritma framework yang kuat; reset token sekali pakai dan kedaluwarsa.
- Authorization server-side memakai policy/gate untuk setiap object, bukan hanya menyembunyikan tombol.
- Validasi MIME dan signature file; image re-encoding; dokumen privat memakai signed URL pendek dan access log.
- Rate limit pada login, register, reset, WhatsApp redirect, laporan, ulasan, dan endpoint search yang mahal.
- Output escaping, prepared query/ORM, Content Security Policy bertahap, serta proteksi clickjacking.
- Admin memakai MFA sebelum peluncuran publik dan permission terpisah untuk moderator/super admin.
- Backup dienkripsi, secret tidak disimpan di repository, dan production tidak memakai data pribadi dummy yang sama dengan staging.
- Dependency scanning, static analysis, dan security review untuk alur auth, upload, admin, serta object authorization.
## 12.5 SEO, PWA, dan Integrasi

- Sitemap XML hanya memuat listing aktif; halaman akun/admin diberi noindex.
- PWA memiliki manifest, icon, service worker untuk app shell dan cache publik terbatas; aksi tulis tidak diantrikan diam-diam.
- WhatsApp memakai deep link resmi berbasis nomor dan pesan yang telah di-URL-encode; fallback copy nomor/link tersedia.
- Analytics harus dapat dimatikan/diubah tanpa memblokir fungsi inti dan tidak merekam dokumen sensitif atau isi form bebas.
# 13. Analitik, Event, dan Eksperimen

## 13.1 Event Taxonomy

| Event | Trigger | Properti allowlist |
| --- | --- | --- |
| search_performed | Submit search | query_length, category_id, district_id, filter_count, result_count |
| product_impression | Card terlihat | product_id, market_space, position, list_context |
| product_detail_viewed | Detail terbuka | product_id, seller_type, verified_level, source |
| contact_seller_clicked | WhatsApp CTA | product_id, seller_id, device, source |
| favorite_toggled | Tambah/hapus favorit | product_id, state |
| listing_started | Form listing dibuka | seller_type, market_space |
| listing_published | Listing aktif | product_id, category_id, completion_time_bucket |
| verification_submitted | Pengajuan terkirim | level, seller_age_bucket |
| report_submitted | Laporan diterima | target_type, reason_code, priority |
| moderation_resolved | Kasus selesai | target_type, resolution_code, age_bucket |

Dilarang memasukkan nomor telepon, alamat lengkap, nama dokumen, isi bukti, password, atau isi pesan WhatsApp ke analytics.

## 13.2 Dashboard Operasional

- Funnel: search -> detail -> WhatsApp, dipisahkan UMKM/Pasar dan wilayah.
- Supply health: seller aktif, listing aktif, kategori kosong, listing kedaluwarsa, produk tanpa stok.
- Trust health: verifikasi masuk/selesai, laporan per kategori, repeat offender, SLA, banding.
- Quality: search no-result, error rate, broken image, rejected listing, field paling sering gagal.
- Adoption: new users, repeat visitors, merchant activation, listing completion, seller retention 30 hari.
## 13.3 Eksperimen Awal

| Hipotesis | Perubahan | Metrik utama | Guardrail |
| --- | --- | --- | --- |
| Lokasi yang terlihat meningkatkan relevansi. | Tampilkan filter wilayah sebagai chip dekat search. | Search Success Rate | Tidak meningkatkan no-result > 10%. |
| Pesan WhatsApp terstruktur meningkatkan kualitas kontak. | Isi otomatis nama, kode, dan link produk. | Qualified Contact Rate + seller feedback | Tidak menambahkan PII pembeli. |
| Trust label yang jelas meningkatkan kontak ke merchant. | Tooltip 'apa yang diperiksa'. | Contact rate verified vs non-verified | Tidak memberi klaim jaminan. |
| Form listing bertahap meningkatkan completion. | 3 langkah: info, foto/lokasi, review. | Listing Completion | Waktu median <= 10 menit. |

# 14. QA, Acceptance, dan Release Gate

## 14.1 Skenario Acceptance Kritis

| ID | Skenario | Hasil yang wajib |
| --- | --- | --- |
| AT-01 | Tamu mencari 'kerupuk ikan', filter Tambak dan COD, lalu membuka produk. | Hasil sesuai filter; detail lengkap; filter dapat direset; tidak ada error mobile. |
| AT-02 | Tamu menekan WhatsApp pada produk aktif. | Pesan berisi nama/kode/link; nomor valid; event tercatat; isi percakapan tidak disimpan. |
| AT-03 | Penjual baru daftar, aktivasi mode penjual, dan membuat listing bekas. | Validasi kondisi/foto/lokasi berjalan; listing tersimpan; status sesuai rule. |
| AT-04 | Penjual menandai barang terjual. | Card/detail berlabel terjual; CTA kontak dinonaktifkan atau memberi peringatan; listing hilang dari default active search. |
| AT-05 | Penjual mengajukan merchant dengan dokumen. | Dokumen privat; status visible; admin menerima queue; publik tidak dapat mengakses file. |
| AT-06 | Admin request revision pada pengajuan merchant. | Alasan diterima user; user dapat memperbaiki; audit log lengkap. |
| AT-07 | Pengguna melaporkan listing dengan bukti. | Nomor laporan muncul; identitas pelapor privat; admin dapat memproses; status diperbarui. |
| AT-08 | Moderator mencoba mengangkat pengguna menjadi super admin. | Ditolak server-side dan dicatat sebagai security event. |
| AT-09 | Pengguna mencoba mengedit produk milik orang lain melalui URL langsung. | Respons 403/404 aman; tidak ada perubahan data; event dicatat bila berulang. |
| AT-10 | Upload file non-image dengan ekstensi .jpg. | Ditolak berdasarkan signature/MIME; tidak disimpan publik. |
| AT-11 | Koneksi terputus saat mengisi listing. | Draft terakhir tetap ada; pengguna mendapat feedback dan dapat melanjutkan. |
| AT-12 | Search menghasilkan nol hasil. | No-result state menampilkan query/filter, reset, dan kategori/produk alternatif relevan. |
| AT-13 | Pengguna keyboard menyelesaikan search sampai WhatsApp. | Urutan fokus benar, focus visible, label terbaca screen reader. |
| AT-14 | Produk dibagikan ke WhatsApp/social preview. | Judul, gambar, harga, dan deskripsi singkat sesuai listing aktif. |
| AT-15 | Restore backup ke staging. | Database dan referensi media konsisten; prosedur dan durasi tercatat. |

## 14.2 Matriks Pengujian

| Jenis | Cakupan minimum |
| --- | --- |
| Unit | Policy/permission, status transition, price/location validation, review eligibility, report priority, WhatsApp message builder. |
| Feature/integration | Auth, CRUD listing, search/filter, verification, report moderation, private file access, admin actions. |
| End-to-end | AT-01 s.d. AT-08 pada mobile dan desktop untuk critical path. |
| Security | IDOR/object authorization, upload abuse, brute force/rate limit, XSS, CSRF, privilege escalation, signed URL expiry. |
| Performance | Homepage, search, product detail, admin queue, image upload pada dataset pilot dan beban concurrent realistis. |
| Accessibility | Keyboard, screen reader smoke test, contrast, zoom 200%, labels/errors/modal. |
| Compatibility | Chrome Android, Safari iOS, Chrome/Edge desktop dua versi utama yang didukung. |
| Content | Harga, lokasi, kondisi, badge, disclaimer, legal links, produk terjual, dan foto aktual. |

## 14.3 Severity dan Go/No-Go

| Severity | Contoh | Kebijakan rilis |
| --- | --- | --- |
| S0 Critical | Data bocor, auth bypass, payment claim menyesatkan, kehilangan data luas. | No-go; wajib diperbaiki dan diuji ulang. |
| S1 High | Tidak bisa publish/kontak/moderasi, akses dokumen privat salah, data korup. | No-go kecuali fitur dimatikan aman dan disetujui product owner. |
| S2 Medium | Filter tertentu salah, state membingungkan, layout rusak pada satu viewport. | Boleh rilis hanya dengan workaround dan jadwal fix. |
| S3 Low | Polish minor, copy, spacing kecil, analytics non-kritis. | Dapat masuk backlog. |

# 15. Peluncuran dan Operasi

## 15.1 Seed Content Wajib

| Item | Minimum sebelum demo/pilot |
| --- | --- |
| Produk | 20 listing berkualitas, minimal 5 kategori, campuran UMKM dan Pasar, serta Sangkapura dan Tambak. |
| Merchant | Minimal 5 profil usaha lengkap; badge hanya untuk profil yang benar-benar melewati simulasi/proses verifikasi. |
| Barang bekas | Minimal 6 listing dengan kondisi, cacat, kelengkapan, dan foto aktual yang jelas. |
| Halaman bantuan | Cara kerja, arti verifikasi, transaksi aman, panduan barang bekas, laporan, FAQ. |
| Legal | Syarat penggunaan, kebijakan privasi, aturan listing, disclaimer transaksi, kontak pengelola. |
| Admin scenarios | Minimal 2 pengajuan verifikasi, 3 laporan, 1 listing revision, dan 1 banding untuk demo operasional. |

## 15.2 Rollout

| Tahap | Audiens | Fokus | Exit criteria |
| --- | --- | --- | --- |
| Internal | Tim produk dan operator | Alur end-to-end, permission, content, demo script. | AT kritis lulus; data contoh siap. |
| Closed pilot | 5-10 merchant dan 20-30 pengguna undangan | Kelengkapan listing, search, kualitas kontak, moderasi. | Tidak ada S0/S1; SLA laporan tercapai; feedback utama ditangani. |
| Bawean beta | Pengguna publik terbatas | Supply per kategori/wilayah, support, performa, abuse. | KPI 30 hari dibaca; SOP stabil; kapasitas admin memadai. |
| Public v1 | Masyarakat umum | Adopsi, kualitas katalog, merchant activation. | Go/no-go disetujui; monitoring dan backup aktif. |

## 15.3 SOP Operasional Minimum

- Daily: periksa uptime, error, queue kritis/tinggi, listing pending, dan backup status.
- Hari kerja: proses verifikasi, laporan normal, banding, serta kategori/listing berkualitas rendah.
- Mingguan: audit sampel tindakan admin, kategori no-result, listing expired, feedback seller, dan kapasitas storage.
- Bulanan: tinjau KPI, kebijakan, akun berisiko, akses admin, biaya infrastruktur, dan kebutuhan roadmap.
- Insiden: klasifikasikan severity, batasi dampak, simpan bukti, komunikasikan status, pulihkan, dan tulis post-incident review.
## 15.4 Demo Lomba 6 Menit

Buka beranda dan jelaskan masalah informasi produk yang tersebar dengan satu angka survei utama.

Cari produk, filter wilayah/kondisi, lalu buka detail untuk menunjukkan informasi yang sebelumnya hilang.

Tunjukkan merchant verified dan arti badge, kemudian klik WhatsApp dengan pesan otomatis.

Pindah ke Pasar Bawean, buka barang bekas, dan tunjukkan kondisi serta panduan aman.

Kirim laporan singkat, lalu masuk dashboard admin untuk memperlihatkan queue, bukti, dan tindakan tercatat.

Tutup dengan alur upgrade merchant dan dampak: penjual lokal punya jalur dari listing pribadi menjadi etalase usaha terverifikasi.

# 16. Roadmap, Risiko, dan Definition of Done

## 16.1 Rencana Implementasi 6 Minggu

| Minggu | Fokus | Deliverable |
| --- | --- | --- |
| 1 | Foundation | Repository, environments, design tokens, auth, role, master lokasi/kategori, CI, logging dasar. |
| 2 | Public marketplace | Beranda, UMKM, Pasar, search/filter, card, detail, profil seller, WhatsApp. |
| 3 | Seller tools | Dashboard, CRUD listing, image processing, status/stok, fulfillment, preview. |
| 4 | Trust and admin | Upgrade merchant, verification, report, moderation action, audit log, admin queue. |
| 5 | Quality | Favorites/review v1, PWA, SEO, analytics, a11y, security/performance testing, seed content. |
| 6 | Pilot and release | UAT, defect closure, restore drill, content/legal check, closed pilot, demo mode, production release. |

Asumsi kapasitas: minimal satu full-stack developer fokus, satu product/design-content owner paruh waktu, dan satu admin/QA. Bila kapasitas lebih kecil, review/reputasi P1 dapat dipindahkan sesudah closed pilot, tetapi laporan, verifikasi, dan admin queue tetap P0.

## 16.2 Roadmap Setelah v1

| Fase | Kandidat | Syarat sebelum dibangun |
| --- | --- | --- |
| v1.1 | Import CSV, seller insights, notifikasi lebih baik, kategori lebih kaya, moderation templates. | Katalog dan operasi dasar stabil. |
| v1.2 | Integrasi kurir lokal, estimasi ongkir, pickup point, order intent sederhana. | Mitra, SLA, wilayah layanan, dan model biaya tervalidasi. |
| v2.0 | Payment gateway/escrow melalui mitra legal, order management, dispute workflow. | Legal, keamanan, settlement, refund, KYC, dan support siap. |
| Eksplorasi | Chat internal, rekomendasi, promosi berbayar, aplikasi native. | Ada bukti kebutuhan, volume, dan ROI yang cukup. |

## 16.3 Risiko dan Mitigasi

| Risiko | Dampak | Prob. | Mitigasi | Owner |
| --- | --- | --- | --- | --- |
| Katalog kosong/tidak segar | Tinggi | Tinggi | Seed merchant; expiry; reminder; kategori health; onboarding langsung. | Product/Ops |
| Penipuan atau listing palsu | Tinggi | Sedang | Verification levels; report; private evidence; risk category review; audit. | Trust & Safety |
| Badge dianggap jaminan | Tinggi | Sedang | Tooltip eksplisit; copy legal; larangan klaim '100% aman'. | Product/Legal |
| Admin kewalahan | Tinggi | Sedang | Priority/SLA; queue; template; limit listing; staged rollout. | Ops |
| Pengguna tetap di grup WA | Sedang | Tinggi | Share link/card; WhatsApp-first; katalog lebih mudah dicari; merchant onboarding. | Growth |
| Internet lambat | Sedang | Tinggi | SSR; image variants; lazy load; JS minimal; cache; mobile QA. | Engineering |
| Data identitas bocor | Sangat tinggi | Rendah-sedang | Private storage; encryption; least privilege; access log; short retention; MFA. | Engineering/Admin |
| Scope membesar | Tinggi | Tinggi | MoSCoW; change control; non-goals; demo path; weekly scope review. | Product Owner |
| Konten terlihat generik/AI | Sedang | Sedang | Foto lokal aktual; copy editorial; UI guardrail; design review; data realistis. | Design/Content |

## 16.4 Keputusan Terbuka

| ID | Keputusan | Rekomendasi baseline | Batas keputusan |
| --- | --- | --- | --- |
| OD-01 | Metode verifikasi nomor | Mulai email/WhatsApp-assisted atau provider OTP sesuai anggaran; jangan pura-pura verified tanpa kontrol nomor. | Sebelum auth production. |
| OD-02 | Siapa operator resmi | Tetapkan owner organisasi, kontak, jam layanan, dan escalation chain. | Sebelum closed pilot. |
| OD-03 | Dokumen merchant minimum | RESOLVED oleh DEC-026: data usaha + minimal satu bukti usaha; NIB/KTP tidak wajib. | Diputuskan 8 September 2026. |
| OD-04 | Daftar barang dilarang/terbatas | Finalisasi bersama pihak yang memahami hukum dan kebijakan lokal. | Sebelum public beta. |
| OD-05 | Hosting/domain | Domain resmi, HTTPS, backup offsite, staging terpisah. | Minggu 1. |
| OD-06 | Brand assets | Logo, foto hero, 20+ foto produk, consent penggunaan gambar, dan tone lokal. | Sebelum UI final. |

## 16.5 Definition of Done

- Requirement memiliki implementasi, test, dan bukti acceptance; status tidak hanya 'coding selesai'.
- UI tersedia untuk mobile dan desktop, termasuk loading, empty, error, permission, offline, dan long-content state.
- Authorization diuji server-side; input divalidasi; aksi penting masuk audit; tidak ada secret/PII di log.
- Copy final, foto berizin, data realistis, alt text, dan legal/help link tersedia.
- Migration, seed, deployment, backup, restore, monitoring, dan rollback terdokumentasi.
- Product owner menerima UAT; admin/operator telah mencoba queue verifikasi dan laporan.
- Tidak ada S0/S1 terbuka; S2 memiliki owner, workaround, dan jadwal.
- PRD dan decision log diperbarui bila perilaku produk berubah.
## 16.6 Decision Log Awal

| Tanggal | Keputusan | Alasan |
| --- | --- | --- |
| 4 Sep 2026 | Survei 51 responden menjadi baseline kebutuhan final. | Tim memilih melanjutkan pengembangan tanpa menambah responden. |
| 4 Sep 2026 | Membangun web siap pakai, bukan mockup. | Target lomba dan keberlanjutan membutuhkan alur nyata serta data persisten. |
| 4 Sep 2026 | WhatsApp menjadi kanal kontak transaksi awal. | Selaras dengan kebiasaan penjual dan menekan kompleksitas pembayaran/chat. |
| 4 Sep 2026 | Trust features masuk core MVP. | Verifikasi dan laporan memperoleh sinyal kebutuhan paling kuat. |
| 4 Sep 2026 | Payment gateway/logistik penuh ditunda. | Memerlukan mitra, compliance, keamanan, dan operasi yang belum menjadi prasyarat discovery. |
| 4 Sep 2026 | Laravel monolith menjadi baseline teknis. | Cocok untuk auth, CRUD, role, admin, dan operasional tim kecil. |

# Lampiran A. Contoh Data Demo

| Ruang | Produk | Kategori | Harga | Lokasi | Kondisi |
| --- | --- | --- | --- | --- | --- |
| UMKM | Kerupuk Ikan Bawean 250 g | Kuliner | Rp28.000 | Sangkapura | Baru |
| UMKM | Petis Ikan Bawean | Oleh-oleh | Rp35.000 | Tambak | Baru |
| UMKM | Ikan Kering Kemasan | Hasil laut | Rp55.000 | Tambak | Baru |
| UMKM | Kue Tradisional Bawean | Kuliner | Rp30.000 | Sangkapura | Baru |
| UMKM | Jasa Travel Pelabuhan | Jasa | Mulai Rp75.000 | Sangkapura | Jasa |
| Pasar | Samsung A14 128 GB | Gadget | Rp1.850.000 | Sangkapura | Bekas |
| Pasar | Meja Belajar Kayu | Rumah tangga | Rp450.000 | Tambak | Bekas |
| Pasar | Helm Full Face | Otomotif | Rp380.000 | Sangkapura | Bekas |

# Lampiran B. Checklist Handoff ke Developer

- Repository, branching, environment variables, staging, CI, dan coding standard tersedia.
- Figma/wireframe final memetakan route dan requirement ID.
- Master data kategori, kecamatan, desa, status, reason code, dan policy copy disetujui.
- ERD/migration mengikuti entitas Bagian 10; index search/filter ditentukan.
- Role-permission matrix diterjemahkan ke policy tests.
- Design tokens dan komponen inti dikunci: header, search, filter, card, badge, form, table, modal, toast, pagination.
- Seed data dan asset lokal memiliki izin dan attribution bila diperlukan.
- Acceptance test Bagian 14 menjadi test plan QA, bukan hanya catatan dokumentasi.
- Analytics event memakai allowlist dan melewati privacy review.
- Demo script memiliki akun/data cadangan dan tidak bergantung pada koneksi eksternal yang rapuh.
# Lampiran C. Requirement Traceability Ringkas

| Kebutuhan pengguna | Bukti | Epic/ID | Metrik |
| --- | --- | --- | --- |
| Menemukan produk | EV-01, EV-02 | DISC, PROD | Search Success Rate |
| Mengecek harga/foto/deskripsi | EV-06 | PROD-01 s.d. PROD-04 | Detail engagement |
| Menilai kepercayaan | EV-03, EV-05 | TRUST, VERIFY | Contact rate by trust level |
| Melaporkan risiko | EV-08 | REPORT, ADMIN | Resolution SLA |
| Menghubungi sesuai kebiasaan | EV-09 | CONTACT | Qualified Contact Rate |
| Mengelola katalog | Survei penjual | SELL | Listing Completion |
| Naik menjadi merchant | EV-10 | VERIFY | Merchant Activation |
| Jual beli barang bekas | EV-11 | MARKET | Active C2C listings/contact |
