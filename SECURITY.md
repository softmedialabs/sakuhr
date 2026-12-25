# Security Policy

## Supported Versions

| Version | Supported |
|---|---|
| `1.0.x` | Yes |

## Reporting a Vulnerability

Please **do not** open a public GitHub issue for security vulnerabilities.

Instead, report vulnerabilities privately through **GitHub Security Advisories** on the `softmedialabs/sakuhr` repository (`Security` tab -> `Report a vulnerability`).

Please include:

- Affected version and deployment configuration (database engine, PHP version).
- Steps to reproduce or a minimal proof of concept.
- Potential impact (e.g., unauthorized access to PII, salary data, private storage files, or privilege escalation).

## Response Timeline

- Initial acknowledgement within **3 business days**.
- Severity assessment and fix plan communicated once confirmed.
- Coordinated disclosure after a patched release is available.

## Security Posture Notes

- Sensitive PII (`nik` and bank fields) is encrypted at rest using Laravel's `encrypted` cast with an HMAC-SHA256 blind index (`nik_hash`) for uniqueness.
- Deactivated users are blocked across API (`403`), web sessions, and Livewire update requests via `EnsureUserIsActive` (registered as persistent Livewire middleware).
- Selfies, employee documents, leave attachments, and payslip PDFs are stored on private storage (`local` disk by default, or private S3-compatible bucket) and served only through authorized routes with `X-Content-Type-Options: nosniff` and `Cache-Control: private, no-store`.
- DomPDF payslip rendering disables remote assets, embedded PHP, and JavaScript (`isRemoteEnabled`, `isPhpEnabled`, and `isJavascriptEnabled` set to `false`).
- Always set a strong `APP_KEY` (and optionally a dedicated `SAKUHR_BLIND_INDEX_KEY`) and disable `APP_DEBUG` in production.

## Dependency Advisory Notes

- `openspout/openspout` `v4.28.5` is affected by `GHSA-84qc-g7hh-cwgg` (memory exhaustion in ODS and XLSX **readers**). SakuHR imports only OpenSpout **writer** classes (`CSV\Writer` and `XLSX\Writer`) and does not invoke readers, so this advisory is not reachable in v1.0.x.
