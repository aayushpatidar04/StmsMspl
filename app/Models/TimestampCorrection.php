<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimestampCorrection extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['old_value' => 'datetime', 'new_value' => 'datetime'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
