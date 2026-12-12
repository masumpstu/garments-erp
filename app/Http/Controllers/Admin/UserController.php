<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Factory;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $r)
    {
        $q = User::with('role', 'company', 'factory', 'unit')->latest('id');
        if (! auth()->user()->isSuperAdmin()) {
            $q->where('company_id', company_id());
        }
        if ($s = $r->q) {
            $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")->orWhere('username', 'like', "%$s%")->orWhere('phone', 'like', "%$s%"));
        }
        if ($r->role_id) {
            $q->where('role_id', $r->role_id);
        }

        return view('admin.users', ['users' => $q->paginate(25)->withQueryString(), 'roles' => Role::pluck('name', 'id')]);
    }

    public function create()
    {
        return view('admin.user-form', $this->formData(new User(['is_active' => true, 'locale' => 'bn'])));
    }

    public function edit(User $user)
    {
        $this->guard($user);

        return view('admin.user-form', $this->formData($user));
    }

    public function store(Request $r)
    {
        $data = $this->validated($r);
        $data['password_changed_at'] = now();
        User::create($data);

        return redirect()->route('users.index')->with('ok', __('User created.'));
    }

    public function update(Request $r, User $user)
    {
        $this->guard($user);
        $data = $this->validated($r, $user);
        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password_changed_at'] = null; // force change on next login when expiry is enabled
        }
        $user->update($data);

        return redirect()->route('users.index')->with('ok', __('User updated.'));
    }

    public function destroy(User $user)
    {
        $this->guard($user);
        abort_if($user->id === auth()->id(), 422, __('You cannot delete yourself.'));
        $user->delete();

        return back()->with('ok', __('User deleted.'));
    }

    protected function guard(User $user): void
    {
        abort_unless(auth()->user()->isSuperAdmin() || $user->company_id === company_id(), 403);
        abort_if($user->isSuperAdmin() && ! auth()->user()->isSuperAdmin(), 403);
    }

    protected function formData(User $user): array
    {
        $roles = Role::orderBy('id')->get();
        if (! auth()->user()->isSuperAdmin()) {
            $roles = $roles->where('slug', '!=', 'super-admin');
        }

        return [
            'user' => $user,
            'roles' => $roles->pluck('name', 'id'),
            'companies' => Company::pluck('name', 'id'),
            'factories' => Factory::pluck('name', 'id'),
            'units' => Unit::pluck('name', 'id'),
            'employees' => Employee::active()->orderBy('employee_code')->get()->pluck('label', 'id'),
        ];
    }

    protected function validated(Request $r, ?User $user = null): array
    {
        $data = $r->validate([
            'name' => 'required|max:190',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user?->id)],
            'username' => ['nullable', 'alpha_dash', Rule::unique('users')->ignore($user?->id)],
            'phone' => 'nullable|max:20',
            'role_id' => 'required|exists:roles,id',
            'company_id' => 'nullable|exists:companies,id',
            'factory_id' => 'nullable|exists:factories,id',
            'unit_id' => 'nullable|exists:units,id',
            'employee_id' => 'nullable|exists:employees,id',
            'locale' => 'required|in:bn,en',
            'is_active' => 'boolean',
            'password' => array_merge([$user ? 'nullable' : 'required', 'confirmed'], [password_rule()]),
        ]);
        if (! auth()->user()->isSuperAdmin()) {
            $data['company_id'] = company_id();
            abort_if(Role::find($data['role_id'])?->slug === 'super-admin', 403);
        }
        $data['company_id'] ??= company_id();
        $data['is_active'] = $r->boolean('is_active');

        return $data;
    }
}
