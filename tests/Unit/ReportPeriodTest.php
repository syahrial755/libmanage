<?php

namespace Tests\Unit;

use App\Services\Reporting\ReportPeriod;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ReportPeriodTest extends TestCase
{
    private DateTimeImmutable $today;

    protected function setUp(): void
    {
        $this->today = new DateTimeImmutable('2026-12-09 15:30:00');
    }

    private function make(array $input): ReportPeriod
    {
        return ReportPeriod::fromInput($input, $this->today);
    }

    public function test_bawaan_adalah_bulan_ini(): void
    {
        $p = $this->make([]);

        $this->assertSame('bulan_ini', $p->preset);
        $this->assertSame('2026-12-01', $p->startDate());
        $this->assertSame('2026-12-09', $p->endDate());
        $this->assertFalse($p->fellBack);
    }

    public function test_bulan_lalu_dan_pergantian_tahun(): void
    {
        $p = $this->make(['periode' => 'bulan_lalu']);
        $this->assertSame(['2026-11-01', '2026-11-30'], [$p->startDate(), $p->endDate()]);

        $jan = ReportPeriod::fromInput(['periode' => 'bulan_lalu'], new DateTimeImmutable('2027-01-15'));
        $this->assertSame(['2026-12-01', '2026-12-31'], [$jan->startDate(), $jan->endDate()]);
    }

    public function test_30_hari_mencakup_tepat_30_tanggal(): void
    {
        $p = $this->make(['periode' => '30_hari']);

        $this->assertSame('2026-11-10', $p->startDate());
        $this->assertSame('2026-12-09', $p->endDate());
        $this->assertSame(29, $p->start->diff($p->end)->days);
    }

    public function test_tahun_ini(): void
    {
        $p = $this->make(['periode' => 'tahun_ini']);

        $this->assertSame(['2026-01-01', '2026-12-09'], [$p->startDate(), $p->endDate()]);
        $this->assertCount(12, $p->monthKeys());
    }

    public function test_custom_valid(): void
    {
        $p = $this->make(['periode' => 'custom', 'dari' => '2026-10-15', 'sampai' => '2026-12-02']);

        $this->assertSame('custom', $p->preset);
        $this->assertFalse($p->fellBack);
        $this->assertSame(['2026-10', '2026-11', '2026-12'], $p->monthKeys());
    }

    public function test_custom_satu_hari_valid(): void
    {
        $p = $this->make(['periode' => 'custom', 'dari' => '2026-12-09', 'sampai' => '2026-12-09']);

        $this->assertFalse($p->fellBack);
        $this->assertSame(['2026-12'], $p->monthKeys());
    }

    /**
     * @dataProvider inputTidakValid
     */
    #[DataProvider('inputTidakValid')]
    public function test_input_tidak_valid_kembali_ke_bawaan(array $input): void
    {
        $p = $this->make($input);

        $this->assertSame('bulan_ini', $p->preset);
        $this->assertTrue($p->fellBack);
        $this->assertSame('2026-12-01', $p->startDate());
    }

    public static function inputTidakValid(): array
    {
        return [
            'preset tak dikenal' => [['periode' => 'minggu_depan']],
            'preset bukan string' => [['periode' => ['x']]],
            'custom tanpa tanggal' => [['periode' => 'custom']],
            'custom terbalik' => [['periode' => 'custom', 'dari' => '2026-12-09', 'sampai' => '2026-12-01']],
            'tanggal meluap' => [['periode' => 'custom', 'dari' => '2026-02-31', 'sampai' => '2026-12-01']],
            'format salah' => [['periode' => 'custom', 'dari' => '09/12/2026', 'sampai' => '2026-12-10']],
            'terlalu panjang' => [['periode' => 'custom', 'dari' => '2000-01-01', 'sampai' => '2026-12-01']],
        ];
    }

    public function test_month_keys_melewati_pergantian_tahun(): void
    {
        $p = $this->make(['periode' => 'custom', 'dari' => '2026-11-20', 'sampai' => '2027-02-03']);

        $this->assertSame(['2026-11', '2026-12', '2027-01', '2027-02'], $p->monthKeys());
    }
}
