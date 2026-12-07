<?php

namespace App\Support;

/**
 * Registry of notification events, their channels and default templates.
 * Templates use {placeholders}; see NotificationService::ticketVars() for available names.
 */
final class NotificationEvents
{
    public const EVENTS = [
        'new_request' => ['New service request (to coordinator)', ['email', 'whatsapp', 'dashboard']],
        'registration_receipt' => ['Registration receipt (to customer)', ['email']],
        'acknowledgement' => ['Customer acknowledgement', ['email']],
        'engineer_assignment' => ['Engineer assignment', ['whatsapp']],
        'schedule_confirmation' => ['Scheduled visit confirmation (to customer)', ['email']],
        'acceptance_pending' => ['Engineer acceptance pending', ['whatsapp']],
        'engineer_declined' => ['Engineer unable to accept', ['whatsapp', 'dashboard']],
        'attendance_delay' => ['Attendance delay', ['whatsapp', 'dashboard']],
        'service_started' => ['Service call started', ['dashboard']],
        'visit_completed' => ['Service visit completed', ['email', 'dashboard']],
        'tech_support' => ['Engineer technical support request', ['whatsapp', 'dashboard']],
        'fsr_pending' => ['FSR pending (to engineer)', ['whatsapp']],
        'fsr_rejected' => ['FSR rejected (to engineer)', ['whatsapp']],
        'escalation' => ['Escalation (Level 2/3/4)', ['email', 'whatsapp', 'dashboard']],
        'pending_overdue' => ['Pending action overdue', ['email', 'whatsapp']],
        'ticket_closed' => ['Ticket closure (to customer)', ['email']],
        'sales_update' => ['Ticket status updates (to salesperson)', ['email']],
        'sales_summary' => ['Sales Team dashboard summary', ['email']],
        'engineer_otp' => ['Engineer link verification code', ['whatsapp', 'email']],
    ];

