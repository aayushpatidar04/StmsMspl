<?php

namespace App\Models;

use App\Support\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'mobile', 'whatsapp', 'role', 'is_active', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class);
    }

    public function getRoleLabelAttribute(): string
    {
        return config('stms.roles.'.$this->role, $this->role);
    }

    public function isCompanyWide(): bool
    {
        return in_array($this->role, config('stms.company_wide_roles'), true);
    }

    /** Branch IDs this user may access, or null for all branches. */
    public function accessibleBranchIds(): ?array
    {
        if ($this->isCompanyWide()) {
            return null;
        }
        $ids = $this->branches()->pluck('branches.id')->all();
        // Also include branches where the user is directly designated
        $direct = Branch::where('coordinator_id', $this->id)->orWhere('manager_id', $this->id)
            ->orWhere('alt_manager_id', $this->id)->pluck('id')->all();

        return array_values(array_unique(array_merge($ids, $direct)));
    }

    public function canAccessBranch(?int $branchId): bool
    {
        $ids = $this->accessibleBranchIds();

        return $ids === null || in_array((int) $branchId, array_map('intval', $ids), true);
    }

    public static function permissionMatrix(): array
    {
        $saved = Settings::get('permissions');

        return is_array($saved) && $saved ? $saved + config('stms.permissions') : config('stms.permissions');
    }

    public function hasAbility(string $ability): bool
    {
        if (! $this->is_active) {
            return false;
        }
        $perms = self::permissionMatrix()[$this->role] ?? [];

        return in_array('*', $perms, true) || in_array($ability, $perms, true);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function whatsappNumber(): ?string
    {
        return $this->whatsapp ?: $this->mobile;
    }
}
