<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlaConfig extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public const METRICS = [
        'acknowledgement' => 'Customer acknowledgement',
        'assignment' => 'Engineer assignment',
        'acceptance' => 'Engineer acceptance',
        'attendance' => 'Site attendance',
        'resolution' => 'Service resolution',
        'fsr_submission' => 'FSR submission',
        'closure' => 'Final ticket closure',
    ];

    public function priority(): BelongsTo { return $this->belongsTo(Lookup::class, 'priority_id'); }
    public function category(): BelongsTo { return $this->belongsTo(Lookup::class, 'category_id'); }
    public function coverage(): BelongsTo { return $this->belongsTo(Lookup::class, 'coverage_id'); }

    /** Most specific active SLA (in working hours) for a ticket & metric. */
    public static function hoursFor(ServiceTicket $t, string $metric): ?float
    {
        $row = static::where('metric', $metric)->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('priority_id')->orWhere('priority_id', $t->priority_id))
            ->where(fn ($q) => $q->whereNull('category_id')->orWhere('category_id', $t->category_id))
            ->where(fn ($q) => $q->whereNull('coverage_id')->orWhere('coverage_id', $t->coverage_id))
            ->get()
            ->sortByDesc(fn ($r) => (int) ! is_null($r->priority_id) + (int) ! is_null($r->category_id) + (int) ! is_null($r->coverage_id))
            ->first();

        return $row ? (float) $row->working_hours : null;
    }
}
