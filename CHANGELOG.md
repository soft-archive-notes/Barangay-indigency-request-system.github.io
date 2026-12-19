# Changelog

## Unreleased — account lifecycle, tracking, settings, and exports

### Added
- `staff/account.php`: logged-in staff can change their own password (current password + confirmation required). Policy: 10–72 bytes, not username, not common/repeated; rate-limited.
- Admin account actions on `staff/admin.php`: reset password (forces change at next login), disable/enable account, change role. Safeguards: no self-disable, no self-reset from admin page, last active admin cannot be disabled or demoted.
- Staff schema fields: `status`, `session_version`, `must_change_password`, `last_login_at`, `password_changed_at`.
- Per-request account validation in `staff/auth.php`: active status, `session_version`, current role, and forced password change are checked from the database on every staff page.
- Absolute session timeout (12 hours) in addition to 30-minute idle timeout. Logout and timeout now clear the session cookie with matching attributes.
- Authentication audit entries in `logs`: login success/failure/blocked/denied, logout, session expired/ended, password changed/reset, staff added/disabled/enabled/role changed.
- Login hardening: dummy hash verification for unknown usernames, `password_needs_rehash` upgrade, `last_login_at` update, fresh CSRF token after login.
- Public `track.php`: reference number + last name lookup, rate-limited per IP, shows minimal fields (document type, status, dates, staff remarks) and current office status.
- Staff remarks and processed-by/at fields on approve/reject in `staff/dashboard.php`; remarks are shown on the request card and public tracking page.
- Request filters preserved across approve/reject redirects; CSV export link for admins.
- Admin `staff/logs.php`: filter by username, action, request number, and date range; pagination; CSV export (max 5000 rows).
- Admin request CSV export in `staff/dashboard.php` (filtered by status/type, max 5000 rows, formula-injection safe).
- `config/schema.php`, `config/accounts.php`, `config/settings.php`, `config/export.php` helper modules.
- Admin `staff/settings.php`: edit barangay name/city/address/contacts/motto, officials, council members, and watermark toggle (default on; disabling requires explicit confirmation).
- `barangay_settings` table (auto-created if absent; also in `schema.sql`).
- Certificate now reads settings, prints the request reference number, and conditionally shows the `SAMPLE - NOT VALID` watermark.
- Public form links to Track Request and shows a tracking hint after successful submission.
- Extra security headers: `Cross-Origin-Opener-Policy`, `Cross-Origin-Resource-Policy`, `X-Permitted-Cross-Domain-Policies`.
- Unit checks for password policy, username rules, settings validation/watermark confirmation, and CSV formula safety.
- Documentation: `docs/MIGRATION.md`, `docs/OPERATIONS.md`, `docs/TEST_PLAN.md`.

### Changed
- `staff/login.php` uses a generic error message for disabled accounts and rate-limited/failed attempts; rehashes passwords when PHP's default algorithm changes.
- `staff/auth.php` `log_action()` now accepts an explicit actor/staff id for pre-login events and truncates long actions/references.
- `staff/certificate.php` uses settings with defaults matching the previous sample certificate so existing installs still render.
- `deploy.sh` excludes `docs/`, `.github/`, and `CHANGELOG.md` from uploads/deletes.

### Security notes
- New code tolerates the old schema where practical, but status/role revocation and forced password change need the new columns. Apply `docs/MIGRATION.md` before using those features in production.
- No live deployment was performed as part of this change set; it is committed locally and requires migration, backup, clean zip upload, and live verification.

## f039ebc — Hardening and fixes
- Hardened security headers/HTTPS, fixed office status handling, added schema and tests. See earlier session logs.
