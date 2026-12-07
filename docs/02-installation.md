# 2. Installation and Configuration Guide

## 2.1 Verify hosting compatibility first

Run these on the server (SSH or cPanel Terminal). Proceed only if every item is satisfied.

| Requirement | Check | Needed |
|---|---|---|
| PHP | `php -v` | **8.3 or higher** (8.2 also works for Laravel 11; the spec asks for 8.3+) |
| PHP extensions | `php -m` | bcmath, ctype, curl, dom, fileinfo, gd, json, mbstring, openssl, pdo_mysql, tokenizer, xml, zip, intl (recommended) |
| Composer | `composer -V` | 2.x. If missing, run `composer install` on another machine and upload the `vendor/` folder |
| MySQL / MariaDB | cPanel → MySQL Databases | MySQL 5.7.8+ / 8.x, or MariaDB 10.4+, utf8mb4 |
| Cron | cPanel → Cron Jobs | Ability to run a command **every minute** (some shared hosts limit to 5 or 15 minutes; escalation then runs at that interval) |
| Outbound HTTPS | `curl -I https://graph.facebook.com` | Needed for WhatsApp |
| Outbound SMTP | port 587 or 465 to your mail server | Needed for email |
| HTTPS | SSL certificate on the domain | Required (secure cookies, engineer links) |
| Document root | Ability to point a (sub)domain to the `public/` folder | Recommended. Otherwise see §2.4 |

Laravel 11 was chosen because it supports PHP 8.2 to 8.4 and runs on standard cPanel hosting. If the host only offers PHP 8.1, upgrade PHP first. Laravel 10 is end-of-life.

## 2.2 Linux server (VPS) installation

```bash
sudo mkdir -p /var/www/stms && cd /var/www/stms
# upload & extract the release zip here
composer install --no-dev --optimize-autoloader
cp .env.example .env
nano .env                        # APP_URL, DB_*, mail fallback
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
php artisan stms:create-admin
php artisan storage:link         # optional
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo chown -R www-data:www-data storage bootstrap/cache public/uploads
sudo chmod -R 775 storage bootstrap/cache
```

**Nginx** site (document root must be `public`):
```nginx
server {
    listen 443 ssl http2;
    server_name service.example.com;
    root /var/www/stms/public;
    index index.php;
    client_max_body_size 25M;
    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ { include snippets/fastcgi-php.conf; fastcgi_pass unix:/run/php/php8.3-fpm.sock; }
    location ~ /\.(?!well-known) { deny all; }
}
```
**Apache**: set `DocumentRoot /var/www/stms/public` and enable `mod_rewrite`. The bundled `public/.htaccess` handles routing.

Set PHP `upload_max_filesize = 20M` and `post_max_size = 25M` so they are at least the upload limit you configure in Settings.

## 2.3 MySQL configuration

```sql
CREATE DATABASE stms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'stms_user'@'localhost' IDENTIFIED BY 'a-strong-password';
GRANT ALL PRIVILEGES ON stms.* TO 'stms_user'@'localhost';
FLUSH PRIVILEGES;
```
On cPanel use *MySQL Databases*: create the database and user, then add the user to the database with ALL PRIVILEGES. cPanel prefixes names (e.g. `mspl_stms`), so use the full names in `.env`.

All timestamps are stored and shown in **Indian Standard Time** (`APP_TIMEZONE=Asia/Kolkata`).

## 2.4 cPanel deployment

1. Create a subdomain, e.g. `service.yourdomain.com`, and set its **Document Root** to `stms/public` (for example `/home/USER/stms/public`).
2. Upload the zip to `/home/USER/` with File Manager and extract it to `/home/USER/stms`.
3. In *Select PHP Version* / *MultiPHP Manager*, choose PHP 8.3 for the subdomain and enable the extensions listed in §2.1.
4. Open *Terminal* (or SSH) and run the commands in §2.2 from `/home/USER/stms`. If Composer is not available, run `composer install --no-dev` on a PC with PHP 8.3 and upload the resulting `vendor/` folder.
5. **If you cannot change the document root**, upload into the existing web root and rename `.htaccess.cpanel-root` to `.htaccess` in the application root. It routes all traffic into `public/` and blocks `.env`, `storage` and source folders.
6. Enable SSL (*SSL/TLS Status → Run AutoSSL*).

## 2.5 Cron job (mandatory)

Escalations, reminders, notification retries, Sales Team summaries and backups all run from **one** cron entry:

```
* * * * * cd /home/USER/stms && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
```
On cPanel: *Cron Jobs → Common settings: Once Per Minute*. Use the full PHP path, which you can find with `which php` or from your host (e.g. `/opt/cpanel/ea-php83/root/usr/bin/php`).
Verify with `php artisan schedule:list` and by running `php artisan stms:monitor` manually.

## 2.6 Initial administrator

```bash
php artisan stms:create-admin
```
The command prompts for name, email and password (minimum 8 characters, letters and numbers). No password is hard-coded anywhere. Log in at `https://your-domain/login` and create other users under *Administration → Users*.

## 2.7 First-time configuration order

