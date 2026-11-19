<?php

namespace Tests\Unit;

use App\Services\Ahp\AhpService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class AhpServiceTest extends TestCase
{
    private AhpService $ahp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ahp = new AhpService();
    }

    public function test_matriks_identitas_memberi_bobot_sama_dan_konsisten(): void
    {
        $r = $this->ahp->calculate([[1, 1, 1], [1, 1, 1], [1, 1, 1]]);

        foreach ($r['weights'] as $w) {
            $this->assertEqualsWithDelta(1 / 3, $w, 1e-9);
        }
        $this->assertEqualsWithDelta(0, $r['ci'], 1e-9);
        $this->assertEqualsWithDelta(0, $r['cr'], 1e-9);
        $this->assertTrue($r['is_consistent']);
    }

    public function test_matriks_konsisten_sempurna(): void
    {
        $r = $this->ahp->calculate([[1, 2, 4], [1 / 2, 1, 2], [1 / 4, 1 / 2, 1]]);

        $this->assertEqualsWithDelta(4 / 7, $r['weights'][0], 1e-9);
        $this->assertEqualsWithDelta(2 / 7, $r['weights'][1], 1e-9);
        $this->assertEqualsWithDelta(1 / 7, $r['weights'][2], 1e-9);
        $this->assertEqualsWithDelta(3.0, $r['lambda_max'], 1e-9);
        $this->assertEqualsWithDelta(1.0, array_sum($r['weights']), 1e-12);
        $this->assertSame(0.58, $r['ri']);
        $this->assertTrue($r['is_consistent']);
    }

    public function test_satu_kriteria_otomatis_konsisten(): void
    {
        $r = $this->ahp->calculate([[1]]);

        $this->assertSame([1.0], $r['weights']);
        $this->assertSame(0.0, $r['ci']);
        $this->assertSame(0.0, $r['cr']);
        $this->assertTrue($r['is_consistent']);
    }

    public function test_dua_kriteria_otomatis_konsisten(): void
    {
        $r = $this->ahp->calculate([[1, 3], [1 / 3, 1]]);

        $this->assertEqualsWithDelta(0.75, $r['weights'][0], 1e-9);
        $this->assertEqualsWithDelta(0.25, $r['weights'][1], 1e-9);
        $this->assertSame(0.0, $r['ri']);
        $this->assertSame(0.0, $r['cr']);
        $this->assertTrue($r['is_consistent']);
    }

    public function test_matriks_siklik_tidak_konsisten(): void
    {
        // A > B (9), B > C (9), C > A (9): saling bertentangan.
        $r = $this->ahp->calculate([[1, 9, 1 / 9], [1 / 9, 1, 9], [9, 1 / 9, 1]]);

        $this->assertEqualsWithDelta(10.1111, $r['lambda_max'], 0.001);
        $this->assertEqualsWithDelta(3.5556, $r['ci'], 0.001);
        $this->assertGreaterThan(0.10, $r['cr']);
        $this->assertFalse($r['is_consistent']);
    }

    public function test_matriks_tidak_resiprokal_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->ahp->calculate([[1, 2], [3, 1]]);
    }

    public function test_matriks_kosong_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->ahp->calculate([]);
    }

    public function test_lebih_dari_sepuluh_kriteria_ditolak(): void
    {
        $identity = [];
        for ($i = 0; $i < 11; $i++) {
            $identity[$i] = array_fill(0, 11, 1.0);
        }

        $this->expectException(InvalidArgumentException::class);

        $this->ahp->calculate($identity);
    }

    public function test_membangun_matriks_dari_segitiga_atas(): void
    {
        $m = $this->ahp->buildMatrix([10, 20, 30], [10 => [20 => '3', 30 => '1/5'], 20 => [30 => '2']]);

        $this->assertSame(1.0, $m[0][0]);
        $this->assertSame(3.0, $m[0][1]);
        $this->assertEqualsWithDelta(1 / 3, $m[1][0], 1e-12);
        $this->assertEqualsWithDelta(0.2, $m[0][2], 1e-12);
        $this->assertEqualsWithDelta(5.0, $m[2][0], 1e-12);
        $this->assertSame(2.0, $m[1][2]);
    }

    public function test_pasangan_yang_hilang_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->ahp->buildMatrix([10, 20, 30], [10 => [20 => '3'], 20 => [30 => '2']]);
    }
}