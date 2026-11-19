<?php

namespace Tests\Unit;

use App\Enums\TargetSegment;
use PHPUnit\Framework\TestCase;

class TargetSegmentTest extends TestCase
{
    public function test_tepat_lima_segmen_dengan_label_baku(): void
    {
        $this->assertSame([
            'Gamer / High Performance',
            'Office / Profesional',
            'Pelajar / Mahasiswa',
            'Pelajar Entry',
            'Profesional / Content Creator',
        ], TargetSegment::values());
    }

    public function test_from_label_mengabaikan_spasi_dan_huruf_besar_kecil(): void
    {
        $this->assertSame(TargetSegment::Gamer, TargetSegment::fromLabel('  gamer /  high performance '));
        $this->assertSame(TargetSegment::PelajarEntry, TargetSegment::fromLabel('PELAJAR ENTRY'));
    }

    public function test_label_tidak_dikenal_menghasilkan_null(): void
    {
        $this->assertNull(TargetSegment::fromLabel('Gaming'));
        $this->assertNull(TargetSegment::fromLabel('Bisnis/Enterprise'));
        $this->assertNull(TargetSegment::fromLabel(null));
    }
}