    public const DEFAULTS = [
        'new_request.email' => ['New Service Request – {ticket_no} – {customer_name}',
            "A new service request has been registered and is awaiting acknowledgement.\n\nTicket Number: {ticket_no}\nBranch: {branch_name}\nCustomer: {customer_name}\nContact: {contact_person} ({contact_number})\nLocation: {site_location}\nProduct: {product_details}\nComplaint: {problem_description}\nReceived: {received_at}\nSource: {source}\n\nOpen ticket: {ticket_url}"],
        'new_request.whatsapp' => [null,
            "New service request {ticket_no} for {customer_name}, {site_location}. Product: {product_details}. Complaint: {problem_description}. Please acknowledge: {ticket_url}"],
        'registration_receipt.email' => ['Service Request Received – {ticket_no}',
            "Dear {contact_person},\n\nThank you for contacting {company_short} Service Support. We have received your service request.\n\nTicket Number: {ticket_no}\nProduct Details: {product_details}\nComplaint: {problem_description}\nReceived On: {received_at}\n\nPlease note: formal service acknowledgement is pending. Our Service Coordinator will review your request and send you an acknowledgement shortly.\n\nRegards,\n{company_short} Service Support Team"],
        'acknowledgement.email' => ['Service Request Acknowledgement – {ticket_no}',
            "Dear {customer_name},\n\nThank you for contacting {company_short} Service Support.\n\nYour service request has been acknowledged.\n\nTicket Number: {ticket_no}\nProduct Details: {product_details}\nComplaint: {problem_description}\nService Coordinator: {coordinator_name} {coordinator_phone}\nExpected Next Update: {expected_next_update}\n\nOur service team will coordinate with you for further action.\n\nRegards,\n{company_short} Service Support Team"],
        'engineer_assignment.whatsapp' => [null,
            "Dear {engineer_name},\n\nA new service call has been assigned to you.\n\nService Ticket: {ticket_no}\nCustomer: {customer_name}\nLocation: {site_location}\nProduct: {product_details}\nComplaint: {problem_description}\nScheduled Attendance: {scheduled_attendance}\nPriority: {priority}\n\nPlease click the link below to view complete service details and accept the assigned service call.\n\n{engineer_link}\n\n{company_short} Service Team"],
        'schedule_confirmation.email' => ['Service Visit Scheduled – {ticket_no}',
            "Dear {contact_person},\n\nA service engineer has been scheduled for your service request.\n\nTicket Number: {ticket_no}\nEngineer: {engineer_name}\nScheduled Attendance: {scheduled_attendance}\nSite: {site_location}\n\nFor any change, please contact {coordinator_name} {coordinator_phone}.\n\nRegards,\n{company_short} Service Support Team"],
        'acceptance_pending.whatsapp' => [null,
            "Reminder: service call {ticket_no} ({customer_name}, {site_location}) assigned to {engineer_name} is not yet accepted. Link: {engineer_link}"],
        'engineer_declined.whatsapp' => [null,
            "Engineer {engineer_name} is unable to accept service call {ticket_no} ({customer_name}). Reason: {reason}. Please reassign: {ticket_url}"],
        'attendance_delay.whatsapp' => [null,
            "Attendance delay: service call {ticket_no} ({customer_name}, {site_location}) was scheduled for {scheduled_attendance} and has not started. Engineer: {engineer_name}."],
        'tech_support.whatsapp' => [null,
            "Technical support requested by {engineer_name} for {ticket_no} ({customer_name}): {reason}. {ticket_url}"],
        'visit_completed.email' => ['Service Visit Completed – {ticket_no}',
            "Engineer {engineer_name} has completed a service visit.\n\nTicket: {ticket_no}\nCustomer: {customer_name}\nOutcome: {visit_outcome}\nRemarks: {reason}\n\nPlease verify the FSR: {ticket_url}"],
        'fsr_pending.whatsapp' => [null,
            "Dear {engineer_name}, the Field Service Report for {ticket_no} ({customer_name}) is pending. Please upload it: {engineer_link}"],
        'fsr_rejected.whatsapp' => [null,
            "Dear {engineer_name}, the FSR for {ticket_no} ({customer_name}) was rejected. Remarks: {reason}. Please resubmit: {engineer_link}"],
        'escalation.email' => ['ESCALATION Level {escalation_level} – {ticket_no} – Not Acknowledged',
            "Service request not acknowledged within the allowed working hours.\n\nTicket Number: {ticket_no}\nCustomer: {customer_name}\nSite Location: {site_location}\nProduct: {product_details}\nComplaint: {problem_description}\nOriginal Request Received: {received_at}\nActual Elapsed Time: {elapsed_time}\nAccumulated Working Hours: {working_time}\nCurrent Escalation Level: Level {escalation_level}\nResponsible Person: {responsible_person}\nCurrent Status: {status}\n\nTicket link: {ticket_url}"],
        'escalation.whatsapp' => [null,
            "ESCALATION L{escalation_level}: {ticket_no} not acknowledged. Customer: {customer_name}, {site_location}. Product: {product_details}. Complaint: {problem_description}. Received: {received_at}. Elapsed: {elapsed_time}. Working time: {working_time}. Responsible: {responsible_person}. Status: {status}. {ticket_url}"],
        'pending_overdue.email' => ['Pending Action Overdue – {ticket_no}',
            "The pending action for ticket {ticket_no} ({customer_name}) is overdue.\n\nPending Reason: {pending_reason}\nNext Action: {next_action}\nExpected Resolution: {expected_resolution}\nResponsible: {responsible_person}\n\n{ticket_url}"],
        'pending_overdue.whatsapp' => [null,
            "Overdue pending action: {ticket_no} ({customer_name}). Reason: {pending_reason}. Next action: {next_action}. Expected: {expected_resolution}. {ticket_url}"],
        'ticket_closed.email' => ['Service Request Closed – {ticket_no}',
            "Dear {contact_person},\n\nYour service request has been completed and closed.\n\nTicket Number: {ticket_no}\nProduct Details: {product_details}\nComplaint: {problem_description}\nClosed On: {closed_at}\n\nIf the problem recurs, please contact us quoting the ticket number.\n\nRegards,\n{company_short} Service Support Team"],
        'sales_update.email' => ['Service Ticket Update – {ticket_no} – {customer_name}',
            "Dear {salesperson_name},\n\nPlease find the latest service ticket update for your customer.\n\nUpdate: {update_event}\n\nTicket Number: {ticket_no}\nCustomer Name: {customer_name}\nProduct Details: {product_details}\nComplaint: {problem_description}\nAssigned Engineer: {engineer_name}\nScheduled Attendance: {scheduled_attendance}\nCurrent Status: {status}\nPending Reason: {pending_reason}\nNext Action: {next_action}\nExpected Resolution: {expected_resolution}\nService Coordinator: {coordinator_name} {coordinator_phone}\nDetails: {reason}\n\nRegards,\n{company_short} Service Support Team\n\nThis is an automated service ticket update."],
        'sales_summary.email' => ['Service Ticket Summary – {period}', "Dear {salesperson_name},\n\nPlease find your service ticket summary below."],
        'engineer_otp.whatsapp' => [null, "{otp} is your {company_short} verification code to open service ticket {ticket_no}. Valid for {otp_minutes} minutes. Do not share it."],
        'engineer_otp.email' => ['Verification code for {ticket_no}', "{otp} is your verification code to open service ticket {ticket_no}. Valid for {otp_minutes} minutes."],
    ];

    public static function label(string $event): string
    {
        return self::EVENTS[$event][0] ?? $event;
    }
}
