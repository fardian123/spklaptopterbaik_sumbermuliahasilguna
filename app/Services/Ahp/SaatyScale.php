<?php

namespace App\Services\Ahp;

/** Skala Saaty: 9..1 dan 1/2..1/9, dinyatakan sebagai teks agar pecahan tidak kehilangan presisi. */
final class SaatyScale
{
    /** @return list<string> */
    public static function values(): array
    {
        $values = [];
        for ($i = 9; $i >= 2; $i--) {
            $values[] = (string) $i;
        }
        $values[] = '1';
        for ($i = 2; $i <= 9; $i++) {
            $values[] = '1/'.$i;
        }

        return $values;
    }

    public static function parse(string $label): ?float
    {
        $label = trim($label);

        if (preg_match('/^[1-9]$/', $label)) {
            return (float) $label;
        }
        if (preg_match('/^1\/([2-9])$/', $label, $m)) {
            return 1 / (int) $m[1];
        }

        return null;
    }

    /** Nilai angka (1..9 atau kebalikannya) menjadi teks skala, mis. 0.3333 menjadi "1/3". */
    public static function format(float $value): string
    {
        if ($value >= 1 - 1e-9) {
            return (string) (int) round($value);
        }

        return '1/'.(int) round(1 / $value);
    }

    public static function reciprocalLabel(string $label): string
    {
        if ($label === '1') {
            return '1';
        }
        if (str_contains($label, '/')) {
            return explode('/', $label)[1];
        }

        return '1/'.$label;
    }

    /** @return list<array{0:string,1:string}> */
    public static function legend(): array
    {
        return [
            ['1', 'Sama penting'],
            ['3', 'Sedikit lebih penting'],
            ['5', 'Lebih penting'],
            ['7', 'Sangat lebih penting'],
            ['9', 'Mutlak lebih penting'],
            ['2, 4, 6, 8', 'Nilai antara dua pertimbangan'],
            ['1/2 ... 1/9', 'Kebalikan: kriteria baris kurang penting dibanding kolom'],
        ];
    }
}