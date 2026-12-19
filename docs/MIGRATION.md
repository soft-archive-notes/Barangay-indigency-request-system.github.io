# Database Migration Guide

These changes add account lifecycle fields, request remarks/processing metadata, and the barangay settings table used by the new features.

> **Back up the live database first.** In InfinityFree/phpMyAdmin, export the current database to a safe location outside `htdocs`. Do not place `.sql` files in the web root (the root `.htaccess` blocks them, but keep backups off the server anyway).

## 1. Preview current schema (optional)

```sql
DESCRIBE staff;
DESCRIBE requests;
SHOW TABLES LIKE 'barangay_settings';
```

## 2. Apply the migration

Run these statements once through phpMyAdmin's SQL tab (or your MySQL client). They are additive and safe for existing rows.

```sql
ALTER TABLE staff
  ADD COLUMN status ENUM('active', 'disabled') NOT NULL DEFAULT 'active',
  ADD COLUMN session_version INT UNSIGNED NOT NULL DEFAULT 1,
  ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN last_login_at DATETIME DEFAULT NULL,
  ADD COLUMN password_changed_at DATETIME DEFAULT NULL;

ALTER TABLE requests
  ADD COLUMN remarks VARCHAR(255) NOT NULL DEFAULT '',
  ADD COLUMN processed_by VARCHAR(50) NOT NULL DEFAULT '',
  ADD COLUMN processed_at DATETIME DEFAULT NULL;

CREATE TABLE IF NOT EXISTS barangay_settings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(60) NOT NULL,
  setting_value TEXT NOT NULL,
  updated_by VARCHAR(50) NOT NULL DEFAULT '',
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_settings_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

If a column already exists, MySQL reports `Duplicate column name` and applies none of that statement. Check which columns exist (step 1), remove only those clauses from your SQL, and run the remaining clauses; never drop columns or tables to force the migration.

`barangay_settings` is also created automatically the first time settings are loaded, but creating it here keeps the schema explicit.

## 3. Verify

```sql
DESCRIBE staff;
DESCRIBE requests;
DESCRIBE barangay_settings;
SELECT id, username, role, status, session_version, must_change_password FROM staff;
```

All existing staff should show `status = 'active'`, `session_version = 1`, `must_change_password = 0`. Existing requests should show empty remarks/processed fields.

## 4. Deploy order

1. Put the site in a low-traffic window.
2. Back up the database.
3. Run the SQL above.
4. Upload the new files using a clean zip (no top-level `htdocs/` folder, no `.sql`, no `tests/`, no `docs/`, no `README.md`, no `CHANGELOG.md`, no `deploy.sh`, no `config/database.php`). Extract **inside** `htdocs`.
5. Confirm `config/database.php`, `staff/seal.png`, and `staff/bagong.png` are still present on the server.
6. Confirm `.htaccess` includes the new security headers and `config/.htaccess` is present.
7. Log in as staff/admin through HTTPS and run the checks in `docs/TEST_PLAN.md`.
8. Remove the uploaded zip from the server.

The code can run briefly on the old schema (settings auto-create; remarks fall back to old behavior; account status/role actions that need new columns show a migration message), but existing sessions will not be revocable and forced password change will not work until the migration is applied.

## 5. Rollback notes

- Code rollback: re-upload the previous zip/revision while keeping the new columns. The old code ignores extra columns and tables, so a schema rollback is usually unnecessary.
- If you must remove columns/tables, restore from the database backup instead of dropping columns manually. Do not drop columns while the new code is active.
- If a deployment is wrong (for example a nested `htdocs/htdocs` folder), do not delete the outer `htdocs` tree blindly. Remove only the wrongly extracted folder and re-extract a verified clean zip directly inside `htdocs`.

## 6. Password policy for new/reset passwords

- Minimum 10 characters, maximum 72 bytes (bcrypt limit).
- Cannot match the username, be only spaces, be a single repeated character, or be on a short common-password list.
- Staff added by an admin and accounts whose password is reset by an admin must change the temporary password at next login.
- Existing passwords continue to work; they are rehashed automatically on successful login if PHP's default algorithm changes.
