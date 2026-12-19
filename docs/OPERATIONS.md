# Operations, Backup, Privacy, and Security Checklist

## Backups

- **When:** before every database migration or deploy, after any schema or bulk data change, and at least weekly during active use.
- **What:** MySQL database export (SQL) and, less often, a copy of the current application files (excluding secrets if stored in a shared location).
- **Where:** outside `htdocs` and not publicly reachable. Keep local backups encrypted or access-controlled. Do not commit database dumps, `.env`, FTP passwords, or `config/database.php`.
- **Restore test:** periodically import a backup into a test database and confirm staff/login/requests load. An untested backup is not a verified backup.
- **Retention:** decide with the barangay how long request records and activity logs are kept. Personal data in backups follows the same retention and access rules as live data. Delete expired exports/backups securely.

## Deployment checklist

1. Run `./tests/run.sh` locally; all checks pass.
2. If schema changed, take a database backup and apply migration SQL (see `MIGRATION.md`).
3. Build a clean zip with no secrets/tests/docs/backups and no top-level `htdocs/` folder:
   ```bash
   rm -f ~/storage/shared/Download/barangay-deploy.zip
   zip -rq ~/storage/shared/Download/barangay-deploy.zip . \
     -x '.git/*' '.gitignore' 'deploy.sh' 'config/database.php' 'tests/*' 'docs/*' \
        'README.md' 'CHANGELOG.md' '.github/*' \
        '*.bak' '*.save' '*.sql' '*.zip' '*.log' 'error_log' \
        'staff/seal.png' 'staff/bagong.png'
   unzip -l ~/storage/shared/Download/barangay-deploy.zip
   ```
   `schema.sql` is intentionally excluded from uploads; keep it in the repository as the schema source and apply migrations through phpMyAdmin. Do not include `config/database.php`, `deploy.sh`, `tests/`, `docs/`, or backups.
4. Upload/extract inside `htdocs` (not the account root and not nested).
5. Verify server files: `.htaccess` (hidden files visible), `index.html`, `track.php`, `api/`, `assets/`, `config/.htaccess`, `config/office.php`, `config/ratelimit.php`, `config/accounts.php`, `config/schema.php`, `config/settings.php`, `config/export.php`, `config/database.php` (kept), `staff/seal.png` and `staff/bagong.png` (kept).
6. Delete the zip from the server.
7. Test live in incognito over HTTPS: public status, submit request, tracking page, staff login, office status update, QR lookup, approve with remark, certificate print (settings + watermark + reference), admin add/reset/disable/role, logs filter/export, CSV export, logout, timeout.
8. Confirm sensitive URLs return 403 (`/config/database.php`, `/.git/config`, `*.sql`), and response headers include CSP, HSTS, nosniff, frame options, COOP/CORP.
9. Commit and push local changes with a clear message; keep the working tree clean.

## Credentials and incident response

- Rotate the InfinityFree FTP password if it appears in terminal output, screenshots, chat, or logs. Update `~/.infinityfree_ftp_pass` (`chmod 600`) and test.
- Rotate the database password if exposed; update `config/database.php` on the server and locally; never print it.
- If a staff account is suspected compromised: log in as admin, **Disable** the account (ends sessions), reset the password if needed, review **Activity Log**, and check recent request/certificate/settings changes.
- If a device/session is lost: change your own password in **My Account**; `session_version` invalidates other sessions for that account. Log out on shared devices.
- Never paste secrets into docs, Git, chat, or screenshots. Do not commit `config/database.php`.

## Data privacy (RA 10173 / Data Privacy Act)

- **Collect only what is needed:** name, sex, birthdate, address, document type, purpose, details, status, remarks, processed-by/at. Avoid adding ID numbers/photos unless officially required and approved.
- **Access:** authenticated staff/admin only for personal data; public tracking requires reference + last name and returns only document type, status, dates, and remarks. QR contains the reference number only.
- **Logging:** logs contain staff username, action, optional request reference, and timestamp. Do not log passwords, hashes, full session IDs, or unnecessary personal data. Failed-login logs include the attempted username (admin-visible only) and no password.
- **Exports:** request and log CSV exports are admin-only, formula-injection safe, and can contain personal data. Store securely, limit access, and delete when no longer needed. The UI warns before export.
- **Retention:** set a retention schedule for requests, logs, rate-limit rows, exports, and backups. Rate-limit rows older than one day are removed probabilistically; logs/requests are retained until manually purged or archived according to barangay policy.
- **Privacy notice:** publish/display a privacy notice explaining what is collected, why, who can access it, retention, and how to contact the barangay for data-subject requests.
- **Breach handling:** follow barangay and NPC procedures; preserve audit logs; notify affected individuals and the NPC when required.
- **Synthetic data:** use fake names/birthdates in screenshots, demos, testing, and capstone documentation. Test against a local/test database where possible.

## Security model summary

- Prepared statements for all database values; dynamic SQL fragments are fixed strings or cast integers.
- Output escaped with `h()`/`track_h()`; JS uses `textContent` except a sanitized server message; CSP restricts sources.
- CSRF token on every state-changing POST, checked with `hash_equals`; cookies `HttpOnly`, `Secure` under HTTPS, `SameSite=Lax`; session ID regenerated on login and password change.
- Session checks: strict mode, cookie-only, 30-minute idle timeout, 12-hour absolute timeout, account status and session version re-checked on every protected request.
- Passwords: bcrypt via `password_hash`, dummy verification for unknown users, rehash-on-login, strong minimum length, rate-limited login/password-change/tracking/submission.
- Account safety: last active admin cannot be disabled or demoted; admin cannot disable/reset self from admin page; admin add/reset forces password change.
- Headers: HTTPS redirect, HSTS, CSP, nosniff, frame options, referrer policy, permissions policy, COOP/CORP.
- Rate limiting fails open if the database/storage fails (availability over strict blocking) while errors are logged; office status API fails to "Unavailable" rather than falsely "Open".
- Sample certificate content and watermark remain until barangay authorization; settings/admin controls let officials update details without code edits.

## Known limitations / next work

- No email/SMS notifications; no public file uploads; no online payments; responsive web only.
- Certificate PDF snapshots/registry are not stored; printing is browser print. Reference number is printed on the certificate body.
- No automated MySQL integration tests in this repository; unit checks cover pure helpers and live/staging manual tests cover database flows.
- Inline JS/CSS requires `'unsafe-inline'` in CSP; externalizing scripts/styles and tightening CSP to nonces/hashes is future hardening.
- Document type/purpose/age lists are duplicated between `index.html`, `api/submit-request.php`, dashboard labels, and certificate wording; keep them in sync or refactor to a shared config in a future release.
- Session revocation via `session_version` invalidates other sessions on password/role/status changes; there is no per-device session list.
- Tracking page has no "claim stub reprint"; residents should save the reference/QR from submission.
