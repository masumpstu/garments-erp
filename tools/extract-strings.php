<?php
// Usage: php tools/extract-strings.php . /tmp/keys.json  — lists strings in lang/bn.json's format so new ones can be translated.
// Collect every UI string that passes through __() so it can be given a Bangla translation.
$root = $argv[1];
chdir($root);
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$keys = [];
$add = function ($s) use (&$keys) { if (is_string($s) && trim($s) !== '' && ! preg_match('/^[\d\W_]+$/u', $s)) $keys[$s] = true; };
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('.', FilesystemIterator::SKIP_DOTS));
foreach ($files as $f) {
    $p = $f->getPathname();
    if (! preg_match('#^\./(app|resources/views|config|routes|database/seeders)/.*\.php$#', $p)) continue;
    $src = file_get_contents($p);
    // __('...') / __("...") / @lang / trans_choice
    preg_match_all("/(?:__|@lang|trans_choice)\(\s*'((?:[^'\\\\]|\\\\.)*)'/s", $src, $m); foreach ($m[1] as $s) $add(stripcslashes(str_replace("\\'", "'", $s)));
    preg_match_all('/(?:__|@lang|trans_choice)\(\s*"((?:[^"\\\\]|\\\\.)*)"/s', $src, $m); foreach ($m[1] as $s) if (! str_contains($s, '$')) $add(stripcslashes($s));
    if (str_contains($p, 'resources/views')) {
        // static component attributes that the components translate
        preg_match_all('/\s(?:label|title|subtitle|placeholder|help|hint)="([^"{}$]+)"/', $src, $m); foreach ($m[1] as $s) $add(html_entity_decode($s));
    }
}
// generic CRUD specs
$walk = function ($v, $k = null) use (&$walk, $add) {
    if (is_array($v)) { foreach ($v as $kk => $vv) $walk($vv, $kk); return; }
    if (in_array($k, ['label', 'title', 'note', 'help', 'placeholder', 'group'], true)) $add($v);
};
foreach (App\Support\Resources::all() as $spec) {
    $walk($spec);
    foreach ($spec['fields'] ?? [] as $f) {
        foreach ((array) ($f['options'] ?? []) as $ok => $ov) { if (is_string($ov)) { $add($ov); $add(ucfirst(str_replace('_', ' ', $ov))); } if (is_string($ok) && ! is_numeric($ok)) $add(ucfirst(str_replace('_', ' ', $ok))); }
    }
    foreach ($spec['actions'] ?? [] as $a) $add($a[0] ?? null);
}
// menu, roles, modules, settings
$menuSrc = file_get_contents('app/Support/Menu.php');
preg_match_all("/\[\s*'([^']+)'\s*,/", $menuSrc, $m); foreach ($m[1] as $s) if (! preg_match('/^[a-z_.-]+$/', $s)) $add($s);
foreach (config('erp.roles') as [$name]) $add($name);
foreach (config('erp.modules') as $mod => $acts) { $add(ucfirst(str_replace('_', ' ', $mod))); foreach ($acts as $a) $add(ucfirst($a)); }
// label() values: string constants and quoted enum-like words in models/services/controllers
foreach (['app/Models', 'app/Services', 'app/Http/Controllers', 'app/Support', 'database/migrations'] as $dir) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $f) {
        $src = file_get_contents($f->getPathname());
        preg_match_all("/(?:STATUSES|TYPES|MODES|METHODS|BASES|KINDS|CATEGORIES|_TYPES|STAGES|REASONS|SOURCES|UNITS)\s*=\s*\[(.*?)\];/s", $src, $m);
        foreach ($m[1] as $body) { preg_match_all("/'([a-z][a-z0-9_ -]*)'/", $body, $mm); foreach ($mm[1] as $s) $add(ucfirst(str_replace('_', ' ', $s))); }
        preg_match_all("/\/\/\s*([a-z_]+(?:,\s*[a-z_]+)+)/", $src, $m); // migration comments like // draft, approved
        foreach ($m[1] as $list) foreach (preg_split('/,\s*/', $list) as $s) $add(ucfirst(str_replace('_', ' ', $s)));
    }
}
// controller type maps: 'key' => 'Label' or ['Label', ...]
foreach (['App\Http\Controllers\Attendance\ReportController', 'App\Http\Controllers\Payroll\PayrollReportController'] as $c) foreach ($c::TYPES as $t) $add(is_array($t) ? $t[0] : $t);
// settings groups/fields
$walk2 = function ($v) use (&$walk2, $add) { if (is_array($v)) { foreach ($v as $k => $vv) { if (in_array($k, ['label', 'help', 'title'], true) && is_string($vv)) $add($vv); $walk2($vv); } } };
foreach (App\Http\Controllers\Admin\SettingsController::groups() as [$gl, $fields]) { $add($gl); foreach ($fields as $fd) { $add($fd[0]); if (isset($fd[3]) && is_string($fd[3])) $add($fd[3]); } }
ksort($keys);
file_put_contents($argv[2], json_encode(array_keys($keys), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
echo count($keys), " strings\n";
