<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TicketAssignment extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'assigned_at' => 'datetime', 'planned_date' => 'date', 'expected_completion_at' => 'datetime',
        'accepted_at' => 'datetime', 'declined_at' => 'datetime',
    ];

    public const KINDS = ['initial' => 'Initial assignment', 'reassignment' => 'Reassignment', 'reschedule' => 'Reschedule', 'next_visit' => 'Next visit'];

    public function ticket(): BelongsTo { return $this->belongsTo(ServiceTicket::class, 'service_ticket_id'); }
    public function engineer(): BelongsTo { return $this->belongsTo(Engineer::class); }
    public function supportEngineer(): BelongsTo { return $this->belongsTo(Engineer::class, 'support_engineer_id'); }
    public function assignedBy(): BelongsTo { return $this->belongsTo(User::class, 'assigned_by'); }
    public function visit(): HasOne { return $this->hasOne(ServiceVisit::class); }

    public function plannedAt(): ?\Illuminate\Support\Carbon
    {
        if (! $this->planned_date) {
            return null;
        }

        return $this->planned_date->copy()->setTimeFromTimeString($this->planned_time ?: '10:00:00');
    }
}
