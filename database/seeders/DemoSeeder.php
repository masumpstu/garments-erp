<?php

namespace Database\Seeders;

use App\Models\Company;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->runFor(Company::firstOrFail());
    }

    public function runFor(Company $company): void
    {
        // filled in step 10
    }
}
