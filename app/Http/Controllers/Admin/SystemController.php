<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BackupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Buttons that replace terminal commands on shared hosting.
 */
class SystemController extends Controller
{
    protected array $commands = [
        'migrate' => ['Run database updates (migrate)', 'migrate', ['--force' => true]],
        'optimize-clear' => ['Clear all cache', 'optimize:clear', []],
        'optimize' => ['Cache config & routes (faster)', 'optimize', []],
        'view-clear' => ['Clear compiled views', 'view:clear', []],
        'storage-link' => ['Create storage link', 'storage:link', []],
        'queue-work' => ['Process pending background jobs now', 'queue:work', ['--stop-when-empty' => true, '--tries' => 3, '--max-time' => 50]],
        'queue-retry' => ['Retry failed jobs', 'queue:retry', ['id' => ['all']]],
        'schedule-run' => ['Run scheduled tasks now', 'schedule:run', []],
    ];

    public function index()
    {
        $pending = 0;
        $failed = 0;
        try {
            $pending = DB::table('jobs')->count();
            $failed = DB::table('failed_jobs')->count();
        } catch (\Throwable $e) {
        }
        $info = [
            'PHP' => PHP_VERSION,
            'Laravel' => app()->version(),
            'ERP version' => config('erp.version'),
            'Database' => DB::connection()->getDriverName(),
            'Timezone' => config('app.timezone'),
            'Storage link' => file_exists(public_path('storage')) ? __('Yes') : __('No (fallback route is serving files)'),
            'Pending jobs' => $pending,
            'Failed jobs' => $failed,
            'Last cron run' => cache('last_schedule_run') ?: __('Never — add the cron job'),
        ];

        return view('admin.system', ['commands' => $this->commands, 'info' => $info, 'backups' => BackupService::list()]);
    }

    public function run(Request $r, string $cmd)
    {
        abort_unless(isset($this->commands[$cmd]), 404);
        [$label, $artisan, $args] = $this->commands[$cmd];
        @set_time_limit(300);
        try {
            Artisan::call($artisan, $args);
            $out = trim(Artisan::output()) ?: __('Done.');
        } catch (\Throwable $e) {
            return back()->with('err', $e->getMessage());
        }

        return back()->with('ok', __($label).': '.\Str::limit($out, 400));
    }

    public function backup()
    {
        try {
            $f = BackupService::run();
        } catch (\Throwable $e) {
            return back()->with('err', $e->getMessage());
        }

        return back()->with('ok', __('Backup created: ').basename($f));
    }

    public function download(string $file)
    {
        $path = BackupService::dir().'/'.basename($file);
        abort_unless(is_file($path), 404);

        return response()->download($path);
    }

    public function deleteBackup(string $file)
    {
        @unlink(BackupService::dir().'/'.basename($file));

        return back()->with('ok', __('Backup deleted.'));
    }
}
