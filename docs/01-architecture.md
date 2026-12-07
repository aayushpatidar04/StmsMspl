# 1. Architecture and Design

## 1.1 Overview

The application is a standard Laravel 11 monolith with server-rendered Blade pages. There is no SPA, no Node build and no queue worker, so it runs on ordinary Linux or cPanel hosting.

```
Browser (staff / engineer phone / public form)
        │ HTTPS
   Apache / Nginx ──► public/index.php ──► Laravel (routes → controllers → services → Eloquent)
                                                   │                    │
                                              MySQL (authoritative)   storage/app/private (attachments, FSRs)
                                                   │
   cron (every minute) ──► php artisan schedule:run ──► stms:monitor   (escalations, reminders, notification retry)
                                                       stms:sales-summary, stms:backup, stms:cleanup
   Outbound: SMTP (email) · WhatsApp Business Cloud API (graph.facebook.com) · Webhook in: /webhooks/whatsapp
```

**Notifications never block work.** Every email and WhatsApp message is first written to `notification_logs` with status *queued*. It is delivered after the HTTP response has been sent. Failures are retried every minute, up to 5 attempts, and can be retried manually from *Administration → Notification Log*. If SMTP or WhatsApp is down, ticket operations keep working (acceptance criterion 31).

## 1.2 Folder structure

```
app/
  Console/Commands/      stms:monitor, stms:sales-summary, stms:backup, stms:cleanup, stms:create-admin
  Http/Controllers/      Ticket, TicketAction, PublicRequest, EngineerPortal, Assignment, Fsr, Pending,
                         Escalation, Report, Dashboard, File, WhatsAppWebhook, Auth/, Masters/, Admin/
  Http/Requests/         TicketRequest (shared public/internal validation)
  Models/                27 Eloquent models (ServiceTicket, TicketAssignment, ServiceVisit, FsrAttachment, …)
  Services/              Business logic:
     TicketService           registration, acknowledgement, assignment, pending, FSR review, closure, reopen
     EngineerVisitService    engineer actions through the secure link
     EngineerLinkService     secure tokens and OTP
     WorkingHoursCalculator  official working-time arithmetic (schedules, holidays, half days, special days)
     EscalationService       4-level working-hours escalation
     ReminderService         acceptance pending, attendance delay, FSR pending, overdue pending actions
     NotificationService     templates, logging, delivery and retry (email / WhatsApp / dashboard)
     WhatsAppService         Cloud API client
     SalesSummaryService     scheduled Sales Team summaries
     TicketNumberGenerator   STMS-MUM-2026-00001 with row locking
     ExcelExporter, BackupService
  Support/               TicketStatus, TicketQuery (cards and filters), NotificationEvents, Settings, helpers
config/stms.php          roles, default permission matrix, defaults
database/migrations/     full schema   ·   database/seeders/  reference data and demo data
resources/views/         Blade screens (layouts, tickets, engineer, masters, admin, reports, emails)
routes/web.php           all routes   ·   routes/console.php  scheduler
public/vendor/           Bootstrap 5, Bootstrap Icons, Chart.js (bundled locally, no CDN needed)
docs/                    this documentation
```

## 1.3 Database schema (MySQL)

| Table | Purpose |
|---|---|
| users, sessions, password_reset_tokens, login_histories | Staff accounts and login audit |
| branch_user | Branch access for coordinators and managers |
| branches | Branch master, responsible persons, primary and alternate escalation authorities |
| working_schedules | Per branch and weekday: working flag, start and end (shorter end = half day) |
| holidays | Company-wide (branch_id NULL) or branch-specific: holiday, half_day, special_working |
| engineers, salespersons | Engineer and Sales Team masters (no logins) |
| lookups | Configurable lists: source, category (with *requires site visit*), priority, coverage, pending_reason |
| escalation_configs | Escalation hours per level: company default (branch NULL) and branch overrides |
| sla_configs | SLA targets by metric with optional priority, category and coverage |
| ticket_sequences | Per branch and year counter, locked with `SELECT … FOR UPDATE` so numbers never repeat |
| service_tickets | Ticket with **manually entered customer and product fields stored on the ticket** (no customer or product master), classification, timestamps (received, registered, acknowledged, resolved, confirmed, closed), closure info, soft deletes |
| ticket_attachments, ticket_communications | Supporting documents and communication log |
| ticket_status_histories | Every status change with actor and remarks |
| timestamp_corrections | Audited corrections of the request receipt time |
| ticket_assignments | Each assignment, reassignment, reschedule or next visit with reason and acceptance or decline |
| service_visits | One row per visit (repeat visits stay under the same ticket): travel, start, end, submit, outcome, optional location, FSR status |
| visit_participants | Primary and support engineers (joint visits counted once per ticket) |
| visit_updates | Engineer status updates and technical-support requests |
| fsr_attachments | Uploaded or camera-captured FSR pages with version, status and reviewer |
| pending_actions | Pending reason, next action, responsible person, dates and reminders |
| escalation_histories | Unique on (ticket, type, level), which prevents duplicate escalations |
| notification_logs | Every email and WhatsApp with status, attempts, error, provider id, delivery status and unique dedupe key |
| alerts | In-app dashboard notifications |
| access_tokens | Engineer link tokens (SHA-256 hash only), expiry, revocation, OTP hash |
| notification_templates, sales_report_schedules, settings | Admin-editable configuration |
| integration_logs, audit_logs | Integration tests and audit trail |

