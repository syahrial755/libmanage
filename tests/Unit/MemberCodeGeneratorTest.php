<?php

namespace Tests\Unit;

use App\Services\MemberCodeGenerator;
use PHPUnit\Framework\TestCase;

class MemberCodeGeneratorTest extends TestCase
{
    public function test_format_and_next(): void
    {
        $gen = new MemberCodeGenerator();

        $this->assertSame('MBR-0001', $gen->format(1));
        $this->assertSame('MBR-0001', $gen->next(null));
        $this->assertSame('MBR-0010', $gen->next('MBR-0009'));
        $this->assertSame('MBR-10000', $gen->next('MBR-9999'));
        $this->assertSame('MBR-0001', $gen->next('kode-rusak'));
    }
}
