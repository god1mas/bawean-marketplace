# Railway Staging Deployment

**Status:** Prepared, not deployed
**Target:** Railway staging for approximately ten testers
**Scope:** Application service + Railway MySQL + one persistent volume

This runbook prepares staging only. It does not approve production release,
seed real personal data, or select pending OTP, legal, MFA, storage-provider,
operator, or monitoring decisions.

## 1. Architecture

```text
Railway-generated HTTPS domain
  → Laravel 13 application (Railpack / FrankenPHP)
      → Railway MySQL 8.4 over private networking
      → one volume mounted at /app/storage

Optional scheduled service from the same repository
  → php artisan products:expire-pasar
```

Railpack is sufficient for this repository. It detects Laravel from `artisan`,
reads PHP `~8.4.0` and `ext-gd` from `composer.json`, installs Composer
dependencies, detects Node from `package.json`, builds Vite assets, creates the
Laravel storage link, optimizes caches, and starts FrankenPHP on Railway's
assigned port. A Dockerfile or custom start command is unnecessary for staging.

`railway.json` fixes the builder, runs the safe forward-only migration command
before release, and checks the existing `/up` health route. Set
`RAILPACK_SKIP_MIGRATIONS=true` so Railpack does not repeat migrations during
container startup.

## 2. Railway variables

Create these on the application service. Values shown as `<...>` are supplied
in Railway and must never be committed.

```dotenv
APP_NAME="Bawean Marketplace Staging"
APP_ENV=staging
APP_KEY=<generated Laravel key>
APP_DEBUG=false
APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_FALLBACK_LOCALE=en

LOG_CHANNEL=stderr
LOG_LEVEL=info

DB_CONNECTION=mysql
DB_URL=${{MySQL.MYSQL_URL}}
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci
DB_TIMEZONE=+07:00

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
SESSION_DOMAIN=

CACHE_STORE=database
CACHE_PREFIX=bawean_staging_cache_
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

TRUSTED_PROXIES=*
SELLER_POLICY_VERSION=v1-dev
MAIL_MAILER=array
BROADCAST_CONNECTION=log

RAILPACK_SKIP_MIGRATIONS=true
RAILPACK_NODE_NPM_INSTALL="npm ci"
```

Replace `MySQL` in the reference expression if the database service has a
different Railway service name. Prefer `MYSQL_URL` over the public TCP URL so
application-to-database traffic stays on Railway private networking. An
equivalent configuration may map `DB_HOST`, `DB_PORT`, `DB_DATABASE`,
`DB_USERNAME`, and `DB_PASSWORD` individually from `MYSQLHOST`, `MYSQLPORT`,
`MYSQLDATABASE`, `MYSQLUSER`, and `MYSQLPASSWORD`.

Generate `APP_KEY` outside Git with `php artisan key:generate --show`, store it
as a sealed Railway variable, and retain it across redeployments. Do not expose
`DB_URL`, `APP_KEY`, or evidence paths through `VITE_*` variables.

`TRUSTED_PROXIES=*` is staging-specific and allows Laravel to honor Railway's
forwarded HTTPS host/protocol. The application only enables proxy trust when
this variable is non-empty, so local behavior is unchanged.

## 3. MySQL

1. Add a MySQL service in the same Railway staging environment and select/pin
   the official MySQL 8.4 image rather than relying on a moving default tag.
2. Keep the database private; the application references `MYSQL_URL` internally.
3. Confirm the rendered `DB_URL` points to the staging database before deploy.
4. Keep `utf8mb4`, `utf8mb4_unicode_ci`, and numeric `+07:00` session timezone.
5. The existing migrations provide database-backed sessions, cache, cache
   locks, jobs, batches, failed jobs, and all application tables.
6. First and subsequent deploys use only:

   ```sh
   php artisan migrate --force
   ```

Never run `migrate:fresh`, `db:wipe`, destructive rollback, or seed commands on
staging unless the environment is intentionally disposable and separately
authorized. Railway pre-deploy commands run without the volume mounted; the
migration does not depend on uploaded files and is safe in that context.

## 4. Persistent storage and privacy

Attach exactly one Railway volume to the web service at:

```text
/app/storage
```

Current storage classification:

| Data | Laravel disk/path | Classification | Public access |
| --- | --- | --- | --- |
| Product images | `public`, `storage/app/public/products/...` | PUBLIC_PERSISTENT | Through `/public/storage` symlink only |
| Merchant verification evidence | `local`, `storage/app/private/merchant-evidence/...` | PRIVATE_PERSISTENT | Authorized controller download only |
| Report evidence | `local`, `storage/app/private/report-evidence/...` | PRIVATE_PERSISTENT | Authorized controller response only |
| Framework views/cache/log files | `storage/framework`, `storage/logs` | EPHEMERAL_OK | Never public |
| External object storage | S3 variables | NOT_USED in staging baseline | Not configured |

