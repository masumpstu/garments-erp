<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

class Role extends BaseModel
{
    protected $casts = ['is_system' => 'boolean'];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function permissionList(): array
    {
        return DB::table('role_permissions')->where('role_id', $this->id)->pluck('permission')->all();
    }

    public function syncPermissions(array $perms): void
    {
        $old = $this->permissionList();
        DB::table('role_permissions')->where('role_id', $this->id)->delete();
        DB::table('role_permissions')->insert(array_map(fn ($p) => ['role_id' => $this->id, 'permission' => $p], array_values(array_unique($perms))));
        AuditLog::create([
            'user_id' => auth()->id(), 'company_id' => null, 'auditable_type' => 'Role', 'auditable_id' => $this->id,
            'event' => 'permissions', 'old_values' => json_encode($old), 'new_values' => json_encode(array_values($perms)),
            'ip' => request()?->ip(), 'created_at' => now(),
        ]);
    }

    /** Expand patterns such as "payroll.*", "*" and "!system.run" to concrete permission keys. */
    public static function expand(array $patterns): array
    {
        $all = [];
        foreach (config('erp.modules') as $mod => $actions) {
            foreach ($actions as $a) {
                $all[] = "$mod.$a";
            }
        }
        $out = [];
        foreach ($patterns as $p) {
            if (str_starts_with($p, '!')) {
                continue;
            }
            foreach ($all as $perm) {
                if ($p === '*' || $p === $perm || (str_ends_with($p, '.*') && str_starts_with($perm, substr($p, 0, -1)))) {
                    $out[] = $perm;
                }
            }
        }
        foreach ($patterns as $p) {
            if (str_starts_with($p, '!')) {
                $out = array_diff($out, [substr($p, 1)]);
            }
        }

        return array_values(array_unique($out));
    }
}
