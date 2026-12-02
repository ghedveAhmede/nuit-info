<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Sends rows to the browser as a CSV file download.
 *
 * Uses ";" as separator and a UTF-8 BOM so that French Excel opens the file
 * with the right columns and accents.
 */
class CsvExporter
{
    /**
     * @param array $columns column key => header label
     * @param array $rows    list of associative arrays
     */
    public static function download(string $fileName, array $columns, array $rows): never
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Cache-Control: no-store');

        $output = fopen('php://output', 'w');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, array_values($columns), ';');

        foreach ($rows as $row) {
            $line = [];
            foreach (array_keys($columns) as $key) {
                $line[] = self::protectFormula((string) ($row[$key] ?? ''));
            }
            fputcsv($output, $line, ';');
        }

        fclose($output);
        exit;
    }

    /**
     * Log messages come from users and systems: a value starting with "=" could be
     * run as a formula by Excel (CSV injection). Prefixing it with ' disables that.
     */
    public static function protectFormula(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}
