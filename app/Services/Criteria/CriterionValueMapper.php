<?php

namespace App\Services\Criteria;

use App\Models\Alternative;
use App\Models\Criterion;
use App\Models\CriterionValueMap;

/**
 * Menerjemahkan atribut alternatif menjadi nilai numerik kriteria berdasarkan tabel pemetaan.
 * Tidak pernah menebak: bila tidak ada pemetaan yang cocok, hasilnya null.
 */
class CriterionValueMapper
{
    /**
     * Normalisasi untuk pencocokan teks. Menyamakan huruf besar/kecil, semua jenis spasi, karakter tak
     * kasatmata, berbagai tanda hubung/minus, serta tanda kutip pintar (sering dihasilkan koreksi otomatis Excel).
     */
    public static function normalize(string $text): string
    {
        // Karakter tak kasatmata: spasi lebar nol, joiner, word joiner, BOM, soft hyphen.
        $text = preg_replace('/[\x{200B}-\x{200D}\x{2060}\x{FEFF}\x{00AD}]/u', '', $text) ?? $text;
        // Tanda hubung/minus Unicode menjadi "-".
        $text = preg_replace('/[\x{2010}-\x{2015}\x{2212}]/u', '-', $text) ?? $text;
        // Kutip ganda pintar dan prime menjadi ".
        $text = preg_replace('/[\x{201C}-\x{201F}\x{2033}\x{FF02}]/u', '"', $text) ?? $text;
        // Kutip tunggal pintar menjadi '.
        $text = preg_replace('/[\x{2018}\x{2019}\x{201B}\x{2032}]/u', "'", $text) ?? $text;
        // Semua jenis spasi (termasuk non-breaking) menjadi satu spasi.
        $text = preg_replace('/[\s\x{00A0}\x{1680}\x{2000}-\x{200A}\x{202F}\x{205F}\x{3000}]+/u', ' ', $text) ?? $text;

        return mb_strtolower(trim($text));
    }

    public function score(Criterion $criterion, Alternative $alternative): ?float
    {
        $attribute = $criterion->source_attribute->attribute();
        if ($attribute === null) {
            return null;
        }

        return $this->scoreForRaw($criterion, $alternative->getAttribute($attribute));
    }

    public function scoreForRaw(Criterion $criterion, mixed $raw): ?float
    {
        $kind = $criterion->source_attribute->mapKind();
        if ($kind === null || $raw === null || $raw === '') {
            return null;
        }

        $maps = $criterion->relationLoaded('valueMaps') ? $criterion->valueMaps : $criterion->valueMaps()->get();

        if ($kind === 'exact') {
            $needle = self::normalize((string) $raw);
            $hit = $maps->first(
                fn(CriterionValueMap $map) => $map->match_type === 'exact'
                    && self::normalize((string) $map->match_text) === $needle
            );

            return $hit?->score;
        }

        if (!is_numeric($raw)) {
            return null;
        }

        $hit = $maps
            ->filter(fn(CriterionValueMap $map) => $map->match_type === 'min'
                && $map->match_number !== null
                && $map->match_number <= (float) $raw)
            ->sortByDesc('match_number')
            ->first();

        return $hit?->score;
    }
}