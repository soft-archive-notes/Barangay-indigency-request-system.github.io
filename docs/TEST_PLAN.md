# Test Plan — Account Lifecycle, Tracking, Settings, and Exports

Run on a local/staging database with synthetic data first, never with real resident data. Record results and screenshots in the session log.

## Automated checks (local)

```bash
./tests/run.sh
```

Expected: PHP lint passes for every PHP file, Node syntax checks pass for vendored JS, and all unit checks pass (rate limiting/IP trust, office status, password policy, username validation, settings validation/watermark, CSV formula protection).

## Manual regression — existing flows

| # | Test | Steps | Expected |
|---|---|---|---|
| 1 | Public office status | Open public page over HTTPS | Status pill/banner match latest staff setting; note shown |
| 2 | Status API failure | Block `api/office-status.php` or go offline, click Refresh | Shows "Unavailable" and call-the-office note, not "Open" |
| 3 | Submit validation | Submit empty/invalid form; underage; business without details; Other without details | Client alert; server returns 422 if bypassed |
| 4 | Submit success | Complete valid request | Reference `IND-YYYYMMDD-XXXXXX`, QR shown, row `pending` in DB |
| 5 | Submit rate limit | More than 8 POSTs same IP in 10 minutes | 429 "Too many requests..." |
| 6 | Login fail/lockout | Wrong password 5+ times | Generic error; then 15-minute block message |
| 7 | CSRF | POST without/with wrong token on login/dashboard/admin/settings/account | HTTP 403 "Invalid session token..." |
| 8 | Auth guard | Open dashboard/certificate/admin/logs/settings without login | Redirect to staff login |
| 9 | QR lookup | Scan claim QR over HTTPS with camera permission | Opens matching request |
| 10 | Certificate | Open approved request certificate | Correct title/wording, logos, sample watermark, reference line |
| 11 | Certificate guard | Open certificate for pending/rejected id | 404 "Only approved requests can be printed." |
| 12 | Idle timeout | Wait 30+ minutes then open dashboard | Redirect login with expired message |
| 13 | XSS | Submit name/remarks containing `<script>` | Shown as escaped text everywhere (dashboard, tracking, certificate, logs) |
| 14 | Logout | Click Log out | Session ended; protected pages redirect to login |

## New checks — account lifecycle

| # | Test | Steps | Expected |
|---|---|---|---|
| 15 | Change own password | My Account → wrong current password | Error; attempt counted; no change |
| 16 | Password policy | Try short (<10), username-equal, repeated, too-long (>72 bytes), mismatch | Rejected with specific error |
| 17 | Change own password success | Correct current + valid new + confirm | Success message; old password fails; new password logs in; log `changed own password` |
| 18 | Other sessions revoked | Log in same account in two browsers; change password in one | Other browser is redirected to login on next request (`?revoked=1`) |
| 19 | Add staff | Admin adds new username + temporary password | Account appears active `staff`; first login redirects to My Account?force=1; change required before dashboard |
| 20 | Admin reset password | Admin resets another staff password | Success; target's existing session ends; old password fails; temp password logs in and forces change; log `reset password for ...` |
| 21 | Self-reset blocked | Admin tries reset/disable on own row | Reset button absent; disable disabled; crafted POST rejected with message |
| 22 | Disable account | Admin disables a staff account | Target session ends on next request; login rejected with generic error; log `disabled staff ...` |
| 23 | Enable account | Admin enables the account | Login works again; log `enabled staff ...` |
| 24 | Role promote | Admin promotes staff to admin | Target's existing session ends; next login has admin menu/access; log `changed role ... to admin` |
| 25 | Last admin guard | With only one active admin, attempt to demote/disable | Rejected "At least one active admin account must remain." |
| 26 | Self-demotion with backup admin | With two active admins, admin demotes self | Redirects to dashboard as staff; admin pages return 403; role refreshed |
| 27 | Absolute timeout | Session older than 12 hours | Redirect to login with expired message even if active |
| 28 | Login audit | View Activity Log after login/failure/logout/timeout | Events recorded; no passwords/hashes/session IDs shown |

