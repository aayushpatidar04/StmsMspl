<?php

namespace App\Models;

use App\Support\TicketStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Engineer extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public const AVAILABILITY = [
        'available' => 'Available', 'busy' => 'Busy', 'on_leave' => 'On Leave', 'unavailable' => 'Unavailable',
    ];

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function reportingManager(): BelongsTo { return $this->belongsTo(User::class, 'reporting_manager_id'); }
    public function assignments(): HasMany { return $this->hasMany(TicketAssignment::class); }
    public function visits(): HasMany { return $this->hasMany(ServiceVisit::class); }

    public function scopeActive(Builder $q): Builder { return $q->where('is_active', true); }

    public function whatsappNumber(): string { return $this->whatsapp ?: $this->mobile; }

    /** Active (current) assignments on open tickets - for coordinator reference only. */
    public function openAssignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class)
            ->whereIn('status', ['active', 'accepted'])
            ->whereHas('ticket', fn ($q) => $q->whereIn('status', TicketStatus::OPEN));
    }
}
