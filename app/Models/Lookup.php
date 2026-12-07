<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Lookup extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'requires_site_visit' => 'boolean'];

    public function scopeOfType(Builder $q, string $type): Builder
    {
        return $q->where('type', $type)->orderBy('sort_order')->orderBy('name');
    }

    public static function options(string $type, bool $activeOnly = true): Collection
    {
        return static::ofType($type)->when($activeOnly, fn ($q) => $q->where('is_active', true))->get();
    }

    public static function idFor(string $type, string $code): ?int
    {
        return static::where('type', $type)->where('code', $code)->value('id');
    }
}
