<?php

namespace App\Services\Reporting;

/**
 * Menyusun peringkat "top N" dari hasil agregasi.
 *
 * Aturan (deterministik, supaya laporan sama setiap kali dibuka):
 *  1. nilai utama menurun,
 *  2. nilai kedua (opsional) menurun,
 *  3. nama menaik (tanpa membedakan huruf besar/kecil), lalu id menaik.
 *
 * Nomor peringkat memakai "competition ranking": nilai yang sama mendapat
 * peringkat sama dan peringkat berikutnya melompat (1, 2, 2, 4).
 * Pembanding (nilai utama dan kedua) menentukan sama atau tidaknya.
 */
final class Ranking
{
    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>  baris asli ditambah kunci 'rank'
     */
    public static function top(
        array $rows,
        string $valueKey,
        int $limit,
        string $nameKey = 'name',
        ?string $secondaryKey = null,
        string $idKey = 'id',
    ): array {
        if ($limit < 1) {
            return [];
        }

        usort($rows, function (array $a, array $b) use ($valueKey, $secondaryKey, $nameKey, $idKey) {
            $cmp = (float) $b[$valueKey] <=> (float) $a[$valueKey];

            if ($cmp === 0 && $secondaryKey !== null) {
                $cmp = (float) ($b[$secondaryKey] ?? 0) <=> (float) ($a[$secondaryKey] ?? 0);
            }

            if ($cmp === 0) {
                $cmp = strcasecmp((string) ($a[$nameKey] ?? ''), (string) ($b[$nameKey] ?? ''));
            }

            return $cmp !== 0 ? $cmp : ((int) ($a[$idKey] ?? 0) <=> (int) ($b[$idKey] ?? 0));
        });

        $result = [];
        $prev = null;
        $rank = 0;

        foreach ($rows as $i => $row) {
            $key = [(float) $row[$valueKey], $secondaryKey !== null ? (float) ($row[$secondaryKey] ?? 0) : null];

            if ($key !== $prev) {
                $rank = $i + 1;
                $prev = $key;
            }

            $row['rank'] = $rank;
            $result[] = $row;

            if (count($result) >= $limit) {
                break;
            }
        }

        return $result;
    }
}
