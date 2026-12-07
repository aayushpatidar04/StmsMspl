# 3. Service Coordinator User Manual

Log in at `https://your-domain/login` with your own email and password. You see only your branch's tickets.

## Daily routine
1. **Dashboard.** Check *New and Unacknowledged* first. The table shows how much working time has passed and when the next escalation will fire. Click any card to open the matching ticket list.
2. **Acknowledge** every new request (below).
3. **Engineer Assignment.** Assign acknowledged tickets and plan further visits for pending ones.
4. **Field Service Reports → Awaiting verification.** Verify or reject submitted FSRs.
5. **Pending Service Calls.** Review overdue items (red rows) and update the next action.
6. Record customer confirmation and close resolved tickets.

## Register a ticket (phone, email, WhatsApp, etc.)
*New Service Ticket* → fill in the customer, product and complaint exactly as given. Nothing is auto-filled.
- If the request came in earlier (e.g. an email last evening), set **Original request received at**. Escalation is measured from this time.
- A yellow box warns about **possible duplicate open tickets** with the same phone, serial or customer. Open them to check, then decide.
- Category-specific fields appear only for the relevant category (e.g. AMC number for Preventive Maintenance).
- To add a later call or email to an existing ticket, use **Communications** on that ticket.

Requests from the public form arrive automatically as *New*.

## Acknowledge
Open the ticket. In the red **Acknowledge** panel, correct any details, choose category, coverage and priority, set the **Expected next update**, tick *I have verified…* and click **Acknowledge Service Request**. The customer and salesperson are emailed and escalation stops. Opening or viewing a ticket does **not** count as acknowledgement.

## Assign an engineer (manual)
In **Assign engineer**, choose the engineer yourself. The list shows availability and open calls for reference only, and *View engineer workload* shows each engineer's schedule. Add an optional support engineer, the planned date and time, instructions and tools or spares, then **Confirm assignment**.
- The engineer receives a WhatsApp message with a secure link; the customer and salesperson receive emails.
- If WhatsApp fails, the link is shown once at the top of the ticket. Copy it or use *Share*. You can also use *Regenerate / share secure link*, which revokes the old link.
- **Reassign, reschedule or next visit**: use the same panel. A reason is mandatory and the history is kept. Repeat visits stay on the same ticket.
- If the engineer taps *Unable to accept*, you get a WhatsApp and dashboard alert and the ticket moves to *Awaiting Assignment*.

## Pending
Use **Mark pending** to record the reason, next action, responsible person, expected resolution date and next customer update. Overdue items trigger reminders and show in red. When an engineer ends a visit as *Pending*, a pending action is created automatically. Review and complete it.

## FSR verification
Open the FSR images or PDF. If it is readable and complete, tick the box and click **Verify FSR**. Otherwise **Reject** it with remarks. The engineer gets a WhatsApp message with a new link and resubmits, and all versions are kept.

## Customer confirmation and closure
After FSR verification, record **Customer confirmation** (phone, email, WhatsApp or signed FSR) with details and optional evidence. The ticket becomes *Ready for Closure*. Fill in the closure details (spares, material return, DRA, billing or principal handover, new business opportunity, CRM reference, next PM date) and click **Close ticket**. The customer and salesperson are emailed.
If something is missing, the closure panel lists exactly what is blocking closure.

**Remote resolution:** for problems solved by phone, use *Resolved remotely* with details, then record confirmation and close. No visit or FSR is needed.

**Reopen:** available on closed or resolved tickets. A reason is mandatory.

## Reports
*MIS and Reports* lists 14 reports. Choose dates and branch, then **Run report**, **Excel**, **CSV** or **Print / PDF**.

## Tips
- Top search box: ticket number, customer, phone, serial, model.
- The bell icon shows dashboard notifications (escalations, declines, tech-support requests, FSRs to verify).
- *Print* on a ticket gives a one-page summary.