Mounting the complete storage tree persists both public product media and
private evidence without moving private files beneath the web root. Run/verify
`php artisan storage:link` after the first start; Railpack normally creates it.
The only public symlink must remain `public/storage → storage/app/public`.

Blade's compiled path is explicitly configured as the portable
`storage/framework/views` location. Its tracked `.gitignore` preserves the
directory in clean builds, while the configured path remains valid if a new
volume must create the directory during startup. Laravel configuration does not
embed Railway's `/app` absolute path.

A volume can attach to one service replica and causes a brief redeploy downtime.
That tradeoff is acceptable for this small staging environment. Keep one web
replica; do not horizontally scale local file storage.

Before QA, verify all three upload/download paths survive one redeploy and that
guessed private evidence URLs remain denied. Railway volume snapshots/backups
must not be treated as proven until a restore drill is run.

## 5. Scheduler and queue

The application schedules `products:expire-pasar` daily at 00:15
`Asia/Jakarta`. Create a Railway cron service from the same repository with:

```text
Start command: php artisan products:expire-pasar
Cron (UTC):    15 17 * * *
```

The command exits after completion, as Railway cron requires. It uses only the
database and does not need the upload volume. Railway cron schedules are UTC;
17:15 UTC corresponds to 00:15 Asia/Jakarta on the next calendar day.

`QUEUE_CONNECTION=database` remains configured, but the current application has
no `ShouldQueue` job or dispatched background workload. Do not provision a
continuous worker solely for an empty queue. Add a worker service only when an
actual queued job is introduced and tested.

## 6. OTP, recovery, and WhatsApp

Registration creates an unverified phone identity. No production OTP provider
is configured, and `PasswordRecoveryNotifier` intentionally resolves to
`DisabledPasswordRecoveryNotifier`. Staging must not fake verification through
a public route, log recovery codes, or bind a network provider silently.
Password recovery E2E is therefore unavailable through the staging UI;
use pre-created synthetic verified fixtures for other gated QA and keep the
recovery case blocked until a QA-safe notifier/operator mechanism is explicitly
authorized.

WhatsApp contact requires no callback or inbound provider. The application
normalizes the seller number, builds an outbound `wa.me` link, and records only
the allowed contact-click metadata. `APP_URL` must be the Railway HTTPS domain
so generated product links in the message are staging links. Verify that no
phone, message content, or private data enters application logs.

## 7. Deployment order

1. Create an isolated Railway project/environment named staging.
2. Add and pin Railway MySQL 8.4; keep it private.
3. Add the repository as a Railpack application service without deploying yet.
4. Attach one volume at `/app/storage`; keep a single web replica.
5. Add all variables above using reference variables and seal secrets.
6. Generate the Railway public domain and set `APP_URL` from its reference.
7. Review `railway.json`: pre-deploy `php artisan migrate --force`, `/up`
   healthcheck, 300-second timeout.
8. Deploy once; inspect build, migration, health, and application stderr logs.
9. Verify HTTPS cookies, generated URLs, database connectivity, and the storage
   symlink; upload synthetic public/private fixtures and redeploy once.
10. Add the UTC cron service and confirm one manual execution exits cleanly.
11. Create only synthetic QA accounts/fixtures; do not copy development or
    production PII.
12. Run the Phase 10 manual plan only after the staging smoke gate passes.

## 8. Rollback and redeploy

- Application rollback: redeploy the previous successful Railway image/commit.
- Database: migrations are forward-only during normal staging deploys. Never
  automatically run `migrate:rollback` when reverting application code. Add a
  reviewed forward compatibility migration when schema remediation is needed.
- Files: application rollback does not roll back the volume. Preserve media
  compatibility and take a volume/database backup before destructive changes.
- Configuration: retain the same `APP_KEY`; changing it invalidates encrypted
  sessions and encrypted application values.

## 9. Pre-QA staging smoke gate

- Railpack resolves PHP 8.4, GD/WebP, Node 24, npm 11, Composer dependencies,
  and Vite assets successfully.
- `/up` returns 2xx through the Railway HTTPS domain.
- `php artisan migrate:status` reports all migrations applied.
- Homepage, login, registration, catalogs, and one protected route render.
- Database session, cache, and rate limiter persist across requests.
- Product image is public; merchant/report evidence is never directly public.
- Product and evidence files survive a controlled redeploy.
- WhatsApp URL contains normalized destination and the staging product URL.
- Pasar expiry command runs once against staging fixtures and exits.
- `APP_DEBUG=false`; error responses expose no stack trace or credentials.

## 10. Known blockers

- A real staging deployment and volume persistence test have not been executed.
- Password recovery cannot complete through staging UI while the safe notifier
  remains disabled; no insecure bypass is authorized.
- Railway MySQL image/version, environment variables, domain, volume, and cron
  still require operator configuration in the Railway dashboard.
- Admin MFA, final legal policy copy, final OTP provider, monitoring, backup
  restore proof, operator/SLA, and production object storage remain public-release
  blockers outside this staging preparation.
