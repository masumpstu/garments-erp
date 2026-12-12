<?php

namespace Tests;

use App\Models\Company;
use App\Models\User;
use App\Services\SetupService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected Company $company;

    protected User $admin;

    /** Fresh company with default roles, leave types, wage grades, shifts and accounts. */
    protected function setUpCompany(): void
    {
        SetupService::seedRoles();
        $this->company = Company::create(['name' => 'Test Apparels', 'name_bn' => 'টেস্ট অ্যাপারেলস', 'code' => 'TA']);
        SetupService::seedCompany($this->company);
        $this->admin = User::create([
            'company_id' => $this->company->id, 'name' => 'Admin', 'username' => 'admin', 'email' => 'admin@test.test',
            'password' => 'Admin@12345', 'role_id' => \App\Models\Role::where('slug', 'super-admin')->value('id'),
            'is_active' => true, 'password_changed_at' => now(),
        ]);
    }
}
