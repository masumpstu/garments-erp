<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Auditable, HasFactory, Notifiable;

    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token'];

    protected ?array $permissionCache = null;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function factory()
    {
        return $this->belongsTo(Factory::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class)->withoutGlobalScopes();
    }

    public function isSuperAdmin(): bool
    {
        return $this->role?->slug === 'super-admin';
    }

    public function permissions(): array
    {
        if ($this->permissionCache === null) {
            $this->permissionCache = $this->role ? $this->role->permissionList() : [];
        }

        return $this->permissionCache;
    }

    public function hasPermission(string $perm): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }
        $list = $this->permissions();
        if (in_array($perm, $list, true)) {
            return true;
        }
        // "module" alone means any action on module
        if (! str_contains($perm, '.')) {
            foreach ($list as $p) {
                if (str_starts_with($p, $perm.'.')) {
                    return true;
                }
            }
        }

        return false;
    }

    public function getLabelAttribute(): string
    {
        return $this->name;
    }
}
