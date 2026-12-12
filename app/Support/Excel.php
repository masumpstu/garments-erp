<?php

namespace App\Support;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/**
 * Small Excel/CSV helper built on OpenSpout (no extra PHP extensions needed).
 */
class Excel
{
    public static function download(string $filename, array $headers, iterable $rows, string $type = 'xlsx')
    {
        $type = $type === 'csv' ? 'csv' : 'xlsx';
        $dir = storage_path('app/tmp');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $path = $dir.'/'.uniqid('exp_').'.'.$type;
        $writer = $type === 'csv' ? new CsvWriter : new XlsxWriter;
        $writer->openToFile($path);
        if ($headers) {
            $writer->addRow(Row::fromValues(array_values($headers)));
        }
        foreach ($rows as $r) {
            $writer->addRow(Row::fromValues(array_map(fn ($v) => is_bool($v) ? (int) $v : ($v instanceof \DateTimeInterface ? $v->format('Y-m-d') : $v), array_values((array) $r))));
        }
        $writer->close();

        return response()->download($path, $filename.'.'.$type)->deleteFileAfterSend();
    }

    /** Read first sheet into a list of associative rows keyed by the (normalised) header row. */
    public static function read(string $path, ?string $ext = null): array
    {
        $ext = strtolower($ext ?? pathinfo($path, PATHINFO_EXTENSION));
        if (in_array($ext, ['csv', 'txt'])) {
            $reader = new CsvReader;
        } else {
            $reader = new XlsxReader;
        }
        $reader->open($path);
        $out = [];
        $head = null;
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $vals = array_map(function ($c) {
                    $v = $c->getValue();

                    return $v instanceof \DateTimeInterface ? $v->format('Y-m-d H:i:s') : (is_string($v) ? trim($v) : $v);
                }, $row->getCells());
                if ($head === null) {
                    $head = array_map(fn ($h) => strtolower(trim(str_replace([' ', '-'], '_', (string) $h))), $vals);

                    continue;
                }
                if (! array_filter($vals, fn ($v) => $v !== null && $v !== '')) {
                    continue;
                }
                $assoc = [];
                foreach ($head as $i => $h) {
                    $assoc[$h] = $vals[$i] ?? null;
                }
                $out[] = $assoc;
            }
            break;
        }
        $reader->close();

        return $out;
    }
}
