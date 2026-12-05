<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** Unduhan CSV untuk Excel: UTF-8 dengan BOM, pemisah titik koma, aman dari injeksi rumus. */
class Csv
{
    public static function download(string $file, array $head, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($head, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $head, ';');
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'".$v : $v, $row), ';');
            }
            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=utf-8']);
    }
}
