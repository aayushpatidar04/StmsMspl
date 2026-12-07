<?php

return [
    'company_name' => env('STMS_COMPANY_NAME', 'Mahavir Sys Power Pvt. Ltd.'),
    'short_name' => env('STMS_SHORT_NAME', 'MSPL'),
    'ticket_prefix' => env('STMS_TICKET_PREFIX', 'STMS'),

    'roles' => [
        'system_admin' => 'System Administrator',
        'service_director' => 'Service Director',
        'service_head' => 'Service Head',
        'service_manager' => 'Service Manager',
        'service_coordinator' => 'Service Coordinator',
    ],

    // Roles that see all branches
    'company_wide_roles' => ['system_admin', 'service_director', 'service_head'],

    'abilities' => [
        'dashboard.view' => 'View dashboard',
        'tickets.view' => 'View service tickets',
        'tickets.create' => 'Register service tickets',
        'tickets.acknowledge' => 'Acknowledge service requests',
        'tickets.assign' => 'Assign / reassign engineers',
        'tickets.update' => 'Update tickets, pending actions, communications',
        'tickets.close' => 'Verify, confirm and close tickets',
        'tickets.reopen' => 'Reopen closed tickets',
        'tickets.cancel' => 'Cancel tickets',
        'tickets.correct_time' => 'Correct request receipt timestamp',
        'fsr.verify' => 'Verify / reject FSR',
        'escalations.view' => 'View escalations',
        'reports.view' => 'View MIS and reports',
        'masters.manage' => 'Manage masters',
        'admin.manage' => 'Administration and settings',
    ],

    // Default permission matrix (editable in Administration > Permissions)
    'permissions' => [
        'system_admin' => ['*'],
        'service_director' => ['dashboard.view', 'tickets.view', 'escalations.view', 'reports.view', 'tickets.reopen', 'tickets.cancel', 'tickets.correct_time'],
        'service_head' => ['dashboard.view', 'tickets.view', 'tickets.update', 'escalations.view', 'reports.view', 'tickets.reopen', 'tickets.cancel', 'tickets.correct_time', 'masters.manage'],
        'service_manager' => ['dashboard.view', 'tickets.view', 'tickets.create', 'tickets.acknowledge', 'tickets.assign', 'tickets.update', 'tickets.close', 'tickets.reopen', 'tickets.cancel', 'tickets.correct_time', 'fsr.verify', 'escalations.view', 'reports.view'],
        'service_coordinator' => ['dashboard.view', 'tickets.view', 'tickets.create', 'tickets.acknowledge', 'tickets.assign', 'tickets.update', 'tickets.close', 'fsr.verify', 'escalations.view', 'reports.view', 'tickets.reopen'],
    ],

    'lookup_types' => [
        'source' => 'Service Request Source',
        'category' => 'Service Category',
        'priority' => 'Service Priority',
        'coverage' => 'Service Coverage',
        'pending_reason' => 'Pending Reason',
    ],

    'visit_outcomes' => [
        'resolved' => 'Resolved',
        'pending' => 'Pending',
        'further_visit' => 'Further Visit Required',
        'not_resolved' => 'Not Resolved',
    ],

    'confirmation_methods' => [
        'phone' => 'Phone call',
        'email' => 'Email',
        'whatsapp' => 'WhatsApp',
        'signed_fsr' => 'Signed manual FSR',
    ],

    'communication_channels' => [
        'phone' => 'Phone', 'email' => 'Email', 'whatsapp' => 'WhatsApp', 'in_person' => 'In person', 'internal' => 'Internal note',
    ],

    // Default system settings (overridable in Administration > Settings)
    'defaults' => [
        'escalation_hours' => [2 => 2, 3 => 8, 4 => 24],
        'engineer_link_days' => 7,
        'engineer_otp_enabled' => true,
        'otp_valid_minutes' => 10,
        'device_trust_days' => 7,
        'max_upload_mb' => 10,
        'acceptance_reminder_minutes' => 30,
        'attendance_delay_minutes' => 30,
        'fsr_pending_hours' => 4,
        'pending_reminder_hours' => 24,
        'backup_keep_days' => 14,
    ],
];