## New checks — tracking and remarks

| # | Test | Steps | Expected |
|---|---|---|---|
| 29 | Track valid | POST `track.php` with exact reference + last name (any case) | Shows document type, status, dates, remarks; no address/birthdate/full name |
| 30 | Track wrong surname | Correct reference + wrong last name | Same generic "No matching request found..." as wrong reference |
| 31 | Track invalid format | Bad reference format / empty surname | Validation message; no lookup query exposed |
| 32 | Track rate limit | More than 10 lookups same IP in 10 minutes | Limit message; wait and retry works |
| 33 | Track headers | Inspect response | `Cache-Control: no-store`; no reference/surname in URL after POST (form posts to `track.php`) |
| 34 | Approve with remark | Dashboard lookup pending → enter remark → Approve | Status approved; processed_by/at set; remark shown on card and tracking page; log `approved` + ref |
| 35 | Reject with remark | Enter rejection reason → Reject | Status rejected; remark shown on card/tracking; cannot be approved later |
| 36 | Re-decide blocked | Craft POST approve for already rejected id | No status change; no duplicate log |
| 37 | Remark length | Submit >255 characters | Rejected with error; status unchanged |
| 38 | Remarks XSS | Remark contains HTML/script | Escaped on dashboard and tracking |

## New checks — settings and certificates

| # | Test | Steps | Expected |
|---|---|---|---|
| 39 | Settings save | Admin updates barangay name/address/officials/contact and saves | Success; log `updated barangay settings`; values persist after reload |
| 40 | Certificate uses settings | Print certificate after changing settings | Header/address/contacts/motto/officials/body place reflect new values; reference printed |
| 41 | Watermark default | Fresh install, print certificate | `SAMPLE - NOT VALID` visible |
| 42 | Watermark guard | Uncheck watermark without confirmation checkbox | Validation error; watermark remains enabled |
| 43 | Watermark disable | Check watermark off + confirm checkbox, save, print | Watermark absent; log recorded; re-enable when testing/demo |
| 44 | Settings validation | Empty required fields; >20 council members; long names | Rejected with clear errors; nothing saved |
| 45 | Non-admin settings/logs | Staff opens `settings.php` or `logs.php` | HTTP 403 "Admins only." |

## New checks — logs and CSV exports

| # | Test | Steps | Expected |
|---|---|---|---|
| 46 | Logs filters | Filter by username, action text, request number, from/to dates | Correct subset; pagination count/page preserved |
| 47 | Logs clear filters | Click Clear filters | Returns to unfiltered first page |
| 48 | Logs CSV | Export filtered CSV | File downloads; headers correct; rows match filters; formula-leading cells prefixed with `'`; log entry `exported activity log (N rows)` |
| 49 | Requests CSV | Admin dashboard → Export CSV with status/type filter | File downloads with matching requests; all relevant columns; formula-safe cells; log `exported requests CSV (N rows)` |
| 50 | CSV access control | Staff tries `dashboard.php?export=csv` | HTTP 403 "Admins only." |
| 51 | CSV no-store | Inspect export response headers | `Cache-Control: no-store...`, `Content-Disposition: attachment`, `nosniff` |

## Security/header checks

| # | Check | Expected |
|---|---|---|
| 52 | `GET https://host/config/database.php` | 403/denied |
| 53 | `GET https://host/.git/config` | 403/denied |
| 54 | Response headers on public and staff pages | `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, `Permissions-Policy`, `Content-Security-Policy`, HSTS on HTTPS, COOP `same-origin`, CORP `same-origin`, `X-Permitted-Cross-Domain-Policies: none` |
| 55 | `HTTP` request to production host | 301 redirect to HTTPS (except localhost) |
| 56 | Camera/scanner | Works only over HTTPS with permission; manual entry still works if denied |
| 57 | Session cookie | `HttpOnly`, `Secure` over HTTPS, `SameSite=Lax`, no JS access |

## Sign-off

- Tester: ______________________  Date: ____________  Environment: local / staging / live
- Notes/issues: ________________________________________________________________
