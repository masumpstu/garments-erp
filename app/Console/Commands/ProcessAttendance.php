<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Services\AttendanceService;
use Illuminate\Console\Command;

class ProcessAttendance extends Command
{
    protected $signature = 'erp:process-attendance {--days=2 : how many days back from today} {--from=} {--to=}';

    protected $description = 'Build daily attendance (late, absent, OT with red flags) from raw punches';

    public function handle(): int
    {
        $from = $this->option('from') ?: today()->subDays(max(0, (int) $this->option('days') - 1))->toDateString();
        $to = $this->option('to') ?: today()->toDateString();
        foreach (Company::all() as $c) {
            $n = (new AttendanceService($c->id))->process($from, $to);
            $this->info("{$c->name}: {$n} rows ({$from} → {$to})");
        }

        return self::SUCCESS;
    }
}
