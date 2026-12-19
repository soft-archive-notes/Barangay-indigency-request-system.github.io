# Barangay Document Request System

A small PHP/MySQL portal for requesting barangay documents online. Residents submit a request and receive a reference number. Staff log in to review, approve or reject requests, print certificates, and update the office's public availability status.

Supported documents: Certificate of Indigency, Barangay Clearance, Certificate of Residency, Business Clearance, Good Moral Character, First-Time Jobseeker Certification, and Cedula Certification.

## Requirements

- PHP 8.1 or newer with PDO MySQL and mbstring
- MySQL or MariaDB
- HTTPS (required for secure session cookies and camera-based QR scanning)

## Setup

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

4. Upload the site over HTTPS. Keep `config/database.php`, `deploy.sh`, and the FTP password file out of version control and out of public backups.
5. Replace the sample officials and logo files in `staff/certificate.php` before using the system for real certificates.

## Deployment

`deploy.sh` mirrors the project to `REMOTE_DIR` using FTPS and verifies the server certificate. It excludes local credentials, backups, tests, and schema files. Adjust `FTP_HOST`, `FTP_USER`, and `REMOTE_DIR` with environment variables if needed; the password is read from `$HOME/.infinityfree_ftp_pass` or prompted.

The deploy script preserves `config/database.php` and the server-side certificate images `staff/seal.png` and `staff/bagong.png` because they are excluded from the mirror. Review a dry run first:

```bash
DRY_RUN=1 ./deploy.sh
```

## Security notes

- Change the database password after any exposure, and keep `config/database.php` at mode `600`.
- Root `.htaccess` redirects to HTTPS, blocks backup file extensions, and adds security headers.
- Login and submission rate limits trust proxy headers only from Cloudflare's published IP ranges or from proxies listed in the `RL_TRUSTED_PROXIES` environment variable (comma-separated IPs/CIDRs).
- Staff pages send `Cache-Control: no-store`.
- If you use another CDN or external script, update the Content-Security-Policy in `.htaccess` and add SRI attributes.

## Checks

Run the local checks before deploying:

```bash
./tests/run.sh
```

The script lints all PHP files, syntax-checks the vendored JavaScript when Node.js is available, and runs unit checks for rate-limit IP handling and office-status normalization.
