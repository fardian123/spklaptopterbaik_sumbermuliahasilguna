<?php

namespace Tests\Unit;

use App\Services\Weights\WeightService;
use DomainException;
use PHPUnit\Framework\TestCase;

class WeightServiceTest extends TestCase
{
    public function test_normalisasi_menjaga_proporsi_dan_total_satu(): void
    {
        $result = (new WeightService())->normalize([1 => 3.0, 2 => 2.0, 3 => 1.5, 4 => 1.5, 5 => 1.0, 6 => 1.0]);

        $this->assertEqualsWithDelta(1.0, array_sum($result), 1e-9);
        $this->assertEqualsWithDelta(0.3, $result[1], 1e-9);
        $this->assertEqualsWithDelta(0.1, $result[6], 1e-9);
    }

    public function test_sisa_pembulatan_ditambahkan_ke_bobot_terbesar(): void
    {
        $result = (new WeightService())->normalize([1 => 1.0, 2 => 1.0, 3 => 1.0, 4 => 0.0]);

        $this->assertEqualsWithDelta(1.0, array_sum($result), 1e-9);
        $this->assertEqualsWithDelta(0.0, $result[4], 1e-12);
    }

    public function test_normalisasi_total_nol_ditolak(): void
    {
        $this->expectException(DomainException::class);

        (new WeightService())->normalize([1 => 0.0, 2 => 0.0]);
    }
}