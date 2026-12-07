<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkingSchedule extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['is_working' => 'boolean'];

    public const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
}
