<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Holiday extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['date' => 'date'];

    public const TYPES = ['holiday' => 'Holiday (closed)', 'half_day' => 'Half day', 'special_working' => 'Special working day'];

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
}
