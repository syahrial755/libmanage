<?php

namespace Tests\Unit;

use App\Services\Reporting\CsvFormatter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CsvFormatterTest extends TestCase
{
    /**
     * @dataProvider awalanBerbahaya
     */
    #[DataProvider('awalanBerbahaya')]
    public function test_sel_teks_berawalan_rumus_diberi_apostrof(string $input): void
    {
        $this->assertSame("'".$input, CsvFormatter::cell($input));
    }

    public static function awalanBerbahaya(): array
    {
        return [['=1+1'], ['+62812'], ['-cmd'], ['@SUM(A1)'], ["\tTab"], ["\rCR"]];
    }

    public function test_teks_biasa_angka_dan_null_tidak_berubah(): void
    {
        $this->assertSame('Bumi Manusia', CsvFormatter::cell('Bumi Manusia'));
        $this->assertSame('a=b', CsvFormatter::cell('a=b'));
        $this->assertSame('', CsvFormatter::cell(''));
        $this->assertSame('', CsvFormatter::cell(null));
        $this->assertSame(-5, CsvFormatter::cell(-5));   // angka negatif bukan teks
        $this->assertSame(3000.5, CsvFormatter::cell(3000.5));
    }

    public function test_row(): void
    {
        $this->assertSame([1, "'=x", '', 'ok'], CsvFormatter::row([1, '=x', null, 'ok']));
    }
}
