<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * Algoritma 1: perhitungan denda keterlambatan.
 *
 *   hari_terlambat = max(0, tanggal_kembali - jatuh_tempo)   (dihitung per hari kalender)
 *   denda          = hari_terlambat x tarif_per_hari
 *   denda          = min(denda, batas)                       (jika batas diberikan)
 *
 * Kelas ini sengaja tidak bergantung pada Laravel/Eloquent supaya mudah diuji.
 */
final class FineCalculator
{
    public function __construct(private readonly float $perDay)
    {
    }

    public static function fromConfig(): self
    {
        return new self((float) config('library.fine_per_day'));
    }

    public function daysLate(DateTimeInterface $dueDate, DateTimeInterface $returnedAt): int
    {
        $due = DateTimeImmutable::createFromInterface($dueDate)->setTime(0, 0);
        $returned = DateTimeImmutable::createFromInterface($returnedAt)->setTime(0, 0);

        if ($returned <= $due) {
            return 0;
        }

        return (int) $due->diff($returned)->days;
    }

    public function amount(int $daysLate, ?float $cap = null): float
    {
        $amount = max(0, $daysLate) * $this->perDay;

        if ($cap !== null && $cap > 0) {
            $amount = min($amount, $cap);
        }

        return round($amount, 2);
    }

    /**
     * @return array{days_late: int, amount: float}
     */
    public function calculate(DateTimeInterface $dueDate, DateTimeInterface $returnedAt, ?float $cap = null): array
    {
        $days = $this->daysLate($dueDate, $returnedAt);

        return [
            'days_late' => $days,
            'amount' => $this->amount($days, $cap),
        ];
    }
}
