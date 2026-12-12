<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use App\Services\SetupService;
use Illuminate\Database\Seeder;

/**
 * php artisan db:seed  → base data + demo company (used for local testing; the web installer does the same).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        SetupService::seedRoles();
        $company = Company::firstOrCreate(['name' => 'Demo Apparels Ltd.'], ['name_bn' => 'ডেমো অ্যাপারেলস লিমিটেড', 'short_code' => 'DAL', 'address' => 'Plot 12, BSCIC Industrial Area, Tongi, Gazipur', 'address_bn' => 'প্লট ১২, বিসিক শিল্প এলাকা, টঙ্গী, গাজীপুর', 'phone' => '+880 2 9800000']);
        SetupService::seedCompany($company);
        User::firstOrCreate(['email' => 'admin@demo.test'], [
            'name' => 'Super Admin', 'username' => 'admin', 'password' => 'Admin@12345',
            'role_id' => Role::where('slug', 'super-admin')->value('id'), 'is_active' => true, 'password_changed_at' => now(),
        ]);
        (new DemoSeeder)->runFor($company);
    }
}
