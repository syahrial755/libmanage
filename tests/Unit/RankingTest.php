<?php

namespace Tests\Unit;

use App\Services\Reporting\MonthlySeries;
use App\Services\Reporting\Ranking;
use PHPUnit\Framework\TestCase;

class RankingTest extends TestCase
{
    private function row(int $id, string $name, int $count, int $books = 0): array
    {
        return ['id' => $id, 'name' => $name, 'loan_count' => $count, 'book_count' => $books];
    }

    public function test_urut_nilai_menurun_lalu_nama_menaik(): void
    {
        $top = Ranking::top([
            $this->row(1, 'Cosmos', 3),
            $this->row(2, 'bumi manusia', 5),
            $this->row(3, 'Atlas', 3),
        ], 'loan_count', 10);

        $this->assertSame(['bumi manusia', 'Atlas', 'Cosmos'], array_column($top, 'name'));
    }

    public function test_peringkat_kembar_melompat(): void
    {
        $top = Ranking::top([
            $this->row(1, 'A', 5),
            $this->row(2, 'B', 5),
            $this->row(3, 'C', 4),
            $this->row(4, 'D', 1),
        ], 'loan_count', 10);

        $this->assertSame([1, 1, 3, 4], array_column($top, 'rank'));
    }

    public function test_batas_limit(): void
    {
        $rows = [];
        for ($i = 1; $i <= 8; $i++) {
            $rows[] = $this->row($i, "Buku {$i}", 10 - $i);
        }

        $this->assertCount(5, Ranking::top($rows, 'loan_count', 5));
        $this->assertSame([], Ranking::top($rows, 'loan_count', 0));
        $this->assertSame([], Ranking::top([], 'loan_count', 5));
    }

    public function test_nilai_kedua_memutus_seri(): void
    {
        $top = Ranking::top([
            $this->row(1, 'Andi', 2, 3),
            $this->row(2, 'Budi', 2, 5),
            $this->row(3, 'Cici', 2, 5),
        ], 'loan_count', 10, 'name', 'book_count');

        $this->assertSame(['Budi', 'Cici', 'Andi'], array_column($top, 'name'));
        // Budi dan Cici benar-benar kembar (nilai utama dan kedua sama).
        $this->assertSame([1, 1, 3], array_column($top, 'rank'));
    }

    public function test_seri_penuh_diurut_id_agar_deterministik(): void
    {
        $top = Ranking::top([
            $this->row(9, 'Sama', 1),
            $this->row(4, 'Sama', 1),
        ], 'loan_count', 10);

        $this->assertSame([4, 9], array_column($top, 'id'));
    }

    public function test_nilai_string_dari_database_dibandingkan_sebagai_angka(): void
    {
        $top = Ranking::top([
            ['id' => 1, 'name' => 'A', 'loan_count' => '9'],
            ['id' => 2, 'name' => 'B', 'loan_count' => '10'],
        ], 'loan_count', 10);

        $this->assertSame(['B', 'A'], array_column($top, 'name'));
    }

    public function test_deret_bulanan_mengisi_bulan_kosong_dengan_nol(): void
    {
        $series = MonthlySeries::fill(
            ['2026-10', '2026-11', '2026-12'],
            ['2026-10' => '15000.00', '2026-12' => 3000]
        );

        $this->assertSame(['2026-10' => 15000.0, '2026-11' => 0.0, '2026-12' => 3000.0], $series);
    }

    public function test_label_bulan(): void
    {
        $this->assertSame('Des 2026', MonthlySeries::label('2026-12'));
        $this->assertSame('Mei 2027', MonthlySeries::label('2027-05'));
        $this->assertSame('bukan-bulan', MonthlySeries::label('bukan-bulan'));
        $this->assertSame('2026-13', MonthlySeries::label('2026-13'));
    }
}
