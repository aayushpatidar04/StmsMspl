<?php

namespace App\Models;

use App\Support\TicketStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceTicket extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'received_at' => 'datetime',
        'registered_at' => 'datetime',
        'acknowledged_at' => 'datetime',
        'expected_next_update_at' => 'datetime',
        'resolved_at' => 'datetime',
        'customer_confirmed_at' => 'datetime',
        'closed_at' => 'datetime',
        'pm_due_date' => 'date',
        'remote_resolution' => 'boolean',
        'billing_handover' => 'boolean',
        'principal_claim_handover' => 'boolean',
        'registered_publicly' => 'boolean',
        'extra_fields' => 'array',
    ];

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function source(): BelongsTo { return $this->belongsTo(Lookup::class, 'source_id'); }
    public function category(): BelongsTo { return $this->belongsTo(Lookup::class, 'category_id'); }
    public function priority(): BelongsTo { return $this->belongsTo(Lookup::class, 'priority_id'); }
    public function coverage(): BelongsTo { return $this->belongsTo(Lookup::class, 'coverage_id'); }
    public function salesperson(): BelongsTo { return $this->belongsTo(Salesperson::class); }
    public function registeredBy(): BelongsTo { return $this->belongsTo(User::class, 'registered_by'); }
    public function acknowledgedBy(): BelongsTo { return $this->belongsTo(User::class, 'acknowledged_by'); }
    public function closedBy(): BelongsTo { return $this->belongsTo(User::class, 'closed_by'); }
    public function confirmedBy(): BelongsTo { return $this->belongsTo(User::class, 'confirmed_by'); }

    public function products(): HasMany { return $this->hasMany(ServiceTicketProduct::class, 'service_ticket_id')->orderBy('id'); }
    public function attachments(): HasMany { return $this->hasMany(TicketAttachment::class); }
    public function communications(): HasMany { return $this->hasMany(TicketCommunication::class)->latest(); }
    public function statusHistory(): HasMany { return $this->hasMany(TicketStatusHistory::class)->orderBy('id'); }
    public function assignments(): HasMany { return $this->hasMany(TicketAssignment::class)->orderBy('id'); }
    public function visits(): HasMany { return $this->hasMany(ServiceVisit::class)->orderBy('visit_no'); }
    public function fsrAttachments(): HasMany { return $this->hasMany(FsrAttachment::class); }
    public function pendingActions(): HasMany { return $this->hasMany(PendingAction::class)->latest(); }
    public function escalations(): HasMany { return $this->hasMany(EscalationHistory::class)->orderBy('level'); }
    public function notificationLogs(): HasMany { return $this->hasMany(NotificationLog::class)->latest(); }
    public function timestampCorrections(): HasMany { return $this->hasMany(TimestampCorrection::class)->latest(); }

    public function currentAssignment(): HasOne
    {
        return $this->hasOne(TicketAssignment::class)->whereIn('status', ['active', 'accepted'])->latestOfMany();
    }

    public function openPendingAction(): HasOne
    {
        return $this->hasOne(PendingAction::class)->where('is_open', true)->latestOfMany();
    }

    public function latestVisit(): HasOne
    {
        return $this->hasOne(ServiceVisit::class)->latestOfMany('visit_no');
    }

    /** Restrict to branches visible to the user. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        $ids = $user->accessibleBranchIds();

        return $ids === null ? $q : $q->whereIn('branch_id', $ids ?: [0]);
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereIn('status', TicketStatus::OPEN);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, TicketStatus::OPEN, true);
    }

    public function requiresSiteVisit(): bool
    {
        if ($this->remote_resolution) {
            return false;
        }

        return $this->category?->requires_site_visit ?? true;
    }

    public function productSummary(): string
    {
        $products = $this->relationLoaded('products') ? $this->getRelation('products') : $this->products()->get();
        $summaries = $products->map(fn (ServiceTicketProduct $product) => $product->summary())->filter()->all();

        if (! $summaries) {
            $legacy = trim(implode(' ', array_filter([$this->product_make, $this->product_model, $this->product_capacity])));

            return $legacy ?: '—';
        }

        return implode(', ', $summaries);
    }

    public function serialSummary(): string
    {
        $products = $this->relationLoaded('products') ? $this->getRelation('products') : $this->products()->get();
        $serials = $products->pluck('serial_number')->filter()->all();

        if (! $serials && $this->serial_number) {
            $serials[] = $this->serial_number;
        }

        return implode(', ', $serials);
    }

    public function salesRecipients(): array
    {
        $list = [];
        if ($this->salesperson && $this->salesperson->is_active && $this->salesperson->notify_ticket_updates) {
            $list[$this->salesperson->email] = $this->salesperson->name;
        }
        foreach (preg_split('/[\s,;]+/', (string) $this->extra_recipients, -1, PREG_SPLIT_NO_EMPTY) as $email) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $list[$email] = $list[$email] ?? $email;
            }
        }

        return $list;
    }

    public function mapsUrl(): string
    {
        return 'https://www.google.com/maps/dir/?api=1&destination='.urlencode($this->site_address.', '.$this->city.' '.$this->pin_code);
    }
}
