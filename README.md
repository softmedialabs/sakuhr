<p align="left">
  <img src="public/images/sakuhr-logo.svg" width="56" height="56" alt="SakuHR logo">
</p>

# SakuHR

Open-source, single-company self-hosted mini HRIS built with Laravel 12, Livewire 3, Tailwind CSS v4, and daisyUI v5 (`sakuhr` theme, MIT).

## Features

- **Modern Workspace UI:** Light 3-level navigation (icon rail, collapsible sub-sidebar, and nested dropdown menus), `Ctrl+K` quick page jump, responsive native `<dialog>` mobile drawer, self-hosted `Plus Jakarta Sans` typography, custom `daisyUI v5` theme (`sakuhr`), and a live company-timezone dashboard with a real 7-day attendance trend chart.
- **Organization & Employees:** Departments, job positions, single-company settings, encrypted PII (`nik` and bank account fields) with HMAC-SHA256 blind-index uniqueness (`nik_hash`), and private document storage served through authorized routes.
- **Attendance:** GPS and selfie check-in/out with configurable `flag` or `strict` location policy, daily cutoff command (`attendance:close-day`), and streaming CSV/XLSX attendance summary exports.
- **Leave Management:** Configurable leave types, working-day and cross-year balance calculation with holiday exclusion, and transactional 1-level manager approval or rejection.
- **Payroll:** Flat monthly payroll calculation, manual draft adjustments, immutable finalized payroll snapshots, and private PDF payslip generation via DomPDF.
- **Read-Only REST API v1:** Token-authenticated (`Laravel Sanctum`) read-only endpoints at `/api/v1/me`, `/api/v1/employees`, `/api/v1/attendances`, and `/api/v1/leave-requests` (60 requests/minute rate limit, role-scoped visibility, active-user enforcement) with a personal access token management UI.

## Requirements

- PHP `8.2+` (with `bcmath`, `gd`, `intl`, `mbstring`, `pcntl`, `zip`, and PDO drivers for your database)
- Composer `2+`
- Node.js `22+` (Node `24` also supported) and npm
- MySQL `8.0+` / MariaDB or PostgreSQL `16+` (SQLite is supported for local development and tests)

## Quick Start

### Docker Compose

1. Copy the environment file and set required secrets (`APP_KEY`, `DB_PASSWORD`, and `DB_ROOT_PASSWORD`):

```bash
cp .env.example .env
```

Generate an application key (using a local PHP runtime or an ephemeral container) and configure database credentials in `.env`:

```bash
php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
```

Set `APP_KEY`, `DB_PASSWORD`, and `DB_ROOT_PASSWORD` in `.env` (and optionally `APP_PORT`, which defaults to `8080`, `DB_DATABASE`, and `DB_USERNAME`).

2. Build and start the stack (`app`, `queue`, `scheduler`, `nginx`, and `db`):

```bash
docker compose up -d --build
```

3. Run migrations (add `--seed` only for demo or evaluation environments):

```bash
docker compose exec app php artisan migrate --force
docker compose exec app php artisan migrate --force --seed
```

4. Access the app at `http://localhost:8080` (or the `APP_PORT` you configured).

