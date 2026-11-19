<?php

namespace App\Services\Alternatives;

/** Mengubah teks spesifikasi menjadi angka. Tidak menebak: teks tak dikenal menghasilkan null. */
final class SpecParser
{
    /** "16 GB" => 16, "1 TB" => 1024, "512GB" => 512, "16" => 16 (dianggap GB). */
    public static function toGb(?string $text): ?int
    {
        if ($text === null) {
            return null;
        }

        $normalized = mb_strtolower(trim($text));
        if (! preg_match('/^(\d+(?:[.,]\d+)?)\s*(gb|g|tb|t)?$/u', $normalized, $match)) {
            return null;
        }

        $number = (float) str_replace(',', '.', $match[1]);
        $unit = $match[2] ?? 'gb';
        $gb = str_starts_with($unit, 't') ? $number * 1024 : $number;

        return (int) round($gb);
    }
}