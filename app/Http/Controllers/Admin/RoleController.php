<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::withCount('users')->orderBy('id')->get();
        $perms = [];
        foreach ($roles as $r) {
            $perms[$r->id] = $r->permissionList();
        }

        return view('admin.roles', ['roles' => $roles, 'perms' => $perms, 'modules' => config('erp.modules')]);
    }

    public function store(Request $r)
    {
        $data = $r->validate(['name' => 'required|max:100']);
        $role = Role::create(['name' => $data['name'], 'slug' => \Str::slug($data['name']).'-'.substr(uniqid(), -4), 'is_system' => false]);
        if ($r->filled('copy_from')) {
            $role->syncPermissions(Role::findOrFail($r->copy_from)->permissionList());
        }

        return back()->with('ok', __('Role created.'));
    }

    public function update(Request $r)
    {
        $matrix = $r->input('perm', []);
        foreach (Role::all() as $role) {
            if ($role->slug === 'super-admin') {
                continue; // always full access
            }
            $new = array_keys($matrix[$role->id] ?? []);
            if ($role->permissionList() != $new) {
                $role->syncPermissions($new);
            }
        }

        return back()->with('ok', __('Permissions saved.'));
    }

    public function destroy(Role $role)
    {
        if ($role->is_system || $role->users()->exists()) {
            return back()->with('err', __('System roles and roles with users cannot be deleted.'));
        }
        $role->delete();

        return back()->with('ok', __('Role deleted.'));
    }
}
