<?php

namespace Tests\Unit;

use App\Services\Ahp\SaatyScale;
use PHPUnit\Framework\TestCase;

class SaatyScaleTest extends TestCase
{
    public function test_ada_tujuh_belas_nilai_skala_berurutan(): void
    {
        $values = SaatyScale::values();

        $this->assertCount(17, $values);
        $this->assertSame('9', $values[0]);
        $this->assertSame('1', $values[8]);
        $this->assertSame('1/9', $values[16]);
    }

    public function test_parse_mengubah_teks_menjadi_angka(): void
    {
        $this->assertSame(5.0, SaatyScale::parse('5'));
        $this->assertEqualsWithDelta(1 / 3, SaatyScale::parse('1/3'), 1e-12);
        $this->assertNull(SaatyScale::parse('10'));
        $this->assertNull(SaatyScale::parse('0'));
        $this->assertNull(SaatyScale::parse('1/1'));
        $this->assertNull(SaatyScale::parse('abc'));
    }

    public function test_format_mengubah_angka_menjadi_teks(): void
    {
        $this->assertSame('7', SaatyScale::format(7.0));
        $this->assertSame('1', SaatyScale::format(1.0));
        $this->assertSame('1/4', SaatyScale::format(0.25));
        $this->assertSame('1/3', SaatyScale::format(1 / 3));
    }

    public function test_label_kebalikan(): void
    {
        $this->assertSame('1', SaatyScale::reciprocalLabel('1'));
        $this->assertSame('1/5', SaatyScale::reciprocalLabel('5'));
        $this->assertSame('5', SaatyScale::reciprocalLabel('1/5'));
    }
}