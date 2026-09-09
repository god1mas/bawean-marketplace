# Bawean Marketplace

Laravel monolith dengan Blade, Tailwind CSS, dan Alpine.js. Implementasi saat ini
mencakup identity/access, design system, public marketplace, seller activation,
seller dashboard, pengelolaan produk dan gambar, publishing, serta lifecycle
listing Pasar sampai **Phase 5.10 — Seller Workspace & Product Management**.
Phase 5 telah ditutup. Keputusan produk tetap mengikuti
[Decision Log](docs/DECISION_LOG.md).

## Prasyarat

| Tool | Baseline |
| --- | --- |
| PHP | 8.4.x, dipin melalui Composer `~8.4.0` dan `.php-version` |
| Composer | 2.x |
| Laravel | 13.x, constraint `^13.0`; versi persis di `composer.lock` |
| Node.js | 24 LTS, `.nvmrc` dan `package.json` |
| npm | 11.x; gunakan `package-lock.json` |
| Database | MySQL 8.4 LTS, utf8mb4 |

PHP memerlukan extension Laravel standar: Ctype, cURL, DOM, Fileinfo, Filter,
GD, Hash, Mbstring, OpenSSL, PCRE, PDO, Session, Tokenizer, XML, serta `pdo_mysql`.
Aktifkan Zip untuk ekstraksi dependency Composer. Jangan memakai
`--ignore-platform-reqs`. Pastikan CLI dan web server sama-sama memakai PHP 8.4.

```sh
php -v
composer --version
node --version
npm --version
mysql --version
```

Pada Windows PowerShell yang memblokir `npm.ps1`, gunakan `npm.cmd` untuk seluruh
perintah npm. Tidak perlu mengubah execution policy mesin.

## Setup lokal dari clone bersih

1. Pasang runtime di atas dan jalankan MySQL 8.4.
2. Buat database aplikasi dan database tes menggunakan akun administrator MySQL:

```sql
CREATE DATABASE bawean_marketplace
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE bawean_marketplace_test
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'bawean'@'127.0.0.1' IDENTIFIED BY '<ganti-password-lokal>';
GRANT ALL PRIVILEGES ON bawean_marketplace.* TO 'bawean'@'127.0.0.1';
GRANT ALL PRIVILEGES ON bawean_marketplace_test.* TO 'bawean'@'127.0.0.1';
```

Ganti placeholder password sebelum menjalankan SQL. Akun aplikasi tidak perlu
privilege global atau akun root. Untuk CI, berikan akses hanya ke database tes.

3. Pasang dependency dan buat konfigurasi lokal:

```sh
composer install
```

Salin `.env.example` ke `.env` (`Copy-Item .env.example .env` pada PowerShell;
`cp .env.example .env` pada Linux/macOS). Isi `DB_HOST`, `DB_PORT`, `DB_DATABASE`,
`DB_USERNAME`, dan `DB_PASSWORD` sesuai database lokal. Pertahankan:

```dotenv
DB_CONNECTION=mysql
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci
DB_TIMEZONE="+07:00"
APP_TIMEZONE=Asia/Jakarta
QUEUE_CONNECTION=database
CACHE_STORE=database
SESSION_DRIVER=database
```

Timezone sesi MySQL memakai offset WIB agar tidak bergantung pada instalasi tabel
timezone MySQL. Charset database yang sudah ada harus diperiksa tersendiri;
`DB_CHARSET` mengatur koneksi/tabel baru dan tidak mengonversi database lama.

```sh
php artisan key:generate
php artisan migrate
php artisan storage:link
npm install
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Buka `http://127.0.0.1:8000`. Untuk HMR, jalankan `npm run dev` di terminal lain.
Untuk instalasi berulang/CI gunakan `npm ci` agar mengikuti lockfile.

## Queue, cache, dan migration

Tidak membutuhkan Redis. Migration foundation membuat:

- `sessions` untuk sesi HTTP;
- `cache` dan `cache_locks` untuk cache database dan atomic lock;
- `jobs`, `job_batches`, dan `failed_jobs` untuk queue database.

Jalankan worker di terminal terpisah saat diperlukan:

```sh
php artisan queue:work database --sleep=1 --tries=1 --timeout=60
```

Hentikan dengan Ctrl+C. Belum ada job bisnis atau jadwal marketplace di Phase 0.
Job khusus pengujian berada di `tests/Support`, bukan domain aplikasi.
Model User, UserFactory, dan migration users bawaan Laravel dipertahankan untuk
konsistensi auth provider framework. Migration `create_users_table` membuat
`users`, `password_reset_tokens`, dan `sessions`; tidak ada migration sessions
terpisah. `sessions.user_id` tetap nullable tanpa FK. Faker merupakan dependency
development untuk factory. DatabaseSeeder tetap no-op. Field akun produk dan
fitur autentikasi Bawean Marketplace belum dibuat dan tetap merupakan Phase 1.

