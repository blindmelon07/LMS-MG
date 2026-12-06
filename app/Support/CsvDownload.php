<?php

namespace App\Support;

use SplFileObject;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvDownload
{
    /**
     * Stream rows to the browser as a CSV file download.
     *
     * @param  array<int, string>  $header
     * @param  iterable<int, array<int, string|int|float|null>>  $rows
     */
    public static function make(string $filename, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $output = new SplFileObject('php://output', 'w');
            $output->fputcsv($header);

            foreach ($rows as $row) {
                $output->fputcsv($row);
            }
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
