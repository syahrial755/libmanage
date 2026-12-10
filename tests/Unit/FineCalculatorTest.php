<?php

namespace Tests\Unit;

use App\Services\FineCalculator;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class FineCalculatorTest extends TestCase
{
    private function calc(float $perDay = 1000): FineCalculator
    {
        return new FineCalculator($perDay);
    }

    public function test_tepat_waktu_tanpa_denda(): void
    {
        $r = $this->calc()->calculate(new DateTimeImmutable('2026-12-17'), new DateTimeImmutable('2026-12-17'));

        $this->assertSame(0, $r['days_late']);
        $this->assertSame(0.0, $r['amount']);
    }

    public function test_lebih_awal_tanpa_denda(): void
    {
        $r = $this->calc()->calculate(new DateTimeImmutable('2026-12-17'), new DateTimeImmutable('2026-12-10'));

        $this->assertSame(0, $r['days_late']);
        $this->assertSame(0.0, $r['amount']);
    }

    public function test_terlambat_tiga_hari(): void
    {
        $r = $this->calc()->calculate(new DateTimeImmutable('2026-12-17'), new DateTimeImmutable('2026-12-20'));

        $this->assertSame(3, $r['days_late']);
        $this->assertSame(3000.0, $r['amount']);
    }

    public function test_jam_tidak_mempengaruhi_hitungan_hari(): void
    {
        $r = $this->calc()->calculate(
            new DateTimeImmutable('2026-12-17 00:00:00'),
            new DateTimeImmutable('2026-12-18 23:59:59')
        );

        $this->assertSame(1, $r['days_late']);
        $this->assertSame(1000.0, $r['amount']);
    }

    public function test_lintas_bulan_dan_tahun(): void
    {
        $r = $this->calc()->calculate(new DateTimeImmutable('2026-12-30'), new DateTimeImmutable('2027-01-03'));

        $this->assertSame(4, $r['days_late']);
    }

    public function test_denda_dibatasi_harga_buku(): void
    {
        $r = $this->calc()->calculate(
            new DateTimeImmutable('2026-12-17'),
            new DateTimeImmutable('2026-12-27'),
            2500.0
        );

        $this->assertSame(10, $r['days_late']);
        $this->assertSame(2500.0, $r['amount']);
    }

    public function test_batas_nol_atau_null_berarti_tanpa_batas(): void
    {
        $due = new DateTimeImmutable('2026-12-17');
        $returned = new DateTimeImmutable('2026-12-20');

        $this->assertSame(3000.0, $this->calc()->calculate($due, $returned, null)['amount']);
        $this->assertSame(3000.0, $this->calc()->calculate($due, $returned, 0.0)['amount']);
    }

    public function test_tarif_berbeda(): void
    {
        $r = $this->calc(500)->calculate(new DateTimeImmutable('2026-12-17'), new DateTimeImmutable('2026-12-19'));

        $this->assertSame(1000.0, $r['amount']);
    }
}
