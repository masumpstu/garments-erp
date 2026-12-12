<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Pure-PHP SQL dump so backups work on shared hosting without mysqldump / terminal.
 */
class BackupService
{
    public static function dir(): string
    {
        $d = storage_path('app/backups');
        File::ensureDirectoryExists($d);

        return $d;
    }

    public static function run(): string
    {
        @set_time_limit(600);
        $driver = DB::connection()->getDriverName();
        $file = static::dir().'/backup-'.now()->format('Y-m-d-His').'.sql.gz';
        $gz = gzopen($file, 'w6');
        gzwrite($gz, "-- Garments ERP backup ".now()."\nSET FOREIGN_KEY_CHECKS=0;\n");
        $tables = $driver === 'sqlite'
            ? collect(DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"))->pluck('name')
            : collect(DB::select('SHOW TABLES'))->map(fn ($r) => array_values((array) $r)[0]);
        $pdo = DB::connection()->getPdo();
        foreach ($tables as $t) {
            if ($driver === 'mysql') {
                $create = (array) DB::selectOne("SHOW CREATE TABLE `$t`");
                gzwrite($gz, "\nDROP TABLE IF EXISTS `$t`;\n".array_values($create)[1].";\n");
            }
            DB::table($t)->orderByRaw('1')->chunk(500, function ($rows) use ($gz, $t, $pdo) {
                foreach ($rows as $row) {
                    $row = (array) $row;
                    $vals = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row);
                    gzwrite($gz, "INSERT INTO `$t` (`".implode('`,`', array_keys($row)).'`) VALUES ('.implode(',', $vals).");\n");
                }
            });
        }
        gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\n");
        gzclose($gz);
        static::prune();

        return $file;
    }

    public static function prune(): void
    {
        $keep = max(1, (int) setting('backup_keep', 7));
        $files = collect(File::files(static::dir()))->sortByDesc(fn ($f) => $f->getMTime())->values();
        $files->slice($keep)->each(fn ($f) => File::delete($f->getPathname()));
    }

    public static function list()
    {
        return collect(File::files(static::dir()))->sortByDesc(fn ($f) => $f->getMTime())->values();
    }
}
