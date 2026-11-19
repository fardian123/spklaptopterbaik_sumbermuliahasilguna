<?php

namespace App\Services\Export;

/**
 * Pencegahan formula injection pada CSV/Excel. Sel teks yang diawali = + - @ (atau tab/CR) diberi
 * awalan apostrof saat diekspor, dan awalan itu dibuang lagi saat diimpor.
 */
final class CellSanitizer
{
    public static function forExport(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        return in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }

    public static function fromImport(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);
        if (strlen($value) > 1 && $value[0] === "'" && in_array($value[1], ['=', '+', '-', '@'], true)) {
            $value = substr($value, 1);
        }

        return $value === '' ? null : $value;
    }

    /** Teks impor yang tampak seperti formula ditolak. */
    public static function looksLikeFormula(string $value): bool
    {
        return $value !== '' && in_array($value[0], ['=', '@'], true);
    }
}