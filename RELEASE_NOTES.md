# Release Notes

## 1.0.0 (Phase 1): Core Service Ticket Management

First release for the single-branch pilot. Includes every Phase 1 item in the master specification: logins and permissions; Branch, Engineer and Sales Team masters; public and internal registration with manual customer and product entry; acknowledgement; four-level working-hours escalation; manual engineer assignment; WhatsApp secure links with OTP; mobile engineer page; acceptance, start and end tracking; outcome updates; manual FSR upload and camera capture; pending management; verification and closure; dashboard; engineer performance report; Sales Team event emails and daily summary; MIS reports; Excel export.

Included ahead of schedule: weekly and monthly summary schedules, pending ageing buckets, basic SLA due-time display per ticket, acceptance, attendance, FSR-pending and overdue reminders, FSR compliance report, notification log with retry, nightly backups.

### Known limitations and notes
- **WhatsApp templates:** business-initiated messages need Meta-approved templates. Create them as described in the installation guide §2.9 before go-live.
- **Repeat Complaint report** uses MySQL `GROUP_CONCAT`, which is supported on MySQL and MariaDB.
- Customer satisfaction columns in the engineer performance report show "Phase 2" until customer feedback is delivered.
- Escalation granularity equals the cron interval: 1 minute normally, coarser if the host limits cron frequency.
- Front-end libraries (Bootstrap 5.3.3, Bootstrap Icons 1.11.3, Chart.js 4.4.4) are bundled in `public/vendor`, so no CDN is required.

### Planned
- **Phase 2:** Google Sheets synchronisation, customer feedback links, advanced SLA compliance and escalation reports, advanced engineer dashboard and MIS.
- **Phase 3** (needs management approval): OneHash CRM, SAP Business One, principal portals, incoming email and WhatsApp ticket registration, advanced PM monitoring.
