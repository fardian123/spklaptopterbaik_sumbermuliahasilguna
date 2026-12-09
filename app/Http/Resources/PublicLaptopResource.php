<?php

namespace App\Http\Resources;

use App\Models\Alternative;

/**
 * SATU-SATUNYA bentuk data laptop yang boleh sampai ke halaman rekomendasi (daftar putih).
 * Sengaja TIDAK memuat: SKU, kode internal, skor, peringkat, bobot, nama metode, status tinjauan, harga aktual.
 * Menambah kunci di sini = keputusan privasi; jangan menambahkan tanpa mengubah DECISIONS (X-50) dan tes kebocoran.
 */
final class PublicLaptopResource
{
    public function __construct(
        private readonly Alternative $alternative,
        private readonly string $label,
        private readonly bool $primary,
        private readonly string $reason,
        private readonly string $priceName,
        private readonly string $priceRange,
    ) {
    }

    /** @return array<string, string|int|bool> */
    public function toArray(): array
    {
        $a = $this->alternative;

        return [
            'nama' => (string) $a->product_title,
            'vendor' => (string) $a->vendor,
            'prosesor' => (string) $a->processor,
            'ram' => $a->ram_label,
            'penyimpanan' => $a->storage_label,
            'gpu' => (string) $a->gpu,
            'layar' => (string) $a->screen,
            'stok' => (int) $a->stock,
            'kategori_harga' => $this->priceName,
            'rentang_harga' => $this->priceRange,
            'segmen' => $a->target_segment->label(),
            'label' => $this->label,
            'utama' => $this->primary,
            'alasan' => $this->reason,
        ];
    }
}
