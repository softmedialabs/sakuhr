<p align="left">
  <img src="public/images/sakuhr-logo.svg" width="56" height="56" alt="SakuHR logo">
</p>

# SakuHR

Open-source, single-company self-hosted mini HRIS built with Laravel 12, Livewire 3, Tailwind CSS v4, and daisyUI v5 (`sakuhr` theme, MIT).

## Features

- **Workspace UI:** 3-level light navigation (icon rail, sub-sidebar, nested dropdowns), `Ctrl+K` quick jump, fluid layout, mobile drawer, self-hosted `Plus Jakarta Sans`, and live company-timezone dashboard.
- **Organization & Employees:** Company settings, schedules, holidays, departments, job positions, encrypted PII with `nik_hash` blind index, and authorized private documents.
- **Attendance:** GPS/selfie check-in/out (`flag` or `strict` policy), `attendance:close-day` cutoff command, and streaming CSV/XLSX exports.
- **Leave Management:** Leave types, cross-year working-day balance calculation, and transactional 1-level approval.
- **Payroll:** Flat monthly payroll, draft adjustments, immutable finalized snapshots, and private DomPDF payslips.
- **REST API v1:** Sanctum read-only endpoints (`/api/v1/me`, `/employees`, `/attendances`, `/leave-requests`, 60 req/min) with token management UI.

## Requirements

- PHP `8.2+` (`bcmath`, `gd`, `intl`, `mbstring`, `pcntl`, `zip`, PDO)
- Composer `2+`, Node.js `22+` (or `24`) and npm
- MySQL `8.0+` / MariaDB or PostgreSQL `16+` (SQLite for dev/tests)

## Quick Start

### Docker Compose

```bash
cp .env.example .env
php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
# Set APP_KEY, DB_PASSWORD, and DB_ROOT_PASSWORD in .env

docker compose up -d --build
docker compose exec app php artisan migrate --force
# Add --seed for demo accounts only
```

Open `http://localhost:8080` (override with `APP_PORT`).

### Local / Bare-Metal

```bash
composer install && npm install && npm run build
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan queue:work --sleep=3 --tries=3
```

Add the scheduler cron entry for the daily `attendance:close-day` cutoff (`23:55` in company timezone):

```cron
* * * * * php /path/to/sakuhr/artisan schedule:run >> /dev/null 2>&1
```

### Demo Accounts (`--seed`)

| Role | Email | Password |
|---|---|---|
| Admin | `admin@example.test` | `password` |
| Manager | `manager@example.test` | `password` |
| Employee | `employee@example.test` | `password` |

Skip `--seed` in production, or change all passwords and disable `APP_DEBUG` before exposing the app.

## Configuration

| Variable | Default | Notes |
|---|---|---|
| `FILESYSTEM_DISK` | `local` | Private disk for uploads and PDFs (use private S3 for multi-node). |
| `QUEUE_CONNECTION` | `database` | Run `queue:work` when not using `sync`. |
| `SAKUHR_BLIND_INDEX_KEY` | `APP_KEY` | Optional dedicated HMAC key for `employees.nik_hash`. |
| `SAKUHR_HIDE_ENTERPRISE_HINTS` | `false` | Set `true` to hide the optional note on `/about`. |

## Testing & Quality

```bash
php artisan test
./vendor/bin/phpstan analyse
./vendor/bin/pint --test
npm run build
```

## Extension Points

SakuHR exposes container-bound contracts (`app/Contracts/`), registries and view slots (`app/Support/Extensions/`), domain events (`app/Events/`), and explicit named unique indexes (`database/migrations/`). Browse those directories directly for the full list of hooks and signatures.

## Changelog, License & Security

- **Changelog:** [`CHANGELOG.md`](CHANGELOG.md)
- **License:** `AGPL-3.0-only` ([`LICENSE`](LICENSE))
- **Trademark & Attribution:** Preserve `Powered by Softmedia Labs` ([`TRADEMARK.md`](TRADEMARK.md))
- **Contributions:** [`CLA.md`](CLA.md)
- **Security:** [`SECURITY.md`](SECURITY.md)

A separate commercial Enterprise license (without AGPLv3 copyleft obligations) is available directly from Softmedia Labs.
