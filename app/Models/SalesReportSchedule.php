<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesReportSchedule extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean', 'attach_excel' => 'boolean', 'send_to_salespersons' => 'boolean',
        'send_to_managers' => 'boolean', 'last_sent_at' => 'datetime',
    ];

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
}
