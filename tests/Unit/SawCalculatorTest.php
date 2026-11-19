<?php

namespace Tests\Unit;

use App\Services\Saw\SawCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SawCalculatorTest extends TestCase
{
    private SawCalculator $saw;

    protected function setUp(): void
    {
        parent::setUp();
        $this->saw = new SawCalculator();
    }

    public function test_benefit_dinormalisasi_dengan_maks_dan_diurutkan(): void
    {
        $criteria = [['id' => 1, 'type' => 'benefit', 'weight' => 0.6], ['id' => 2, 'type' => 'benefit', 'weight' => 0.4]];
        $r = $this->saw->calculate($criteria, [
            'A' => [1 => 80, 2 => 4],
            'B' => [1 => 100, 2 => 2],
            'C' => [1 => 50, 2 => 5],
        ]);

        $this->assertEqualsWithDelta(0.8, $r['alternatives']['A']['normalized'][1], 1e-9);
        $this->assertEqualsWithDelta(0.8, $r['alternatives']['A']['score'], 1e-9);
        $this->assertEqualsWithDelta(0.76, $r['alternatives']['B']['score'], 1e-9);
        $this->assertEqualsWithDelta(0.70, $r['alternatives']['C']['score'], 1e-9);
        $this->assertSame(['A', 'B', 'C'], $r['order']);
        $this->assertSame([1, 2, 3], [$r['alternatives']['A']['rank'], $r['alternatives']['B']['rank'], $r['alternatives']['C']['rank']]);
        $this->assertSame(100.0, $r['stats'][1]['max']);
        $this->assertSame(50.0, $r['stats'][1]['min']);
    }

    public function test_cost_memakai_min_dibagi_x(): void
    {
        $r = $this->saw->calculate([['id' => 1, 'type' => 'cost', 'weight' => 1.0]], [
            'A' => [1 => 2], 'B' => [1 => 4], 'C' => [1 => 8],
        ]);

        $this->assertEqualsWithDelta(1.0, $r['alternatives']['A']['normalized'][1], 1e-9);
        $this->assertEqualsWithDelta(0.5, $r['alternatives']['B']['normalized'][1], 1e-9);
        $this->assertEqualsWithDelta(0.25, $r['alternatives']['C']['normalized'][1], 1e-9);
        $this->assertSame(['A', 'B', 'C'], $r['order']);
    }

    public function test_benefit_dan_cost_digabung(): void
    {
        $r = $this->saw->calculate(
            [['id' => 1, 'type' => 'benefit', 'weight' => 0.5], ['id' => 2, 'type' => 'cost', 'weight' => 0.5]],
            ['A' => [1 => 10, 2 => 5], 'B' => [1 => 5, 2 => 10]]
        );

        $this->assertEqualsWithDelta(1.0, $r['alternatives']['A']['score'], 1e-9);
        $this->assertEqualsWithDelta(0.5, $r['alternatives']['B']['score'], 1e-9);
    }

    public function test_skor_sama_berperingkat_sama_dan_urut_natural_menurut_kode(): void
    {
        $r = $this->saw->calculate([['id' => 1, 'type' => 'benefit', 'weight' => 1.0]], [
            'A10' => [1 => 5], 'A2' => [1 => 5], 'A3' => [1 => 2],
        ]);

        $this->assertSame(['A2', 'A10', 'A3'], $r['order']);
        $this->assertSame(1, $r['alternatives']['A2']['rank']);
        $this->assertSame(1, $r['alternatives']['A10']['rank']);
        $this->assertSame(3, $r['alternatives']['A3']['rank']);
    }

    public function test_benefit_dengan_semua_nilai_nol_tidak_membagi_nol(): void
    {
        $r = $this->saw->calculate([['id' => 1, 'type' => 'benefit', 'weight' => 1.0]], [
            'A' => [1 => 0], 'B' => [1 => 0],
        ]);

        $this->assertSame(0.0, $r['alternatives']['A']['normalized'][1]);
        $this->assertSame(0.0, $r['alternatives']['A']['score']);
    }

    public function test_cost_dengan_nilai_nol_menjadi_terbaik(): void
    {
        $r = $this->saw->calculate([['id' => 1, 'type' => 'cost', 'weight' => 1.0]], [
            'A' => [1 => 0], 'B' => [1 => 2], 'C' => [1 => 4],
        ]);

        $this->assertSame(1.0, $r['alternatives']['A']['normalized'][1]);
        $this->assertSame(0.0, $r['alternatives']['B']['normalized'][1]);
        $this->assertSame(0.0, $r['alternatives']['C']['normalized'][1]);
    }

    public function test_nilai_kosong_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->saw->calculate([['id' => 1, 'type' => 'benefit', 'weight' => 1.0]], ['A' => [1 => null]]);
    }

    public function test_nilai_negatif_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->saw->calculate([['id' => 1, 'type' => 'benefit', 'weight' => 1.0]], ['A' => [1 => -1]]);
    }

    public function test_kriteria_yang_hilang_pada_alternatif_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->saw->calculate(
            [['id' => 1, 'type' => 'benefit', 'weight' => 0.5], ['id' => 2, 'type' => 'benefit', 'weight' => 0.5]],
            ['A' => [1 => 3]]
        );
    }

    public function test_masukan_kosong_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->saw->calculate([['id' => 1, 'type' => 'benefit', 'weight' => 1.0]], []);
    }
}