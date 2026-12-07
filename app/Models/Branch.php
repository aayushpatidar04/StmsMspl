<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function coordinator(): BelongsTo { return $this->belongsTo(User::class, 'coordinator_id'); }
    public function manager(): BelongsTo { return $this->belongsTo(User::class, 'manager_id'); }
    public function head(): BelongsTo { return $this->belongsTo(User::class, 'head_id'); }
    public function director(): BelongsTo { return $this->belongsTo(User::class, 'director_id'); }
    public function altManager(): BelongsTo { return $this->belongsTo(User::class, 'alt_manager_id'); }
    public function altHead(): BelongsTo { return $this->belongsTo(User::class, 'alt_head_id'); }
    public function altDirector(): BelongsTo { return $this->belongsTo(User::class, 'alt_director_id'); }

    public function users(): BelongsToMany { return $this->belongsToMany(User::class); }
    public function schedules(): HasMany { return $this->hasMany(WorkingSchedule::class)->orderBy('weekday'); }
    public function holidays(): HasMany { return $this->hasMany(Holiday::class); }
    public function engineers(): HasMany { return $this->hasMany(Engineer::class); }

    public function scopeActive(Builder $q): Builder { return $q->where('is_active', true); }

    /** Users responsible for a given escalation level (primary + alternate). */
    public function escalationAuthorities(int $level): array
    {
        $map = [
            1 => ['coordinator'],
            2 => ['manager', 'altManager'],
            3 => ['head', 'altHead'],
            4 => ['director', 'altDirector'],
        ];
        $users = [];
        foreach ($map[$level] ?? [] as $rel) {
            if ($u = $this->{$rel}) {
                $users[$u->id] = $u;
            }
        }
        if ($level === 1) {
            foreach ($this->users()->where('role', 'service_coordinator')->active()->get() as $u) {
                $users[$u->id] = $u;
            }
        }

        return array_values(array_filter($users, fn ($u) => $u->is_active));
    }

    /** Escalation thresholds in working hours, keyed by level. */
    public function escalationHours(): array
    {
        $defaults = setting('escalation_hours') ?: config('stms.defaults.escalation_hours');
        $defaults = array_combine(array_map('intval', array_keys($defaults)), array_values($defaults));
        $rows = EscalationConfig::whereNull('branch_id')->orWhere('branch_id', $this->id)->get()
            ->sortBy(fn ($r) => $r->branch_id === null ? 0 : 1);
        foreach ($rows as $r) {
            $defaults[(int) $r->level] = (float) $r->working_hours;
        }
        ksort($defaults);

        return $defaults;
    }
}
