# 6. Software Testing Checklist (Acceptance Criteria)

**Legend.** ✅ *Verified in development*: executed automatically against the running application with realistic sample data (SQLite test database, HTTP end-to-end walkthrough plus a simulated-clock escalation test). 🔲 *Verify on your server*: needs your real MySQL, SMTP, WhatsApp account, phones or backup restore.

Repeat every item on the pilot server before go-live.

| # | Criterion | Status | How it was / is to be tested |
|---|---|---|---|
| 1 | Customers can register service requests without login | ✅ | Public form submitted with attachment and ticket number shown |
| 2 | Sales Team members can register without login | ✅ | Same public form (requester name and email fields) |
| 3 | Customer and product info entered manually | ✅ | Internal and public forms; no auto-population |
| 4 | No Customer or Product Master required | ✅ | No such tables or menus exist |
| 5 | Unique ticket numbers | ✅ | Sequential STMS-BRANCH-YEAR-00001…; row-locked sequence; 20 consecutive numbers unique. 🔲 Concurrent load test on MySQL |
| 6 | Branch users cannot access other branches | ✅ | Every query is scoped; coordinator receives 403 on masters/admin; ticket access checks branch |
| 7 | Acknowledgement emails sent | ✅ (log mailer) / 🔲 real SMTP | Notification log shows *sent* |
| 8 | Coordinators manually assign engineers | ✅ | Assignment form and flow |
| 9 | No automatic assignment or recommendation | ✅ | No such code, tables or settings; list is reference only |
| 10 | Assignment generates WhatsApp message | ✅ queued and logged / 🔲 real API | Without credentials the log shows a failed attempt with an error, as expected |
| 11 | Secure links work on Android and iPhone browsers | ✅ mobile viewport / 🔲 real phones | Test on Chrome (Android) and Safari (iOS): OTP, camera capture, upload |
| 12 | Engineers can accept calls | ✅ | |
| 13 | Start and end times recorded automatically | ✅ | |
| 14 | PDF and image attachments upload | ✅ | |
| 15 | Manual FSR photographs captured | ✅ upload path / 🔲 phone camera | `capture="environment"` input with compression |
| 16 | Repeat visits stay under the original ticket | ✅ | Visit numbering per ticket; *next visit* assignment |
| 17 | On-site tickets cannot close without verified FSR | ✅ | Submit without FSR blocked (422); closure blockers enforced |
| 18 | Escalation at 2, 8 and 24 working hours | ✅ | Simulated clock: no escalation at 1h59m, L2 at 2h01m, L3 at 8h, weekends and half days respected |
| 19 | Weekly and company holidays excluded | ✅ | Sunday, holiday Monday, special working Sunday and Saturday half day tested |
| 20 | Acknowledgement stops escalation | ✅ | |
| 21 | Escalation runs with no user logged in | ✅ | Runs from `stms:monitor` (cron). 🔲 Confirm cron on server |
| 22 | Duplicate escalation notifications prevented | ✅ | Unique DB key plus notification dedupe key; repeat run raised none |
| 23 | Pending tickets show next action and responsible person | ✅ | |
| 24 | Sales Team receives status emails | ✅ (log mailer) | |
| 25 | Sales Team receives scheduled summaries without login | ✅ | *Send now* and due-time logic tested |
| 26 | Salespersons get only their own tickets | ✅ | Summary query filtered by salesperson ID |
| 27 | Dashboards show accurate ticket and visit counts | ✅ | Card counts equal filtered lists (same query definitions) |
| 28 | Excel exports correct | ✅ | XLSX/CSV generated for the ticket list and reports |
| 29 | Invalid or expired engineer links blocked | ✅ | Old link returns 410 after reissue; OTP required for new link |
| 30 | Backups can be restored | ✅ backup creation / 🔲 restore | Run §5.2 on a test database |
| 31 | External API failures don't stop operations | ✅ | Whole walkthrough ran with WhatsApp unconfigured (failures logged, work continued) |
| 32 | Google Sheets sync without duplicates | Phase 2 | Not in Phase 1 scope |

## Pilot test script (one branch)
1. Register 5 tickets: public form, phone, email (back-dated), duplicate phone, out of hours.
2. Leave one unacknowledged across the 2 h and 8 h marks during working hours. Confirm the L2 and L3 emails and WhatsApp messages reach the right people once only.
3. Acknowledge, then assign. The engineer opens the link on Android and on iPhone, verifies the OTP, accepts, starts, captures a 2-page FSR, ends and submits.
4. Reject the FSR, resubmit, verify, record confirmation and close. Check customer and salesperson emails at each step.
5. End a visit as *Pending (spares)*, schedule visit #2 with another engineer, and resolve.
6. Remote resolution path.
7. Check the dashboard counts, escalation monitor, pending ageing, all reports, Excel export and the daily sales summary.
8. Take a backup and restore it into a scratch database.
