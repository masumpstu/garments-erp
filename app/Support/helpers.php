<?php

use App\Models\Company;
use App\Support\Settings;
use Carbon\Carbon;

if (! function_exists('installed')) {
    function installed(): bool
    {
        return file_exists(storage_path('app/installed')) || (bool) env('APP_INSTALLED', false);
    }
}

if (! function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        return Settings::get($key, $default);
    }
}

if (! function_exists('company_id')) {
    /** Current company: user's own company, else the one picked in the switcher, else the first. */
    function company_id(): ?int
    {
        static $cache = [];
        if (app()->bound('erp.company_id')) { // set by console commands that loop over companies
            return (int) app('erp.company_id');
        }
        $u = auth()->user();
        if ($u && $u->company_id) {
            return (int) $u->company_id;
        }
        $sid = session('company_id');
        if ($sid) {
            return (int) $sid;
        }
        if (! array_key_exists('first', $cache)) {
            try {
                $cache['first'] = Company::query()->orderBy('id')->value('id');
            } catch (\Throwable $e) {
                $cache['first'] = null;
            }
        }

        return $cache['first'];
    }
}

if (! function_exists('company')) {
    function company(): ?Company
    {
        static $c = [];
        $id = company_id();
        if (! $id) {
            return null;
        }

        return $c[$id] ??= Company::find($id);
    }
}

if (! function_exists('use_bn_digits')) {
    function use_bn_digits(): bool
    {
        if (config('erp.force_en_digits')) {
            return false;
        }
        $pref = session('numerals') ?? auth()->user()?->numerals ?? setting('numerals_default', 'bn');

        return $pref === 'bn' && app()->getLocale() === 'bn' || $pref === 'bn-always';
    }
}

if (! function_exists('bn_digits')) {
    function bn_digits($value, ?bool $force = null): string
    {
        $value = (string) $value;
        if ($force ?? use_bn_digits()) {
            return strtr($value, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
        }

        return $value;
    }
}

if (! function_exists('en_digits')) {
    function en_digits($value): string
    {
        return strtr((string) $value, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
    }
}

if (! function_exists('lakh_format')) {
    /** 1234567.5 => 12,34,567.50 (South Asian grouping). */
    function lakh_format($number, int $decimals = 0): string
    {
        $number = (float) $number;
        $neg = $number < 0;
        $s = number_format(abs($number), $decimals, '.', '');
        [$int, $dec] = array_pad(explode('.', $s), 2, null);
        $last3 = substr($int, -3);
        $rest = substr($int, 0, -3);
        if ($rest !== '' && $rest !== false) {
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $int = $rest.','.$last3;
        }

        return ($neg ? '-' : '').$int.($dec !== null ? '.'.$dec : '');
    }
}

if (! function_exists('n')) {
    /** Localised number. */
    function n($number, int $decimals = 0): string
    {
        if ($number === null || $number === '') {
            return '';
        }

        return bn_digits(lakh_format($number, $decimals));
    }
}

if (! function_exists('money')) {
    function money($amount, int $decimals = 2): string
    {
        return n($amount, $decimals);
    }
}

if (! function_exists('bangla_month_names')) {
    function bangla_month_names(): array
    {
        return ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
    }
}

if (! function_exists('bangabda')) {
    /**
     * Revised Bangla calendar (Bangla Academy, 2019): year starts 14 April,
     * Boishakh–Ashwin 31 days, Kartik–Magh 30, Falgun 29 (30 in leap year), Choitro 30.
     * Returns [day, monthIndex(0-11), year].
     */
    function bangabda($date): array
    {
        $d = Carbon::parse($date)->startOfDay();
        $y = $d->year;
        $start = Carbon::create($y, 4, 14);
        if ($d->lt($start)) {
            $start = Carbon::create($y - 1, 4, 14);
        }
        $by = $start->year - 593;
        $offset = (int) $start->diffInDays($d);
        $falgun = Carbon::create($start->year + 1, 1, 1)->isLeapYear() ? 30 : 29;
        $lens = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, $falgun, 30];
        foreach ($lens as $i => $len) {
            if ($offset < $len) {
                return [$offset + 1, $i, $by];
            }
            $offset -= $len;
        }

        return [$offset + 1, 11, $by];
    }
}

if (! function_exists('bangla_date')) {
    function bangla_date($date): string
    {
        $m = ['বৈশাখ', 'জ্যৈষ্ঠ', 'আষাঢ়', 'শ্রাবণ', 'ভাদ্র', 'আশ্বিন', 'কার্তিক', 'অগ্রহায়ণ', 'পৌষ', 'মাঘ', 'ফাল্গুন', 'চৈত্র'];
        [$day, $mi, $y] = bangabda($date);

        return bn_digits($day, true).' '.$m[$mi].' '.bn_digits($y, true).' বঙ্গাব্দ';
    }
}

if (! function_exists('fdate')) {
    /** Localised date. $withBangla adds the Bangla calendar date (if enabled in settings). */
    function fdate($date, ?string $format = null, bool $withBangla = false): string
    {
        if (! $date) {
            return '';
        }
        $c = Carbon::parse($date);
        $format ??= setting('date_format', 'd M Y');
        if (app()->getLocale() === 'bn') {
            $out = $c->locale('bn')->translatedFormat($format);
            $out = bn_digits(en_digits($out));
        } else {
            $out = $c->locale('en')->translatedFormat($format);
        }
        if ($withBangla && setting('show_bangabda') && app()->getLocale() === 'bn') {
            $out .= ' ('.bangla_date($c).')';
        }

        return $out;
    }
}

if (! function_exists('fmonth')) {
    function fmonth($date): string
    {
        return fdate($date, 'F Y');
    }
}

if (! function_exists('ftime')) {
    function ftime($dt): string
    {
        return $dt ? bn_digits(Carbon::parse($dt)->format('h:i A')) : '';
    }
}

if (! function_exists('hm')) {
    /** minutes => "2:30" */
    function hm(?int $minutes): string
    {
        $minutes = (int) $minutes;

        return bn_digits(intdiv($minutes, 60).':'.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT));
    }
}

