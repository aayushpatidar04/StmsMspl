<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Salesperson extends Model
{
    protected $table = 'salespersons';

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'notify_ticket_updates' => 'boolean', 'receive_summary' => 'boolean'];

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function tickets(): HasMany { return $this->hasMany(ServiceTicket::class); }

    public function scopeActive(Builder $q): Builder { return $q->where('is_active', true); }
}
