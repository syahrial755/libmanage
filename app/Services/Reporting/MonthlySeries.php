<?php

namespace App\Services\Reporting;

/**
 * Deret nilai per bulan tanpa "lubang": bulan yang tidak punya data tetap
 * muncul dengan nilai 0, sehingga grafik dan tabel selalu berurutan penuh.
 */
final class MonthlySeries
{
    private const MONTHS = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    /**
     * @param  list<string>  $monthKeys  mis. ['2026-10', '2026-11', '2026-12']
     * @param  array<string, int|float|string>  $totals  kunci 'YYYY-MM' => nilai
     * @return array<string, float>  kunci 'YYYY-MM' => nilai (0 bila kosong)
     */
    public static function fill(array $monthKeys, array $totals): array
    {
        $series = [];

        foreach ($monthKeys as $key) {
            $series[$key] = (float) ($totals[$key] ?? 0);
        }

        return $series;
    }

    /** '2026-12' menjadi 'Des 2026'. Format tak dikenal dikembalikan apa adanya. */
    public static function label(string $monthKey): string
    {
        if (! preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $monthKey, $m)) {
            return $monthKey;
        }

        return self::MONTHS[(int) $m[2]].' '.$m[1];
    }
}
