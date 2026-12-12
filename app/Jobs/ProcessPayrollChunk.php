<?php

namespace App\Jobs;

use App\Models\PayrollRun;
use App\Services\PayrollService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Large payrolls are calculated in the background, 100 people per job (cPanel cron runs the queue every minute). */
class ProcessPayrollChunk implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public function __construct(public int $runId, public array $ids, public bool $last) {}

    public function handle(): void
    {
        $run = PayrollRun::withoutGlobalScopes()->find($this->runId);
        if (! $run || $run->status !== 'processing') {
            return;
        }
        $svc = new PayrollService($run);
        $svc->processChunk($this->ids);
        if ($this->last) {
            $svc->finish();
        }
    }
}
