<?php

namespace App\Services\Reporting;

/**
 * Pengaman sel CSV terhadap "formula injection": sel teks yang diawali
 * = + - @ (atau tab/CR) dianggap rumus oleh Excel/Sheets. Kita awali dengan
 * apostrof agar tampil sebagai teks biasa. Angka dibiarkan apa adanya.
 */
final class CsvFormatter
{
    public static function cell(mixed $value): string|int|float
    {
        if ($value === null) {
            return '';
        }

        if (is_int($value) || is_float($value)) {
            return $value;
        }

        $text = (string) $value;

        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$text;
        }

        return $text;
    }

    /**
     * @param  list<mixed>  $row
     * @return list<string|int|float>
     */
    public static function row(array $row): array
    {
        return array_map(self::cell(...), $row);
    }
}
