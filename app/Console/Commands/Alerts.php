<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\User;
use App\Services\AlertService;
use App\Services\SmsService;
use Illuminate\Console\Command;

/** Daily 8 AM: refresh the alert list for every company and, if set up, text a short summary to the managers. */
class Alerts extends Command
{
    protected $signature = 'erp:alerts {--no-sms : Only refresh, do not send SMS}';

    protected $description = 'Check TNA delays, expiring documents, low stock, OT red flags, LC and shipment dates';

    public function handle(): int
    {
        foreach (Company::all() as $c) {
            $user = User::where('company_id', $c->id)->where('is_active', true)->orderBy('id')->first()
                ?? User::whereNull('company_id')->where('is_active', true)->orderBy('id')->first();
            if (! $user) {
                continue;
            }
            app()->instance('erp.company_id', $c->id);
            auth()->setUser($user);
            app()->setLocale('bn');
            $alerts = AlertService::all();
            cache()->put('alerts:'.$c->id.':bn', $alerts->all(), 300);
            $this->info($c->name.': '.$alerts->count().' alert(s)');
            foreach ($alerts as $x) {
                $this->line('  ['.$x['level'].'] '.$x['title'].': '.$x['count']);
            }
            $to = array_filter(array_map('trim', explode(',', (string) setting('alert_sms_to'))));
            if ($to && $alerts->isNotEmpty() && ! $this->option('no-sms') && setting('sms_enabled')) {
                $msg = $c->short_code.' '.fdate(now()).': '.$alerts->take(5)->map(fn ($x) => $x['title'].' '.bn_digits($x['count'], true))->implode('; ');
                foreach ($to as $phone) {
                    SmsService::send($phone, mb_substr($msg, 0, 300));
                }
            }
        }
        app()->forgetInstance('erp.company_id');
        auth()->forgetUser();

        return self::SUCCESS;
    }
}
