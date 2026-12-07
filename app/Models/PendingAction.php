<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PendingAction extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_open' => 'boolean', 'expected_resolution_date' => 'date', 'next_customer_update_date' => 'date',
        'last_reminded_at' => 'datetime', 'closed_at' => 'datetime',
    ];

    public function ticket(): BelongsTo { return $this->belongsTo(ServiceTicket::class, 'service_ticket_id'); }
    public function reason(): BelongsTo { return $this->belongsTo(Lookup::class, 'reason_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    public function isOverdue(): bool
    {
        return $this->is_open && $this->expected_resolution_date && $this->expected_resolution_date->endOfDay()->isPast();
    }
}
