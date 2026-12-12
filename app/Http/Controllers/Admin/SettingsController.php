<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomFont;
use App\Support\Settings;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    /** Settings grouped by tab: key => [label, type, options/help] */
    public static function groups(): array
    {
        $yn = ['1' => __('Yes'), '0' => __('No')];

        return [
            'general' => ['General', [
                'app_name' => ['Software name (English)', 'text'],
                'app_name_bn' => ['Software name (Bangla)', 'text'],
                'locale_default' => ['Default language', 'select', ['bn' => 'বাংলা', 'en' => 'English']],
                'numerals_default' => ['Default numerals', 'select', ['bn' => '১২৩ বাংলা', 'en' => '123 English']],
                'show_bangabda' => ['Show Bangla date (Bangabda) beside dates', 'select', $yn],
                'currency_symbol' => ['Currency symbol', 'text'],
            ]],
            'rules' => ['Attendance & OT rules', [
                'weekend_days' => ['Weekly holiday (0=Sun … 5=Fri, 6=Sat; comma separated)', 'text'],
                'late_grace_minutes' => ['Late grace (minutes)', 'number'],
                'ot_divisor' => ['OT divisor (Basic ÷ ?)', 'number'],
                'ot_multiplier' => ['OT multiplier', 'number'],
                'ot_daily_limit_hours' => ['Daily OT limit (hours) — beyond this is red-flagged', 'number'],
                'ot_weekly_limit_hours' => ['Weekly OT limit (hours) — beyond this is red-flagged', 'number'],
                'ot_requires_approval' => ['OT needs pre-approval (otherwise flagged)', 'select', $yn],
                'weekend_work_as_ot' => ['Count weekly-holiday work as OT', 'select', $yn],
            ]],
            'payroll' => ['Payroll rules', [
                'absent_deduction_basis' => ['Absent deduction on', 'select', ['basic' => __('Basic'), 'gross' => __('Gross')]],
                'absent_divisor' => ['Absent deduction divisor (days)', 'number'],
                'attendance_bonus_amount' => ['Attendance bonus (Tk)', 'number'],
                'attendance_bonus_max_late' => ['Max late days to still get attendance bonus', 'number'],
                'attendance_bonus_allow_leave' => ['Attendance bonus allowed with leave', 'select', $yn],
                'night_allowance_amount' => ['Night allowance per night (Tk)', 'number'],
                'night_allowance_after' => ['Night allowance when working after', 'time'],
                'tiffin_amount' => ['Tiffin allowance per day (Tk)', 'number'],
                'tiffin_after' => ['Tiffin when working after', 'time'],
                'holiday_pay_basis' => ['Holiday/weekend duty pay basis', 'select', ['gross' => __('Gross'), 'basic' => __('Basic')]],
                'holiday_pay_multiplier' => ['Holiday duty pay multiplier (per day)', 'number'],
                'stamp_amount' => ['Revenue stamp (Tk)', 'number'],
                'increment_percent' => ['Annual increment (% of basic)', 'number'],
                'piece_rate_topup' => ['Top up piece-rate workers to minimum wage', 'select', $yn],
                'payroll_sync_limit' => ['Process payroll in background above this many employees', 'number'],
                'split_house_rent_pct' => ['Auto split helper: house rent % of basic', 'number'],
                'split_medical' => ['Auto split helper: medical (Tk)', 'number'],
                'split_conveyance' => ['Auto split helper: conveyance (Tk)', 'number'],
                'split_food' => ['Auto split helper: food (Tk)', 'number'],
            ]],
            'hr' => ['HR & final settlement', [
                'min_age' => ['Minimum joining age', 'number'],
                'probation_months_worker' => ['Probation (months) — worker', 'number'],
                'probation_months_staff' => ['Probation (months) — staff', 'number'],
                'retirement_age' => ['Retirement age', 'number'],
                'sb_resignation_5_10' => ['Resignation, 5–10 years: days of basic per year', 'number'],
                'sb_resignation_10_plus' => ['Resignation, 10+ years: days of basic per year', 'number'],
                'sb_termination' => ['Termination: days of basic per year', 'number'],
                'sb_discharge' => ['Discharge: days of basic per year', 'number'],
                'sb_retirement' => ['Retirement: days of basic per year', 'number'],
                'sb_death' => ['Death: days of basic per year', 'number'],
                'sb_death_min_years' => ['Death benefit minimum service (years)', 'number'],
                'notice_days_resignation' => ['Notice period — resignation (days)', 'number'],
                'notice_days_termination' => ['Notice period — termination (days)', 'number'],
                'el_encash_basis' => ['EL encashment basis', 'select', ['gross' => __('Gross'), 'basic' => __('Basic')]],
            ]],
            'operations' => ['Production, commercial & accounts', [
                'line_target_efficiency' => ['Target efficiency for line plans (%)', 'number'],
                'tna_alert_days' => ['Warn about TNA tasks due within (days)', 'number'],
                'usd_rate' => ['Exchange rate (Taka per US dollar) for accounts', 'number'],
                'eur_rate' => ['Exchange rate (Taka per euro)', 'number'],
                'doc_expiry_alert_days' => ['Warn about compliance documents expiring within (days)', 'number'],
                'fire_drill_interval_days' => ['Warn when no fire drill for (days)', 'number'],
                'alert_sms_to' => ['Send the 8 AM alert summary by SMS to (phone numbers, comma separated)', 'text'],
            ]],
            'sms' => ['SMS gateway', [
                'sms_enabled' => ['Send SMS', 'select', $yn],
                'sms_api_url' => ['Gateway URL (use {to}, {message}, {api_key}, {sender})', 'text'],
                'sms_api_key' => ['API key', 'password'],
                'sms_sender_id' => ['Sender ID', 'text'],
                'sms_method' => ['HTTP method', 'select', ['GET' => 'GET', 'POST' => 'POST']],
                'sms_on_payroll' => ['SMS when salary is approved', 'select', $yn],
                'sms_on_leave' => ['SMS on leave decision', 'select', $yn],
                'sms_template_payroll' => ['Salary SMS template ({name} {month} {net})', 'textarea'],
                'sms_template_leave' => ['Leave SMS template ({name} {type} {from} {to} {status})', 'textarea'],
            ]],
            'security' => ['Security & backup', [
                'password_min_length' => ['Minimum password length', 'number'],
                'password_require_mixed' => ['Require upper/lower case and a number', 'select', $yn],
                'password_expiry_days' => ['Password expires after (days, 0 = never)', 'number'],
                'backup_keep' => ['Keep last N daily backups', 'number'],
            ]],
        ];
    }

    public function general(Request $r)
    {
        $tab = $r->get('tab', 'general');
        $groups = static::groups();
        abort_unless(isset($groups[$tab]), 404);

        return view('settings.general', compact('tab', 'groups'));
    }

    public function save(Request $r)
    {
        $tab = $r->input('tab', 'general');
        $keys = array_keys(static::groups()[$tab][1] ?? []);
        $values = [];
        foreach ($keys as $k) {
            if ($r->has($k)) {
                if ($k === 'sms_api_key' && $r->input($k) === '********') {
                    continue;
                }
                $values[$k] = (string) $r->input($k);
            }
        }
        Settings::set($values);

        return back()->with('ok', __('Settings saved.'));
    }

    public function appearance()
    {
        return view('settings.appearance', ['fonts' => $this->fontOptions(), 'custom' => CustomFont::all()]);
    }

    public function saveAppearance(Request $r)
    {
        $r->validate([
            'primary_color' => 'required|regex:/^#[0-9a-fA-F]{6}$/',
            'accent_color' => 'required|regex:/^#[0-9a-fA-F]{6}$/',
            'bg_color' => 'required|regex:/^#[0-9a-fA-F]{6}$/',
            'surface_color' => 'required|regex:/^#[0-9a-fA-F]{6}$/',
            'text_color' => 'required|regex:/^#[0-9a-fA-F]{6}$/',
            'font_size_desktop' => 'required|numeric|between:12,22',
            'font_size_mobile' => 'required|numeric|between:12,22',
            'line_height' => 'required|numeric|between:1.2,2.2',
            'heading_line_height' => 'required|numeric|between:1,2',
            'radius' => 'required|integer|between:0,24',
            'logo' => 'nullable|image|max:2048',
            'favicon' => 'nullable|mimes:png,ico,svg,jpg|max:512',
            'login_image' => 'nullable|image|max:4096',
        ]);
        $vals = $r->only(['theme', 'primary_color', 'accent_color', 'bg_color', 'surface_color', 'text_color', 'heading_font', 'body_font', 'font_size_desktop', 'font_size_mobile', 'line_height', 'heading_line_height', 'radius', 'dark_mode_default', 'login_title', 'login_subtitle']);
        foreach (['logo', 'favicon', 'login_image'] as $f) {
            if ($r->hasFile($f)) {
                $vals[$f] = $r->file($f)->store('branding', 'public');
            } elseif ($r->boolean('remove_'.$f)) {
                $vals[$f] = '';
            }
        }
        Settings::set(array_map(fn ($v) => (string) $v, $vals));

        return back()->with('ok', __('Appearance saved.'));
    }

    public function resetAppearance()
    {
        Settings::forget(['theme', 'primary_color', 'accent_color', 'bg_color', 'surface_color', 'text_color', 'heading_font', 'body_font', 'font_size_desktop', 'font_size_mobile', 'line_height', 'heading_line_height', 'radius', 'dark_mode_default']);

        return back()->with('ok', __('Appearance reset to default.'));
    }

    public function uploadFont(Request $r)
    {
        $r->validate(['name' => 'required|max:60', 'font' => 'required|file|max:4096']);
        $ext = strtolower($r->file('font')->getClientOriginalExtension());
        if (! in_array($ext, ['ttf', 'otf', 'woff', 'woff2'])) {
            return back()->with('err', __('Font must be a TTF, OTF, WOFF or WOFF2 file.'));
        }
        $path = $r->file('font')->storeAs('fonts', \Str::slug($r->name).'-'.time().'.'.$ext, 'public');
        CustomFont::create(['name' => $r->name, 'family' => 'CF '.$r->name, 'file_path' => $path]);

        return back()->with('ok', __('Font uploaded. Choose it as heading or body font.'));
    }

    public function deleteFont(CustomFont $font)
    {
        \Storage::disk('public')->delete($font->file_path);
        foreach (['heading_font', 'body_font'] as $k) {
            if (setting($k) === 'custom-'.$font->id) {
                Settings::forget([$k]);
            }
        }
        $font->delete();

        return back()->with('ok', __('Font deleted.'));
    }

    protected function fontOptions(): array
    {
        $o = [];
        foreach (config('erp.fonts') as $k => $f) {
            $o[$k] = $f[0];
        }
        foreach (CustomFont::all() as $cf) {
            $o['custom-'.$cf->id] = $cf->name.' ('.__('uploaded').')';
        }

        return $o;
    }
}
