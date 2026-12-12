<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Line;
use App\Models\Order;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seed_builds_the_promised_data_and_every_demo_user_can_log_in(): void
    {
        $this->setUpCompany();
        (new DemoSeeder)->runFor($this->company);

        $this->assertSame(2, Unit::withoutGlobalScopes()->count());
        $this->assertSame(5, Line::query()->count());
        $this->assertSame(200, Employee::withoutGlobalScopes()->where('employee_type', 'worker')->count());
        $this->assertSame(3, Order::withoutGlobalScopes()->count());
        $this->assertSame(0, Employee::withoutGlobalScopes()->where('dob', '>', now()->subYears(18))->count());

        $homes = ['companyadmin' => '/dashboard', 'hrmanager' => '/dashboard', 'hrofficer' => '/dashboard', 'payroll' => '/dashboard',
            'accounts' => '/dashboard', 'merchandiser' => '/dashboard', 'store' => '/dashboard', 'production' => '/dashboard',
            'supervisor' => '/dashboard', 'qc' => '/dashboard', 'worker' => '/my'];
        foreach ($homes as $username => $home) {
            auth()->logout();
            $this->post('/login', ['login' => $username, 'password' => 'Demo@12345'])->assertRedirect($home === '/my' ? route('my.home') : route('dashboard'));
            $this->assertAuthenticatedAs(User::where('username', $username)->first());
            $this->get($home)->assertOk();
        }
    }
}