if (! function_exists('label')) {
    /** Translate a stored status/type value such as "in_progress". */
    function label(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return __(ucfirst(str_replace('_', ' ', $value)));
    }
}

if (! function_exists('localized_name')) {
    function localized_name($model): string
    {
        if (! $model) {
            return '';
        }

        return app()->getLocale() === 'bn' && ! empty($model->name_bn) ? $model->name_bn : (string) ($model->name ?? '');
    }
}

if (! function_exists('can')) {
    function can(string $perm): bool
    {
        return (bool) auth()->user()?->hasPermission($perm);
    }
}

if (! function_exists('amount_in_words')) {
    /** Amount in English words. Taka uses lakh/crore; a foreign currency (USD, EUR, GBP) uses thousand/million. */
    function amount_in_words(float $n, string $currency = 'BDT'): string
    {
        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        $cur = strtoupper($currency);
        $intl = $cur !== 'BDT';
        [$major, $minor] = match ($cur) { 'USD' => ['US Dollars', 'Cents'], 'EUR' => ['Euro', 'Cents'], 'GBP' => ['Pounds Sterling', 'Pence'], default => ['Taka', 'Paisa'] };
        $f = function ($x) use (&$f, $ones, $tens, $intl) {
            if ($x < 20) {
                return $ones[$x];
            }
            if ($x < 100) {
                return trim($tens[intdiv($x, 10)].' '.$ones[$x % 10]);
            }
            if ($x < 1000) {
                return trim($ones[intdiv($x, 100)].' Hundred '.$f($x % 100));
            }
            if ($intl && $x >= 1000000) {
                return trim($f(intdiv($x, 1000000)).' Million '.$f($x % 1000000));
            }
            if ($x < 100000 || $intl) {
                return trim($f(intdiv($x, 1000)).' Thousand '.$f($x % 1000));
            }
            if ($x < 10000000) {
                return trim($f(intdiv($x, 100000)).' Lakh '.$f($x % 100000));
            }

            return trim($f(intdiv($x, 10000000)).' Crore '.$f($x % 10000000));
        };
        $int = (int) floor($n);
        $p = (int) round(($n - $int) * 100);

        return ($intl ? $major.' ' : '').($int ? $f($int) : 'Zero').($intl ? '' : ' '.$major).($p ? ' and '.$f($p).' '.$minor : '').' Only';
    }
}

if (! function_exists('password_rule')) {
    function password_rule(): \Illuminate\Validation\Rules\Password
    {
        $rule = \Illuminate\Validation\Rules\Password::min((int) setting('password_min_length', 8));
        if (setting('password_require_mixed')) {
            $rule = $rule->mixedCase()->numbers();
        }

        return $rule;
    }
}

if (! function_exists('barcode_svg')) {
    /** Code128 barcode as inline SVG (for ID cards, bundle cards). */
    function barcode_svg(string $code, int $height = 34, float $width = 1.4): string
    {
        $g = new \Picqer\Barcode\BarcodeGeneratorSVG();

        return $g->getBarcode($code, $g::TYPE_CODE_128, $width, $height);
    }
}

if (! function_exists('qr_svg')) {
    function qr_svg(string $text): string
    {
        $opt = new \chillerlan\QRCode\QROptions(['outputInterface' => \chillerlan\QRCode\Output\QRMarkupSVG::class, 'outputBase64' => false, 'addQuietzone' => false, 'svgAddXmlHeader' => false]);

        return (new \chillerlan\QRCode\QRCode($opt))->render($text);
    }
}

if (! function_exists('bnf')) {
    /** Always Bangla digits (printed Bangla letters, payslips). */
    function bnf($value): string
    {
        return bn_digits($value, true);
    }
}
