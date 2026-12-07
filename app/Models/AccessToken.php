<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccessToken extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'expires_at' => 'datetime', 'revoked_at' => 'datetime', 'otp_expires_at' => 'datetime', 'last_used_at' => 'datetime',
    ];

    public function ticket(): BelongsTo { return $this->belongsTo(ServiceTicket::class, 'service_ticket_id'); }
    public function engineer(): BelongsTo { return $this->belongsTo(Engineer::class); }
    public function assignment(): BelongsTo { return $this->belongsTo(TicketAssignment::class, 'ticket_assignment_id'); }

    public function isUsable(): bool
    {
        return ! $this->revoked_at && $this->expires_at->isFuture();
    }
}
