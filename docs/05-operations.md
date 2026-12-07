# 5. Operations: Backup, Restore, Troubleshooting, Security

## 5.1 Backups
- **Automatic:** every night at 01:30 (scheduler) `stms:backup` writes to `storage/app/backups/`:
  - `stms-db-YYYY-MM-DD-HHMMSS.sql.gz`: full MySQL dump (pure PHP, works on shared hosting)
  - `stms-files-YYYY-MM-DD-HHMMSS.zip`: all attachments and FSRs (`storage/app/private`)
- Kept for *Settings → Keep backups (days)* (default 14), then deleted automatically.
- **Manual:** *Administration → Backups → Back up now*, or `php artisan stms:backup`.
- **Off-site copies are essential.** Download backups regularly or sync them with cPanel Backup, JetBackup or rclone. A server failure would otherwise lose the backups too.

## 5.2 Restore procedure
```bash
# 1. Put the application in maintenance mode
php artisan down
# 2. Restore the database (creates/overwrites all tables)
gunzip < storage/app/backups/stms-db-2026-12-05-013000.sql.gz | mysql -u stms_user -p stms
#    (cPanel: phpMyAdmin → select database → Import → choose the .sql.gz file)
# 3. Restore attachments
cd storage/app && unzip -o backups/stms-files-2026-12-05-013000.zip -d private
# 4. Clear caches and go live
cd ../.. && php artisan optimize:clear && php artisan up
```
Test a restore on a separate database at least once a quarter (acceptance criterion 30). Keep `.env` (especially `APP_KEY`) backed up separately and securely. Encrypted settings such as SMTP and WhatsApp secrets cannot be decrypted without the same `APP_KEY`.

## 5.3 Troubleshooting

| Symptom | Check |
|---|---|
| Escalations or reminders never happen | Cron not running. Run `php artisan schedule:list`, then `php artisan stms:monitor` manually; check the cron PHP path; check the branch has working days ticked; escalations are sent only during working hours |
| Emails not received | *Notification Log*: status and error. *Settings → Test SMTP*. Check SPF/DKIM and spam folders, and that the event isn't switched off in Settings |
| WhatsApp *failed* | Error text in the Notification Log. Common causes: token expired (use a permanent System User token), template not approved or wrong variable count, number not in E.164 (check country code), message outside the 24-hour window without a template |
| Engineer: "link invalid or expired" | The link was replaced (reassignment or FSR rejection), the ticket was closed, or it expired. Coordinator: *Regenerate / share secure link* |
| Engineer doesn't get OTP | Check the engineer's WhatsApp number and email in the Engineer Master and the Notification Log. Temporary fallback: an admin can switch off *Require OTP* in Settings (not recommended long-term) |
| FSR upload fails | File larger than *Max upload size* or PHP `upload_max_filesize`/`post_max_size`; only PDF, JPG and PNG are allowed |
| 500 error | `storage/logs/laravel-*.log`. Check permissions on `storage/` and `bootstrap/cache`, then run `php artisan optimize:clear` |
| 419 Page expired | Session expired or the clock is off. Log in again. If behind a proxy or Cloudflare, set `TRUSTED_PROXIES` |
| Wrong times | `APP_TIMEZONE=Asia/Kolkata` in `.env`, then run `php artisan config:cache` |
| Coordinator can't see a ticket | The user is not linked to that branch (*Branch → users with access*, or the user's branch access) |

## 5.4 Security summary
HTTPS · bcrypt password hashing · role-based permissions and branch-wise data scoping on every query and action · encrypted, HTTP-only sessions · CSRF on all forms (except the signed WhatsApp webhook) · Eloquent/PDO parameter binding (SQL injection) · Blade output escaping (XSS) · server-side validation · rate limits on login, the public form and engineer links · honeypot and time-trap on the public form · upload type and size checks, stored outside the web root and served only after an authorisation check · formula-injection protection in Excel/CSV exports · secrets (SMTP password, WhatsApp token) encrypted in the database · engineer links: random 48-character tokens stored as SHA-256, ticket and engineer specific, time-limited, revoked on reassignment or closure, plus an OTP to the engineer's own number · OTPs hashed and masked in logs · tickets are soft-deleted only and there is no delete action in the UI · audit log, login history and full ticket history.

## 5.5 Routine maintenance
- After updating code: `composer install --no-dev -o && php artisan migrate --force && php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache`
- Review *Notification Log* failures and *Audit Log* weekly.
- Keep PHP and the OS updated, and rotate the WhatsApp token if it is ever exposed.
- Data retention: the setting records the agreed retention period (default 8 years). Records are never purged automatically. Archive old data only after management approval.
