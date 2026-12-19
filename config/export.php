<?php
// CSV export helpers. Cells that start with spreadsheet formula characters
// are prefixed with a single quote to prevent CSV/formula injection.

function csv_safe_cell($value): string {
    $text = (string) $value;
    if ($text === "") {
        return "";
    }
    if (preg_match('/^[\s]*[=+\-@\t\r]/', $text)) {
        return "'" . $text;
    }
    return $text;
}

function csv_write_row($handle, array $fields): void {
    $safe = array_map("csv_safe_cell", $fields);
    fputcsv($handle, $safe, ",", "\"", "");
}

function csv_send_headers(string $filename): void {
    $safeName = preg_replace('/[^A-Za-z0-9._-]/', '', $filename);
    header("Content-Type: text/csv; charset=utf-8");
    header("Content-Disposition: attachment; filename=\"" . $safeName . "\"");
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Pragma: no-cache");
    header("X-Content-Type-Options: nosniff");
}