There are deliberately **no** customer master, product master, equipment master, engineer-to-area or auto-assignment tables.

## 1.4 Role and permission matrix (default, editable)

| Permission | Admin | Director | Head | Manager | Coordinator |
|---|:-:|:-:|:-:|:-:|:-:|
| Dashboard, view tickets, escalations, reports | ✓ | ✓ | ✓ | ✓ | ✓ |
| Register tickets, acknowledge, assign, verify FSR, close | ✓ | | | ✓ | ✓ |
| Update tickets and pending actions | ✓ | | ✓ | ✓ | ✓ |
| Reopen | ✓ | ✓ | ✓ | ✓ | ✓ |
| Cancel, correct receipt time | ✓ | ✓ | ✓ | ✓ | |
| Masters | ✓ | | ✓ | | |
| Administration | ✓ | | | | |
| **Data scope** | All | All | All | Assigned branches | Assigned branches |

Engineers, Sales Team and customers have no login. Engineers use a secure link with OTP. Sales Team members receive email only. Customers use the public form.

## 1.5 Ticket workflow

```
New ──acknowledge──► Acknowledged ──assign──► Assigned ──engineer accepts──► Accepted / Scheduled
 │  (escalation L2/L3/L4 while New)              │  ▲ declined → Awaiting Assignment → reassign
 │                                              ▼
 │                                   In Progress (Start Service Call)
 │                                              │ End Service Call (outcome)
 │                      ┌───────────────────────┴───────────────────────┐
 │                  Resolved                                         Pending (pending action)
 │                      │ engineer submits visit + FSR                  │ coordinator schedules next visit
 │          Awaiting FSR Verification ◄── resubmit ── FSR rejected      └──► Assigned … (visit #2, same ticket)
 │                      │ coordinator verifies FSR
 │          Awaiting Customer Confirmation ◄── Remote resolution (no visit) ◄── any acknowledged status
 │                      │ confirmation recorded (phone / email / WhatsApp / signed FSR)
 │               Ready for Closure ──close (coordinator only)──► Closed ──reopen (reason)──► Reopened
 └──────────────────────── Cancel (reason) ──► Cancelled
```

Separate timestamps are stored for technical resolution, customer confirmation and final closure.

## 1.6 Escalation algorithm

Every minute `stms:monitor` loads tickets with status *New*. For each one:

1. Skip if the branch is currently outside official working time. Notifications are sent only during working hours.
2. `working = WorkingHoursCalculator::workingMinutesBetween(branch, received_at, now)`. This sums the overlap of each day's working period with the interval. The day's period comes from the branch weekday schedule, which is overridden by a branch-specific or company holiday, half day or special working day.
3. For each level L (2, 3, 4) whose threshold (branch override → company setting → 2/8/24 h) is reached and is above the ticket's current level, insert an `escalation_histories` row. The unique key prevents duplicates. Then notify primary and alternate authorities by email, WhatsApp and dashboard, and record the level.

The clock starts at the original receipt time. Requests received out of hours accrue nothing until the next working period. The clock is never reset and stops on acknowledgement. Actual elapsed time is always shown separately.

## 1.7 Main screens

Dashboard · New Service Ticket · All Service Tickets (filters, sort, Excel/CSV) · Ticket detail (actions panel: acknowledge, assign, pending, remote resolution, confirmation, closure, reopen, cancel, time correction, communications, attachments, visits and FSRs, SLA, history tabs) · Engineer Assignment board · Pending Service Calls (ageing) · Escalations · Field Service Reports · MIS and Reports · Masters · Administration · Public request form · Engineer mobile page.
