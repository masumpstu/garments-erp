<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Key/value settings stored in the `settings` table with editable defaults.
 */
class Settings
{
    protected static ?array $values = null;

    public static function defaults(): array
    {
        return [
            // general
            'app_name' => 'Garments ERP',
            'app_name_bn' => 'গার্মেন্টস ইআরপি',
            'locale_default' => 'bn',
            'numerals_default' => 'bn',
            'show_bangabda' => '1',
            'date_format' => 'd M Y',
            'currency_symbol' => '৳',
            // appearance
            'theme' => 'jamdani',
            'primary_color' => '#0f766e',
            'accent_color' => '#b45309',
            'bg_color' => '#faf7f0',
            'surface_color' => '#ffffff',
            'text_color' => '#1f2937',
            'heading_font' => 'hind-siliguri',
            'body_font' => 'tiro-bangla',
            'font_size_desktop' => '16',
            'font_size_mobile' => '15',
            'line_height' => '1.75',
            'heading_line_height' => '1.4',
            'radius' => '12',
            'dark_mode_default' => '0',
            'logo' => '',
            'favicon' => '',
            'login_image' => '',
            'login_title' => 'স্বাগতম',
            'login_subtitle' => 'আপনার অ্যাকাউন্টে লগইন করুন',
            // rules: attendance & OT
            'weekend_days' => '5', // 0=Sun ... 5=Fri, 6=Sat (comma separated)
            'ot_divisor' => '208',
            'ot_multiplier' => '2',
            'ot_daily_limit_hours' => '2',
            'ot_weekly_limit_hours' => '12',
            'ot_requires_approval' => '1',
            'ot_min_minutes' => '0',
            'weekend_work_as_ot' => '1',
            'late_grace_minutes' => '10',
            // payroll
            'month_days_basis' => 'calendar', // calendar or 30
            'absent_deduction_basis' => 'basic',
            'absent_divisor' => '30',
            'attendance_bonus_amount' => '500',
            'attendance_bonus_max_late' => '2',
            'attendance_bonus_allow_leave' => '0',
            'night_allowance_amount' => '50',
            'night_allowance_after' => '22:00',
            'tiffin_amount' => '40',
            'tiffin_after' => '19:30',
            'holiday_pay_basis' => 'gross',
            'holiday_pay_multiplier' => '1',
            'stamp_amount' => '10',
            'stamp_min_net' => '0',
            'increment_percent' => '5',
            'piece_rate_topup' => '1',
            'payroll_sync_limit' => '400',
            // default salary split used only by the "auto split" helper (verify with the gazette)
            'split_medical' => '750',
            'split_conveyance' => '450',
            'split_food' => '1250',
            'split_house_rent_pct' => '50',
            // HR rules
            'min_age' => '18',
            'probation_months_worker' => '3',
            'probation_months_staff' => '6',
            'retirement_age' => '60',
            // final settlement rules (days of basic per completed year of service)
            'sb_resignation_5_10' => '14',
            'sb_resignation_10_plus' => '30',
            'sb_termination' => '30',
            'sb_discharge' => '30',
            'sb_retirement' => '30',
            'sb_death' => '30',
            'sb_death_min_years' => '2',
            'notice_days_resignation' => '60',
            'notice_days_termination' => '120',
            'el_encash_basis' => 'gross',
            // production, commercial, accounts
            'line_target_efficiency' => '65',
            'tna_alert_days' => '3',
            'usd_rate' => '122',
            'eur_rate' => '132',
            'doc_expiry_alert_days' => '30',
            'fire_drill_interval_days' => '90',
            'alert_sms_to' => '',
            // sms
            'sms_enabled' => '0',
            'sms_api_url' => '',
            'sms_api_key' => '',
            'sms_sender_id' => '',
            'sms_method' => 'GET',
            'sms_on_payroll' => '1',
            'sms_on_leave' => '1',
            'sms_template_payroll' => '{name}, {month} মাসের বেতন {net} টাকা প্রস্তুত।',
            'sms_template_leave' => '{name}, আপনার {type} ছুটি ({from} - {to}) {status} হয়েছে।',
            // security
            'password_min_length' => '8',
            'password_require_mixed' => '1',
            'password_expiry_days' => '0',
            'backup_keep' => '7',
        ];
    }

    public static function all(): array
    {
        if (static::$values === null) {
            $stored = [];
            try {
                if (installed()) {
                    $stored = Cache::rememberForever('erp_settings', fn () => DB::table('settings')->pluck('value', 'key')->all());
                }
            } catch (\Throwable $e) {
                $stored = [];
            }
            static::$values = array_merge(static::defaults(), $stored);
        }

        return static::$values;
    }

    public static function get(string $key, $default = null)
    {
        $all = static::all();

        return array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '' ? $all[$key] : ($default ?? ($all[$key] ?? null));
    }

    public static function set(array $values): void
    {
        foreach ($values as $k => $v) {
            DB::table('settings')->updateOrInsert(['key' => $k], ['value' => is_array($v) ? json_encode($v) : $v, 'updated_at' => now()]);
        }
        static::flush();
    }

    public static function forget(array $keys): void
    {
        DB::table('settings')->whereIn('key', $keys)->delete();
        static::flush();
    }

    public static function flush(): void
    {
        Cache::forget('erp_settings');
        static::$values = null;
    }
}