Database development dari bootstrap sebelum koreksi memiliki riwayat
`create_sessions_table` yang berbeda. Database tersebut tidak diubah saat koreksi.
Jangan menjalankan `migrate` langsung terhadap riwayat lama karena tabel sessions
sudah ada. Gunakan database development baru yang kosong, atau rencanakan
rekonsiliasi dengan backup bila data lama harus dipertahankan. Jangan menjalankan
`migrate:fresh` pada database pengguna tanpa persetujuan.

## Pengujian dan quality gate lokal/CI

`php artisan test` memakai MySQL 8.4 dengan database **bawean_marketplace_test**.
Host, port, dan credential berasal dari `.env.testing` jika tersedia, atau `.env`.
Gunakan APP_KEY lokal/tes yang dibuat sendiri. `phpunit.xml` memaksa nama database
tes dan koneksi MySQL; test bootstrap memeriksanya sebelum menjalankan migration.
**Seluruh tabel database tes di-reset oleh tes; jangan menyimpan data penting di sana.**

```sh
composer validate --strict
composer check-platform-reqs
composer lint
php artisan --version
php artisan migrate
php artisan test
npm ci
npm run build
composer audit
npm audit
```

Tes memverifikasi HTTP boot/session, versi MySQL, utf8mb4, timezone, round trip
cache dengan karakter empat byte, eksklusi atomic lock, eksekusi job oleh
worker database, resolusi User/UserFactory, serta pengambilan user melalui auth
provider bawaan. Migration bersih dan rollback dijalankan melalui
`DatabaseMigrations` pada setiap tes. Tampilan tes tidak memerlukan build Vite;
pengujian HTTP lokal setelah build memverifikasi integrasi aset sesungguhnya.

Coding convention mengikuti Laravel dan PSR-12 melalui Pint; jalankan
`php vendor/bin/pint` untuk memperbaiki format. Gate di atas dapat dipanggil oleh
CI mana pun. Provider CI/deployment dan alat analisis statis lanjutan belum dipilih;
tidak ada deployment otomatis atau dependency analisis tambahan di Phase 0.

## Environment dan logging

`.env.example` hanya template tanpa secret. `.env`, `.env.*` selain contoh,
`.local`, dependency, build, log, dan generated cache diabaikan Git. Jangan
menyimpan credential, APP_KEY, dump database, atau dokumen privat dalam source.

Local, staging, dan production memakai codebase/config yang sama dengan environment
terpisah. Staging/production wajib memiliki database, APP_KEY, credential, dan
storage sendiri. Gunakan `APP_ENV=staging` atau `production`, `APP_DEBUG=false`,
`APP_URL` HTTPS yang telah disetujui, `SESSION_SECURE_COOKIE=true`, dan
`LOG_LEVEL=info`. Jangan menggunakan database/PII production untuk tes.

Logging default memakai channel `daily` dalam format JSON Monolog dan rotasi 14
file (baseline framework, bukan keputusan retensi data domain). Jangan memasukkan
request body, password, token, isi dokumen/bukti, atau percakapan WhatsApp ke log.
Mail memakai transport `array` tanpa pengiriman atau pencatatan isi pesan.
Private local storage berada di `storage/app/private`; public disk terpisah.

Hosting/domain, storage produksi, OTP, MFA admin, notifikasi, CI, analytics,
monitoring, kebijakan legal, dokumen merchant, dan operator tetap mengikuti status
PENDING pada Decision Log. Setup lokal tidak menetapkan keputusan tersebut.

Persiapan staging Railway dan daftar variabel, volume, migration, scheduler,
rollback, serta smoke gate tersedia di `docs/STAGING_DEPLOYMENT.md`. Dokumen itu
belum menyatakan bahwa deployment staging sudah dilakukan.

## Struktur aplikasi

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

Folder domain memakai `.gitkeep`; belum berisi implementasi fitur atau abstraction.
Delapan dokumen baseline wajib dibaca sesuai urutan pada instruksi project.

## Runtime portable pada workspace audit Windows

Workspace ini disiapkan dengan PHP 8.4.25 dan MySQL 8.4.11 portable di `.local/`.
Folder tersebut tidak ikut Git dan tidak dibutuhkan bila runtime yang sesuai sudah
terpasang. Instalasi Laragon lama tidak diubah. Untuk terminal workspace ini:

```powershell
$env:PATH = (Join-Path (Get-Location) '.local/php') + ';' + $env:PATH
php -v
```

MySQL lokal memakai `127.0.0.1:3307`, database di `.local/mysql-data`, dan credential
acak di `.env` serta `.local/mysql-admin.cnf`. Untuk menjalankan kembali server
setelah dihentikan (jangan dijalankan bila instance tersebut masih aktif):

