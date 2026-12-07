<?php

namespace App\Support;

final class TicketStatus
{
    public const NEW = 'new';
    public const ACKNOWLEDGED = 'acknowledged';
    public const AWAITING_ASSIGNMENT = 'awaiting_assignment';
    public const ASSIGNED = 'assigned';
    public const ACCEPTED = 'accepted';
    public const SCHEDULED = 'scheduled';
    public const IN_PROGRESS = 'in_progress';
    public const PENDING = 'pending';
    public const RESOLVED = 'resolved';
    public const AWAITING_FSR_VERIFICATION = 'awaiting_fsr_verification';
    public const AWAITING_CUSTOMER_CONFIRMATION = 'awaiting_customer_confirmation';
    public const READY_FOR_CLOSURE = 'ready_for_closure';
    public const CLOSED = 'closed';
    public const REOPENED = 'reopened';
    public const CANCELLED = 'cancelled';

    public const LABELS = [
        self::NEW => ['New', 'danger'],
        self::ACKNOWLEDGED => ['Acknowledged', 'info'],
        self::AWAITING_ASSIGNMENT => ['Awaiting Assignment', 'warning'],
        self::ASSIGNED => ['Assigned', 'primary'],
        self::ACCEPTED => ['Accepted', 'primary'],
        self::SCHEDULED => ['Scheduled', 'primary'],
        self::IN_PROGRESS => ['In Progress', 'indigo'],
        self::PENDING => ['Pending', 'orange'],
        self::RESOLVED => ['Resolved', 'teal'],
        self::AWAITING_FSR_VERIFICATION => ['Awaiting FSR Verification', 'purple'],
        self::AWAITING_CUSTOMER_CONFIRMATION => ['Awaiting Customer Confirmation', 'purple'],
        self::READY_FOR_CLOSURE => ['Ready for Closure', 'success'],
        self::CLOSED => ['Closed', 'secondary'],
        self::REOPENED => ['Reopened', 'danger'],
        self::CANCELLED => ['Cancelled', 'dark'],
    ];

    /** Statuses that count as "open" (not closed or cancelled). */
    public const OPEN = [
        self::NEW, self::ACKNOWLEDGED, self::AWAITING_ASSIGNMENT, self::ASSIGNED, self::ACCEPTED, self::SCHEDULED,
        self::IN_PROGRESS, self::PENDING, self::RESOLVED, self::AWAITING_FSR_VERIFICATION,
        self::AWAITING_CUSTOMER_CONFIRMATION, self::READY_FOR_CLOSURE, self::REOPENED,
    ];

    /** Statuses in which a coordinator may (re)assign an engineer. */
    public const ASSIGNABLE = [
        self::ACKNOWLEDGED, self::AWAITING_ASSIGNMENT, self::ASSIGNED, self::ACCEPTED, self::SCHEDULED,
        self::PENDING, self::REOPENED,
    ];

    public static function label(?string $status): string
    {
        return self::LABELS[$status][0] ?? ucfirst((string) $status);
    }

    public static function color(?string $status): string
    {
        return self::LABELS[$status][1] ?? 'secondary';
    }

    public static function badge(?string $status): string
    {
        return '<span class="badge status-'.e(self::color($status)).'">'.e(self::label($status)).'</span>';
    }

    public static function options(): array
    {
        return array_map(fn ($v) => $v[0], self::LABELS);
    }
}