### Local / Bare-Metal (PHP-FPM + Nginx)

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
```

Run a queue worker (for example under Supervisor or systemd):

```bash
php artisan queue:work --sleep=3 --tries=3
```

Add the Laravel scheduler cron entry so `attendance:close-day` executes daily at `23:55` in the configured company timezone:

```cron
* * * * * php /path/to/sakuhr/artisan schedule:run >> /dev/null 2>&1
```

### Demo Seeded Credentials

When running with `--seed`, the following demo accounts are created (all with password `password`):

| Role | Email | Password |
|---|---|---|
| Admin | `admin@example.test` | `password` |
| Manager | `manager@example.test` | `password` |
| Employee | `employee@example.test` | `password` |

Skip `--seed` in production, or change all seeded passwords and disable `APP_DEBUG` immediately before exposing the instance.

## Configuration Flags

| Environment Variable | Default | Description |
|---|---|---|
| `FILESYSTEM_DISK` | `local` | Private disk used for selfies, employee documents, leave attachments, and payslip PDFs. Use a private S3-compatible bucket for multi-node deployments. |
| `QUEUE_CONNECTION` | `database` | Queue driver used by background jobs (`database`, `redis`, or `sync`). Run `php artisan queue:work` when not using `sync`. |
| `SAKUHR_BLIND_INDEX_KEY` | *(falls back to `APP_KEY`)* | Optional dedicated HMAC-SHA256 secret for deterministic PII blind indexes (`employees.nik_hash`). Changing it requires recomputing stored hashes. |
| `SAKUHR_HIDE_ENTERPRISE_HINTS` | `false` | Set to `true` to hide the optional contextual note on the About page. |

## Testing & Quality Gates

```bash
php artisan test
./vendor/bin/phpstan analyse
./vendor/bin/pint --test
npm run build
```

You can also run the daily attendance cutoff command manually for a specific date:

```bash
php artisan attendance:close-day --date=2026-12-25
```

## Extension Points

SakuHR provides container-bound contracts, registries, domain events, and explicit unique index names for external packages and integrators.

### Contracts (`app/Contracts/`)

| Contract | Default Binding | Purpose |
|---|---|---|
| `VisibilityScopeContract` | `DefaultVisibilityScope` | Applies role-based query scoping for resources |
| `BrandingResolverContract` | `DefaultBrandingResolver` | Resolves app name, attribution HTML, and logo URL |
| `AuditRecorderContract` | `NoopAuditRecorder` | Records domain audit events for model subjects |
| `ApprovalResolverContract` | `SingleLevelApprovalResolver` | Resolves the approver for an employee's leave request |
| `PayrollCalculatorContract` | `FlatPayrollCalculator` | Calculates payroll summary figures for an employee and period |
| `PayrollExporterContract` | `BasicPayrollExporter` | Streams attendance summary exports |
| `PermissionGateContract` | `RolePermissionGate` | Evaluates role membership and authorization abilities |
| `AttendanceScheduleResolverContract` | `SingleScheduleResolver` | Evaluates clock-in status against work schedules |

### Registries & Hooks (`app/Support/Extensions/`)

| Class | Purpose |
|---|---|
| `SakuHr` | Exact-class model boot hooks (`bootingModel`, `applyModelHooks`) and Livewire component overrides (`overrideLivewire`, `resolveLivewire`) |
| `NavigationRegistry` | Registers and sorts navigation items and nested `children` (up to 3 levels) by group and key (`register`, `all`) |
| `NavigationTree` | Resolves permission-filtered navigation trees, active parent/child states, and searchable leaf items (`resolve`) |
| `ExtensionSlots` | Registers and renders prioritized Blade view extension callbacks (`register`, `render`) |

### Domain Events (`app/Events/`)

| Event | Trigger |
|---|---|
| `EmployeeCreated` | A new employee record is created |
| `AttendanceRecorded` | A clock-in or clock-out attendance action is recorded |
| `LeaveSubmitted` | A leave request is submitted |
| `LeaveApproved` | A leave request is approved |
| `LeaveRejected` | A leave request is rejected |
| `PayrollDrafted` | A payroll period draft is generated |
| `PayrollFinalized` | A payroll period snapshot is finalized |

### Explicit Unique Index Names

External migrations targeting MySQL and PostgreSQL can safely reference these named unique constraints:

| Table | Columns | Index Name |
|---|---|---|
| `users` | `email` | `users_email_unique` |
| `departments` | `code` | `departments_code_unique` |
| `job_positions` | `code` | `job_positions_code_unique` |
| `employees` | `employee_code` | `employees_employee_code_unique` |
| `employees` | `email` | `employees_email_unique` |
| `employees` | `nik_hash` | `employees_nik_hash_unique` |
| `holidays` | `date` | `holidays_date_unique` |
| `attendances` | `employee_id`, `date` | `attendances_employee_date_unique` |
| `leave_types` | `code` | `leave_types_code_unique` |
| `leave_balances` | `employee_id`, `leave_type_id`, `year` | `leave_balances_employee_type_year_unique` |
| `salary_components` | `code` | `salary_components_code_unique` |
| `employee_salary_components` | `employee_id`, `salary_component_id` | `emp_salary_components_unique` |
| `payroll_periods` | `year`, `month` | `payroll_periods_year_month_unique` |
| `payslips` | `payroll_period_id`, `employee_id` | `payslips_period_employee_unique` |

## Licensing, Trademark & Security

- **License:** SakuHR is licensed under the GNU Affero General Public License v3.0 (`AGPL-3.0-only`). See [`LICENSE`](LICENSE).
- **Trademark & Attribution:** See [`TRADEMARK.md`](TRADEMARK.md). Deployments must preserve the `Powered by Softmedia Labs` attribution notice.
- **Contributions:** External contributions are governed by [`CLA.md`](CLA.md).
- **Security:** Report vulnerabilities privately following [`SECURITY.md`](SECURITY.md).

A separate commercial Enterprise license (without AGPLv3 copyleft obligations) is available directly from Softmedia Labs.
