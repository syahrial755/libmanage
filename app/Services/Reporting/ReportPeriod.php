<?php

namespace App\Services\Reporting;

use DateTimeImmutable;

/**
 * Periode laporan (tanggal mulai dan akhir, keduanya inklusif).
 *
 * Kelas murni PHP (tanpa Laravel) supaya mudah diuji. Tanggal "hari ini"
 * dikirim dari luar agar hasilnya deterministik di uji.
 *
 * Preset: bulan_ini, bulan_lalu, 30_hari, tahun_ini, custom (dari + sampai).
 * Input tidak valid tidak menimbulkan error: kembali ke preset bawaan (bulan_ini)
 * dan properti $fellBack bernilai true.
 */
final class ReportPeriod
{
    public const DEFAULT_PRESET = 'bulan_ini';

    public const MAX_DAYS = 3660; // batas wajar ~10 tahun

    public const PRESETS = [
        'bulan_ini' => 'Bulan ini',
        'bulan_lalu' => 'Bulan lalu',
        '30_hari' => '30 hari terakhir',
        'tahun_ini' => 'Tahun ini',
        'custom' => 'Rentang kustom',
    ];

    private function __construct(
        public readonly DateTimeImmutable $start,
        public readonly DateTimeImmutable $end,
        public readonly string $preset,
        public readonly bool $fellBack = false,
    ) {
    }

    /**
     * @param  array{periode?: mixed, dari?: mixed, sampai?: mixed}  $input
     */
    public static function fromInput(array $input, DateTimeImmutable $today): self
    {
        $today = $today->setTime(0, 0);
        $raw = $input['periode'] ?? self::DEFAULT_PRESET;
        $preset = is_string($raw) ? $raw : '';

        if (! array_key_exists($preset, self::PRESETS)) {
            return self::preset(self::DEFAULT_PRESET, $today, true);
        }

        if ($preset === 'custom') {
            $from = self::parseDate($input['dari'] ?? null);
            $to = self::parseDate($input['sampai'] ?? null);

            if ($from === null || $to === null || $from > $to
                || $from->diff($to)->days >= self::MAX_DAYS) {
                return self::preset(self::DEFAULT_PRESET, $today, true);
            }

            return new self($from, $to, 'custom');
        }

        return self::preset($preset, $today, false);
    }

    private static function preset(string $preset, DateTimeImmutable $today, bool $fellBack): self
    {
        switch ($preset) {
            case 'bulan_lalu':
                $first = $today->modify('first day of last month');
                $start = $first;
                $end = $first->modify('last day of this month');
                break;
            case '30_hari':
                $start = $today->modify('-29 days'); // hari ini + 29 hari sebelumnya = 30 hari
                $end = $today;
                break;
            case 'tahun_ini':
                $start = $today->setDate((int) $today->format('Y'), 1, 1);
                $end = $today;
                break;
            case 'bulan_ini':
            default:
                $start = $today->modify('first day of this month');
                $end = $today;
                $preset = 'bulan_ini';
        }

        return new self($start, $end, $preset, $fellBack);
    }

    private static function parseDate(mixed $value): ?DateTimeImmutable
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        // Tolak tanggal yang "meluap" (mis. 2026-02-31 menjadi 2026-03-03).
        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }

    public function startDate(): string
    {
        return $this->start->format('Y-m-d');
    }

    public function endDate(): string
    {
        return $this->end->format('Y-m-d');
    }

    public function label(): string
    {
        return sprintf(
            '%s (%s s/d %s)',
            self::PRESETS[$this->preset],
            $this->startDate(),
            $this->endDate()
        );
    }

    /**
     * Kunci bulan "YYYY-MM" dari bulan awal sampai bulan akhir periode, berurutan.
     *
     * @return list<string>
     */
    public function monthKeys(): array
    {
        $keys = [];
        $cursor = $this->start->modify('first day of this month');
        $last = $this->end->format('Y-m');

        while ($cursor->format('Y-m') <= $last) {
            $keys[] = $cursor->format('Y-m');
            $cursor = $cursor->modify('first day of next month');
        }

        return $keys;
    }
}
