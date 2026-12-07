# MSPL Service Ticket Management System (STMS)

A web application for **Mahavir Sys Power Pvt. Ltd.** that replaces branch-wise Excel sheets with one central system. Every service request gets a ticket, every visit is recorded, every delay is monitored and escalated, and every closure has evidence.

**Release:** Phase 1 (Core Service Ticket Management), version 1.0.0
**Stack:** PHP 8.3+, Laravel 11, MySQL 8 / MariaDB 10.4+, Bootstrap 5, Chart.js, PhpSpreadsheet, WhatsApp Business Cloud API, SMTP, Laravel Scheduler (cron). No Python, no mobile app, and no Node build step.

## What Phase 1 includes

| Area | Delivered |
|---|---|
| Access | Individual logins for Admin, Service Director, Service Head, Service Manager and Service Coordinator. Editable role-permission matrix. Branch-wise data restriction |
| Masters | Branch (working days and hours, half days, escalation authorities and timelines), Engineer, Sales Team (no logins), configurable lists (source, category, priority, coverage, pending reasons), holiday calendar, SLA targets |
| Registration | Public form with no login (honeypot, time-trap and rate limits), internal registration with back-dated receipt time and audited corrections, duplicate warning (never auto-fills), attachments |
| Acknowledgement | Coordinator verifies details, then acknowledges. Customer and salesperson are emailed. Opening a ticket does **not** count as acknowledgement |
| Escalation | Four levels at 2, 8 and 24 accumulated **working** hours from the original receipt time. Non-working time and holidays are excluded, the clock never resets, duplicates are prevented, and notifications are sent only in working hours by email, WhatsApp and dashboard. Runs from cron every minute with no one logged in |
| Assignment | Manual only. The coordinator picks primary and support engineers from a branch list (availability and open calls are shown for reference). Reassign, reschedule or schedule another visit with a mandatory reason. **No automatic assignment or recommendation** |
| Engineer | WhatsApp message with a secure link that is ticket-specific, time-limited and revocable, verified by OTP. Mobile page with click-to-call and Google Maps. Accept or decline, start travel, start, update, tech support, end, FSR upload or camera capture (preview, retake, compression, retry), and submit. Location is optional |
| FSR | Manual MSPL FSR only (no digital FSR, no OCR). Coordinator verifies or rejects with remarks; the engineer is notified by WhatsApp and resubmits. Versions are kept. A site visit cannot be submitted without an FSR |
| Pending | Reason, next action, responsible person, expected date and next customer update. Ageing buckets. Overdue reminders |
| Closure | Coordinator only. Blocked until visits are submitted, FSRs verified, the latest outcome is Resolved, customer confirmation is recorded and no pending action remains. Remote resolution path. Closure details (spares, DRA, billing or principal handover, opportunity, CRM ref). Reopen with reason |
| Sales Team | Event emails (new, acknowledged, assigned, accepted, started, updated, pending, resolved, closed, reopened) and scheduled summary emails (daily, weekly or monthly) with an optional Excel attachment. Each salesperson sees only their own tickets |
| Dashboards | 14 clickable summary cards, filters, 3 charts, unacknowledged list with next escalation time, escalation monitor, pending ageing, engineer workload board |
| Reports | 14 MIS reports, including engineer performance, with Excel and CSV export and a print or PDF view |
| Admin | Branding and logo, SMTP, WhatsApp, timelines, reminders, upload limits, on/off switches per notification type, editable templates, notification log with retry, audit log, login history, integration log, one-click and nightly backups |

**Phase 2** (separate scope): Google Sheets sync, customer feedback, advanced SLA compliance reports and more. Customer feedback and SLA tables or settings are already in place where noted. **Phase 3** integrations need management approval.

## Quick start (Linux server)

```bash
cd /var/www/stms                 # extracted folder
composer install --no-dev --optimize-autoloader
cp .env.example .env && nano .env   # set APP_URL, DB_*, etc.
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force      # configuration lists, templates, default SLA & schedule
php artisan stms:create-admin    # prompts for name, email, password
php artisan config:cache && php artisan route:cache && php artisan view:cache
# cron:  * * * * * cd /var/www/stms && php artisan schedule:run >> /dev/null 2>&1
```

Point the web server's document root at `public/`. Full steps, including cPanel, are in [docs/02-installation.md](docs/02-installation.md).

Optional demo data for training on a **test** database: `php artisan db:seed --class=DemoDataSeeder`. It prints a random demo password.

## Documentation

| Document | Contents |
|---|---|
| [docs/01-architecture.md](docs/01-architecture.md) | Architecture, folder structure, database schema, permission matrix, ticket workflow, screens |
| [docs/02-installation.md](docs/02-installation.md) | Hosting check, server and cPanel install, MySQL, cron, admin creation, SMTP, WhatsApp, branch, escalation, engineer and Sales Team setup |
| [docs/03-coordinator-manual.md](docs/03-coordinator-manual.md) | Daily use by Service Coordinators and managers |
| [docs/04-engineer-guide.md](docs/04-engineer-guide.md) | One-page guide for engineers |
| [docs/05-operations.md](docs/05-operations.md) | Backup and restore, troubleshooting, security notes, maintenance |
| [docs/06-testing-checklist.md](docs/06-testing-checklist.md) | Acceptance checklist (the 32 criteria) with test status |
| [RELEASE_NOTES.md](RELEASE_NOTES.md) | Version history and known limitations |
