# Changelog

All notable changes to **SakuHR** are documented in this file.
Format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.0] - 2026-12-25

Initial public release of **SakuHR** Community Core (single-company, self-hosted mini HRIS under `AGPL-3.0-only`).

### Added
- **Foundation & Tooling:** Laravel 12 application skeleton (`config.platform.php: 8.2.0`), PHPStan Level 8, Pint, PHPUnit test suite, Docker Compose stack (`app`, `queue`, `scheduler`, `nginx`, `db`), GitHub Actions CI matrix (PHP 8.2 to 8.4 on MySQL 8.0 and PostgreSQL 16), plus `LICENSE` (AGPLv3), `TRADEMARK.md`, `CLA.md`, and `SECURITY.md`.
- **Extension Architecture:** 8 container-bound contracts (`app/Contracts/`), `SakuHr` model boot hooks and Livewire overrides, `NavigationRegistry`, `NavigationTree`, `ExtensionSlots`, default implementations, and 7 domain events (`app/Events/`).
- **Database Schema & Models:** 16 single-company tables with explicit named unique indexes, HMAC-SHA256 blind-index hashing (`BlindIndex::hash()`), encrypted employee PII (`nik` and bank fields), factories, and idempotent `DatabaseSeeder`.
- **Auth & Authorization:** Login rate limiting (5/min), inactive-account blocking (`Auth::attemptWhen()` and `EnsureUserIsActive` middleware across web, Livewire, and API), role policies (`admin`, `manager`, `employee`), and fail-closed `DefaultVisibilityScope`.
- **Organization & Employees:** Single-company settings, work schedules, holidays, departments (cycle-guarded), job positions, employee directory with PII visibility isolation, and private document downloads with MIME-derived extensions and `nosniff` headers.
- **Attendance:** GPS and selfie check-in/out with configurable `flag` or `strict` location policy, UTC timestamp persistence, scheduled `attendance:close-day` cutoff command (`23:55` in company timezone), authorized photo serving, and streaming CSV/XLSX exports via OpenSpout with formula neutralization.
- **Leave Management:** Leave types, working-day and cross-year balance calculation with holiday exclusion, deadlock-free transactional submission/approval/rejection, 1-level manager approval with active admin fallback, refund on admin cancel, and authorized leave attachments.
- **Payroll & Payslips:** Integer minor-unit `Money` helper, `FlatPayrollCalculator` (with cross-period working-day unpaid-leave overlap reporting), salary component assignment, manual draft adjustments, immutable finalized payroll snapshots, and private DomPDF payslip generation (`isRemoteEnabled`, `isPhpEnabled`, and `isJavascriptEnabled` disabled).
- **Read-Only REST API v1:** Sanctum-authenticated endpoints at `/api/v1/me`, `/api/v1/employees`, `/api/v1/attendances`, and `/api/v1/leave-requests` (60/min rate limit, role-scoped visibility, active-user enforcement) plus a personal access token UI.
- **Workspace UI & Branding:** Custom `daisyUI v5` (`sakuhr` MIT theme) with Slate & Forest Teal palette, self-hosted `Plus Jakarta Sans`, light 3-level navigation (icon rail, collapsible sub-sidebar, nested dropdowns), `Ctrl+K` quick jump, native `<dialog>` mobile drawer, fluid full-width workspace, split-panel login page with custom HR duo illustration, original pocket-HR SVG logo/favicon, and `Powered by Softmedia Labs` attribution.

### Security
- Enforced `EnsureUserIsActive` persistently on authenticated web routes, Livewire updates, and Sanctum API routes.
- Hardened document, selfie, and leave attachment handling with MIME-derived extension allowlists, sanitized filenames, `Cache-Control: private, no-store`, and `X-Content-Type-Options: nosniff`.
- Disabled DomPDF remote, PHP, and JavaScript execution for payslip rendering.
- Documented reachable vs. unreachable advisory scope for `openspout/openspout` in [`SECURITY.md`](SECURITY.md).
