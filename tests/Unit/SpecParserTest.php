<?php

namespace Tests\Unit;

use App\Services\Alternatives\SpecParser;
use PHPUnit\Framework\TestCase;

class SpecParserTest extends TestCase
{
    public function test_mengubah_teks_ukuran_menjadi_gb(): void
    {
        $this->assertSame(16, SpecParser::toGb('16 GB'));
        $this->assertSame(512, SpecParser::toGb('512GB'));
        $this->assertSame(1024, SpecParser::toGb('1 TB'));
        $this->assertSame(2048, SpecParser::toGb('2 tb'));
        $this->assertSame(16, SpecParser::toGb('16'));
    }

    public function test_teks_tidak_dikenal_menghasilkan_null(): void
    {
        $this->assertNull(SpecParser::toGb(null));
        $this->assertNull(SpecParser::toGb(''));
        $this->assertNull(SpecParser::toGb('banyak'));
        $this->assertNull(SpecParser::toGb('16 MB'));
    }
}