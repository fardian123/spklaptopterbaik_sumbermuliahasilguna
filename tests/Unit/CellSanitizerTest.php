<?php

namespace Tests\Unit;

use App\Services\Export\CellSanitizer;
use PHPUnit\Framework\TestCase;

class CellSanitizerTest extends TestCase
{
    public function test_ekspor_memberi_awalan_pada_teks_berbahaya(): void
    {
        $this->assertSame("'=1+1", CellSanitizer::forExport('=1+1'));
        $this->assertSame("'+62812", CellSanitizer::forExport('+62812'));
        $this->assertSame("'-x", CellSanitizer::forExport('-x'));
        $this->assertSame("'@a", CellSanitizer::forExport('@a'));
        $this->assertSame('ACER', CellSanitizer::forExport('ACER'));
        $this->assertSame(16, CellSanitizer::forExport(16));
        $this->assertNull(CellSanitizer::forExport(null));
        $this->assertSame('', CellSanitizer::forExport(''));
    }

    public function test_impor_membuang_awalan_hanya_bila_diikuti_karakter_berbahaya(): void
    {
        $this->assertSame('=A1', CellSanitizer::fromImport("'=A1"));
        $this->assertSame("'Halo", CellSanitizer::fromImport("'Halo"));
        $this->assertSame('x', CellSanitizer::fromImport('  x  '));
        $this->assertNull(CellSanitizer::fromImport('   '));
        $this->assertNull(CellSanitizer::fromImport(null));
    }

    public function test_deteksi_teks_mirip_formula(): void
    {
        $this->assertTrue(CellSanitizer::looksLikeFormula('=SUM(A1)'));
        $this->assertTrue(CellSanitizer::looksLikeFormula('@cmd'));
        $this->assertFalse(CellSanitizer::looksLikeFormula('+62'));
        $this->assertFalse(CellSanitizer::looksLikeFormula('ACER'));
        $this->assertFalse(CellSanitizer::looksLikeFormula(''));
    }
}