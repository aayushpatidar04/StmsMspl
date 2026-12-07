<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceVisit extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'travel_started_at' => 'datetime', 'started_at' => 'datetime', 'ended_at' => 'datetime',
        'submitted_at' => 'datetime', 'fsr_first_uploaded_at' => 'datetime',
    ];

    public function ticket(): BelongsTo { return $this->belongsTo(ServiceTicket::class, 'service_ticket_id'); }
    public function assignment(): BelongsTo { return $this->belongsTo(TicketAssignment::class, 'ticket_assignment_id'); }
    public function engineer(): BelongsTo { return $this->belongsTo(Engineer::class); }
    public function pendingReason(): BelongsTo { return $this->belongsTo(Lookup::class, 'pending_reason_id'); }
    public function participants(): HasMany { return $this->hasMany(VisitParticipant::class); }
    public function updates(): HasMany { return $this->hasMany(VisitUpdate::class)->orderBy('id'); }
    public function fsrs(): HasMany { return $this->hasMany(FsrAttachment::class)->orderBy('version')->orderBy('id'); }

    public function currentFsrs(): HasMany
    {
        return $this->hasMany(FsrAttachment::class)->whereIn('status', ['submitted', 'verified']);
    }

    public function siteMinutes(): ?int
    {
        return $this->started_at && $this->ended_at ? (int) $this->started_at->diffInMinutes($this->ended_at) : null;
    }

    public function travelMinutes(): ?int
    {
        return $this->travel_started_at && $this->started_at ? (int) $this->travel_started_at->diffInMinutes($this->started_at) : null;
    }

    public function attendanceDelayMinutes(): ?int
    {
        $planned = $this->assignment?->plannedAt();

        return $planned && $this->started_at ? (int) $planned->diffInMinutes($this->started_at, false) : null;
    }

    public function fsrDelayMinutes(): ?int
    {
        return $this->ended_at && $this->fsr_first_uploaded_at
            ? max(0, (int) $this->ended_at->diffInMinutes($this->fsr_first_uploaded_at, false)) : null;
    }

    public function outcomeLabel(): string
    {
        return config('stms.visit_outcomes.'.$this->outcome, '—');
    }
}
