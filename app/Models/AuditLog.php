<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['old_values' => 'array', 'new_values' => 'array'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public static function record(string $action, ?Model $model = null, array $old = [], array $new = [], ?string $actor = null): void
    {
        $user = auth()->user();
        static::create([
            'user_id' => $user?->id,
            'actor_label' => $actor ?? $user?->name ?? 'System',
            'action' => $action,
            'auditable_type' => $model ? class_basename($model) : null,
            'auditable_id' => $model?->getKey(),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip_address' => request()?->ip(),
        ]);
    }
}
