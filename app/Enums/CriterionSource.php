<?php

namespace App\Enums;

/**
 * Atribut alternatif yang menjadi sumber nilai sebuah kriteria.
 * Vendor, kode, dan SKU sengaja tidak ada di sini: itu identitas, bukan nilai preferensi.
 */
enum CriterionSource: string
{
    case PriceCategory = 'price_category';
    case Processor = 'processor';
    case Ram = 'ram_gb';
    case Storage = 'storage_gb';
    case Gpu = 'gpu';
    case Screen = 'screen';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::PriceCategory => 'Kategori harga',
            self::Processor => 'Prosesor',
            self::Ram => 'RAM (GB)',
            self::Storage => 'Storage (GB)',
            self::Gpu => 'Kartu grafis (GPU)',
            self::Screen => 'Layar',
            self::Manual => 'Manual (diisi admin per alternatif)',
        };
    }

    /** Kolom pada tabel alternatives; null untuk sumber manual. */
    public function attribute(): ?string
    {
        return $this === self::Manual ? null : $this->value;
    }

    /**
     * Jenis pemetaan nilai:
     *  - 'exact' : teks atribut dicocokkan persis ke skor
     *  - 'min'   : angka atribut >= ambang tertinggi yang terpenuhi
     *  - null    : tidak ada pemetaan
     */
    public function mapKind(): ?string
    {
        return match ($this) {
            self::PriceCategory, self::Processor, self::Gpu, self::Screen => 'exact',
            self::Ram, self::Storage => 'min',
            self::Manual => null,
        };
    }
}