```powershell
Start-Process -FilePath .local/mysql/mysql-8.4.11-winx64/bin/mysqld.exe `
    -ArgumentList '--defaults-file=C:/Project/BaweanMarketplace/.local/mysql.ini' `
    -WindowStyle Hidden
```

Untuk menghentikan instance lokal tersebut secara bersih:

```powershell
& .local/mysql/mysql-8.4.11-winx64/bin/mysqladmin.exe `
    --defaults-extra-file=C:/Project/BaweanMarketplace/.local/mysql-admin.cnf shutdown
```

Konfigurasi portable memakai path workspace saat audit; sesuaikan bila dipindah.
Clone baru mengikuti setup umum di atas, bukan menyalin credential/runtime lokal.

## Bukti acceptance Phase 0 — 5 September 2026

Requirement: FOUNDATION-001/002/003 dan Implementation Plan bagian 4.

| Pemeriksaan | Hasil |
| --- | --- |
| `php artisan --version` | Laravel Framework 13.30.1 |
| Runtime | PHP 8.4.25, Node 24.19.0, npm 11.17.0, MySQL 8.4.11 |
| `php artisan migrate:fresh` | Tiga migration final berhasil pada `bawean_marketplace_test` |
| `php artisan migrate:rollback` + `migrate` | Rollback seluruh migration dan pemasangan ulang berhasil pada database tes |
| `php artisan test` | 5 passed, 37 assertions; termasuk resolusi auth provider/factory dan konsistensi migration |
| `npm install`, `npm ci` | Berhasil, lockfile dapat dipasang ulang |
| `npm run build` | Vite 8.2.2 berhasil; JS 19.08 KB gzip, CSS 4.44 KB gzip |
| Composer validate/platform requirements, Pint | Lulus |
| PHP syntax check | 26 file PHP lulus setelah pemulihan skeleton User dan factory |
| Composer/npm audit | Tidak ada advisori vulnerability ditemukan saat audit |
| HTTP | `/`, `/up`, CSS dan JavaScript hasil build: 200 |
| Config cache | Pembuatan dan pembersihan berhasil |
| Secret check | APP_KEY/password lokal tidak terdapat di file yang terlihat Git |

Git diinisialisasi pada branch `main`; belum ada commit atau remote. Delapan dokumen
baseline dipertahankan tanpa perubahan. Tidak ada keputusan PENDING yang dikunci.
Status kode **PASS READY TO COMMIT untuk Phase 0**; bukan pernyataan siap rilis
marketplace. Pengujian destruktif hanya memakai database tes yang diverifikasi;
database development lama tetap memerlukan penanganan sebagaimana catatan di atas.

## Inventaris perubahan Phase 0

File sebelumnya kosong yang diisi: README.md, composer.json, package.json,
.env.example, dan .gitignore.

File baru yang akan masuk version control:

```text
.editorconfig
.gitattributes
.npmrc
.nvmrc
.php-version
app/Enums/.gitkeep
app/Http/Controllers/Controller.php
app/Models/.gitkeep
app/Models/User.php
app/Policies/.gitkeep
app/Providers/AppServiceProvider.php
app/Services/Catalog/.gitkeep
app/Services/Engagement/.gitkeep
app/Services/Identity/.gitkeep
app/Services/Merchant/.gitkeep
app/Services/TrustSafety/.gitkeep
app/Support/.gitkeep
artisan
bootstrap/app.php
bootstrap/cache/.gitignore
bootstrap/providers.php
composer.lock
config/app.php
config/auth.php
config/cache.php
config/database.php
config/filesystems.php
config/logging.php
config/mail.php
config/queue.php
config/services.php
config/session.php
database/.gitignore
database/factories/.gitkeep
database/factories/UserFactory.php
database/migrations/0001_01_01_000000_create_users_table.php
database/migrations/0001_01_01_000001_create_cache_table.php
database/migrations/0001_01_01_000002_create_jobs_table.php
database/seeders/DatabaseSeeder.php
package-lock.json
phpunit.xml
public/.htaccess
public/favicon.ico
public/index.php
public/robots.txt
resources/css/app.css
resources/js/app.js
resources/views/welcome.blade.php
routes/console.php
routes/web.php
storage/app/.gitignore
storage/app/private/.gitignore
storage/app/public/.gitignore
storage/framework/.gitignore
storage/framework/cache/.gitignore
storage/framework/cache/data/.gitignore
storage/framework/sessions/.gitignore
storage/framework/testing/.gitignore
storage/framework/views/.gitignore
storage/logs/.gitignore
tests/Feature/FoundationTest.php
tests/Support/FoundationJob.php
tests/TestCase.php
tests/Unit/.gitkeep
vite.config.js
```

Artefak lokal yang diabaikan Git: .env, .local/ (runtime, database, credential,
arsip unduhan, cache Composer), vendor/, node_modules/, public/build/, dan
cache/log hasil eksekusi. Metadata .git/ dibuat untuk repository lokal.