1. **Settings → Company and branding**: company name and upload the logo.
2. **Settings → Email (SMTP)**, then **Test SMTP** (§2.8).
3. **Settings → WhatsApp**, then **Test WhatsApp** (§2.9).
4. **Users**: create Director, Head, Managers and Coordinators. Add their mobile or WhatsApp numbers, because escalations are sent there.
5. **Masters → Branches**: code (used in ticket numbers, e.g. MUM), responsible persons, alternate escalation authorities, branch users, weekly working days and hours, and optional escalation hour overrides.
6. **Masters → Holiday Calendar**: company holidays (all branches), branch holidays, half days and special working days.
7. **Masters → Engineers**: mobile, WhatsApp, email (used for OTP fallback), branch and availability.
8. **Masters → Sales Team**: email, branch, reporting manager and email preferences.
9. **Masters → Configuration Lists / SLA**: review sources, categories (tick *requires site visit*), priorities, coverage, pending reasons and SLA targets.
10. **Administration → Sales Email Schedules**: daily summary time and recipients.
11. **Settings → Notification types**: turn individual notification events on or off.
12. **Permissions**: adjust the role matrix if needed.

## 2.8 SMTP email configuration

| Field | Typical value |
|---|---|
| Host | `mail.yourdomain.com` (cPanel), `smtp.office365.com`, `smtp.gmail.com` |
| Port / encryption | 587 / TLS, or 465 / SSL |
| Username / password | The mailbox, e.g. `service@yourdomain.com`. Gmail and Microsoft 365 need an app password or SMTP AUTH enabled |
| From address / name | `service@yourdomain.com` / `MSPL Service Support` |

Save, then use **Test SMTP connection**. Passwords are stored encrypted. Add SPF and DKIM records for the sending domain so emails don't land in spam.

## 2.9 WhatsApp Business Cloud API configuration

1. In **Meta Business Manager**, verify the business and create an app at developers.facebook.com (type *Business*). Add the **WhatsApp** product.
2. Add and verify the business phone number. Note the **Phone number ID** and **WhatsApp Business Account ID**.
3. Create a **System User** (Business Settings → Users → System users) with *whatsapp_business_messaging* and *whatsapp_business_management* permissions, and generate a **permanent access token**.
4. In STMS go to **Settings → WhatsApp**: enable it, enter the Phone number ID, Account ID and token, API version (e.g. `v21.0`) and country code `91`. Save, then **Test WhatsApp connection**.
5. **Message templates.** Business-initiated messages (assignment, escalation, OTP, reminders) need **Meta-approved templates** unless the recipient messaged your number in the last 24 hours. For each WhatsApp event in *Administration → Notification Templates*:
   - Create a template in WhatsApp Manager (category *Utility*; use *Authentication* for the OTP) with variables `{{1}}`, `{{2}}`… in the **same order** as the placeholders in the STMS template body.
   - Example, engineer assignment: `Dear {{1}}, a new service call has been assigned to you. Ticket: {{2}} Customer: {{3}} Location: {{4}} Product: {{5}} Complaint: {{6}} Scheduled: {{7}} Priority: {{8}}. Open: {{9}}`. The STMS body must then contain `{engineer_name} … {ticket_no} … {customer_name} … {site_location} … {product_details} … {problem_description} … {scheduled_attendance} … {priority} … {engineer_link}` in that order.
   - Enter the approved template name and language in STMS.
6. **Delivery status webhook (recommended).** In the Meta app, go to *WhatsApp → Configuration*, set the callback URL to `https://your-domain/webhooks/whatsapp`, set a verify token (enter the same value in STMS Settings), and subscribe to **messages**. Enter the app secret in STMS so that signatures are verified. Delivery, read and failed statuses then show in the notification log.
7. **Fallback.** If WhatsApp is unavailable, the coordinator clicks *Regenerate / share secure link* on the ticket and shares the link manually (copy, or the WhatsApp share button). Failed messages retry automatically.

## 2.10 Escalation configuration

- Company default timelines: **Settings → Escalation timelines** (Level 2 = 2 h, Level 3 = 8 h, Level 4 = 24 h of working time).
- Branch overrides and primary or alternate authorities: **Masters → Branches**.
- Working days and hours: **Branch → Official working days and hours**. Untick weekly holidays and use a shorter end time for regular half days.
- Holidays, one-off half days and special working days: **Masters → Holiday Calendar**.

## 2.11 Sales Team email reporting

- Per salesperson: *Ticket emails* (event updates) and *Summary* (scheduled summary) switches in **Masters → Sales Team**.
- Schedules: **Administration → Sales Email Schedules** sets frequency (daily, weekly or monthly), time, branch, whether to send to salespersons and/or reporting managers, extra recipients and the Excel attachment. *Send now* is available for testing.
- Additional recipients for a single ticket can be entered on the ticket (*Additional email recipients*).

## 2.12 Google Sheets (Phase 2)

Google Sheets synchronisation is a Phase 2 deliverable. MySQL remains the authoritative database. When Phase 2 is approved, you will need a Google Cloud project with the Sheets API enabled, a service account JSON key stored outside the web root, and the target spreadsheet shared with the service-account email.
