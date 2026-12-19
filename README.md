# Barangay Document Request System

A small PHP/MySQL portal for requesting barangay documents online. Residents submit a request, receive a reference number and QR claim stub, and can check the request's status online. Staff log in to review, approve or reject requests, print certificates, and update the office's public availability status.

Supported documents: Certificate of Indigency, Barangay Clearance, Certificate of Residency, Business Clearance, Good Moral Character, First-Time Jobseeker Certification, and Cedula Certification.

## Features

- Public request form with client and server validation, unique reference numbers, QR codes, and rate limiting.
- Public **Track a Request** page (`track.php`) using reference number + last name. It shows only document type, status, dates, and staff remarks.
- Live office availability (`open`, `limited`, `closed`) updated by staff and shown on the public pages.
- Staff login with per-username and per-IP rate limits, session hardening, idle and absolute timeouts, plus a **My Account** page for changing your own password.
- Admin page for adding staff, resetting temporary passwords, disabling/enabling accounts, and changing roles. The last active admin cannot be disabled or demoted.
- Staff dashboard with filters, pagination, lookup by typed reference or QR scan, approve/reject with an optional remark for the resident, and certificate printing.
- Admin-only activity log page with filters, pagination, and CSV export. Admin-only request CSV export from the dashboard.
- Barangay Settings page (admin) for barangay details, officials, and the `SAMPLE - NOT VALID` watermark. Certificates read these settings and include the request reference number.
- Security headers, forced HTTPS on production, deny rules for config/backups, PDO prepared statements, output escaping, CSRF tokens, and session revocation after password/account changes.

## Requirements

- PHP 8.1 or newer with PDO MySQL and mbstring
- MySQL or MariaDB
- HTTPS (required for secure session cookies and camera-based QR scanning)

## Setup (fresh install)

1. Create a MySQL database and import `schema.sql`.
2. Copy `config/database.example.php` to `config/database.php` and fill in the host, database name, username, and password.
3. Create the first admin account. Generate a password hash, then insert the row through your database manager:

   ```bash
   php -r 'echo password_hash("choose-a-strong-password", PASSWORD_DEFAULT), PHP_EOL;'
   ```

   ```sql
   INSERT INTO staff (username, password_hash, role)
   VALUES ('admin', '<paste-the-hash-here>', 'admin');
   ```

   The default row is active and does not force a password change. After logging in, change the password from **My Account**.

4. Upload the site over HTTPS. Keep `config/database.php`, `deploy.sh`, and the FTP password file out of version control and out of public backups.
5. In **Staff & Settings → Barangay Settings**, replace the sample officials and barangay details. Replace the logo files `staff/seal.png` and `staff/bagong.png` through File Manager or the deploy process. Keep the `SAMPLE - NOT VALID` watermark until the barangay officially authorizes live certificates.

## Upgrading an existing installation

The new code is written to keep working on the old schema where possible, but full features need the database changes. See **[docs/MIGRATION.md](docs/MIGRATION.md)** for the one-time SQL migration, backup steps, and post-migration checks. Run the migration **before** deploying the new files to the live site, and back up the database first.

## Deployment

`deploy.sh` mirrors the project to `REMOTE_DIR` using FTPS and verifies the server certificate. It excludes local credentials, backups, tests, docs, and schema files. Adjust `FTP_HOST`, `FTP_USER`, and `REMOTE_DIR` with environment variables if needed; the password is read from `$HOME/.infinityfree_ftp_pass` or prompted.

The deploy script preserves `config/database.php` and the server-side certificate images `staff/seal.png` and `staff/bagong.png` because they are excluded from the mirror. Review a dry run first:

```bash
DRY_RUN=1 ./deploy.sh
```

Manual zip deploys must not include a top-level `htdocs/` folder and must be extracted inside `htdocs`. See `docs/OPERATIONS.md`.

## Security notes

- Change the database and FTP passwords after any exposure, and keep `config/database.php` and `$HOME/.infinityfree_ftp_pass` at mode `600`.
- Root `.htaccess` redirects to HTTPS, blocks backup/Git file extensions, and adds security headers (CSP, HSTS, COOP, CORP, nosniff, frame options).
- Login and submission rate limits trust proxy headers only from Cloudflare's published IP ranges or from proxies listed in the `RL_TRUSTED_PROXIES` environment variable (comma-separated IPs/CIDRs).
- Passwords use `password_hash`/`password_verify`; new passwords must be at least 10 characters and at most 72 bytes. Unknown usernames are verified against a dummy hash to reduce timing differences.
- Changing a password, resetting a password, disabling an account, or changing a role increments `session_version`, so existing sessions are rejected on their next request. Role and active status are also re-read from the database on every staff page request.
- Staff pages send `Cache-Control: no-store`. The public tracking page is rate-limited and returns only minimal, non-sensitive fields.
- CSRF tokens are required on every state-changing POST. Do not add state-changing GET endpoints.
- If you use another CDN or external script, update the Content-Security-Policy in `.htaccess` and add SRI attributes. Prefer self-hosted files.

## Checks

Run the local checks before deploying:

```bash
./tests/run.sh
```

The script lints all PHP files, syntax-checks the vendored JavaScript when Node.js is available, and runs unit checks for rate-limit IP handling, office-status normalization, password policy, username validation, settings validation, and CSV formula-injection protection.

See **[docs/TEST_PLAN.md](docs/TEST_PLAN.md)** for the manual test cases to run on a staging/local database before going live. See **[docs/OPERATIONS.md](docs/OPERATIONS.md)** for backups, privacy, retention, and incident checklists.
