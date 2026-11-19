<?php

namespace App\Enums;

/**
 * Satu-satunya sumber kebenaran untuk lima segmen target.
 * Dipakai oleh form, validasi, import/export, filter admin, dan form publik.
 */
enum TargetSegment: string
{
    case Gamer = 'Gamer / High Performance';
    case Office = 'Office / Profesional';
    case Pelajar = 'Pelajar / Mahasiswa';
    case PelajarEntry = 'Pelajar Entry';
    case Profesional = 'Profesional / Content Creator';

    public function label(): string
    {
        return $this->value;
    }

    public function tone(): string
    {
        return match ($this) {
            self::Gamer => 'danger',
            self::Office => 'info',
            self::Pelajar => 'success',
            self::PelajarEntry => 'neutral',
            self::Profesional => 'warning',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** Opsi dropdown: [nilai => label]. */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    /** Cocokkan teks bebas (spasi/huruf besar berbeda) ke enum. Null bila tidak dikenal. */
    public static function fromLabel(?string $label): ?self
    {
        if ($label === null) {
            return null;
        }

        $needle = self::normalize($label);
        foreach (self::cases() as $case) {
            if (self::normalize($case->value) === $needle) {
                return $case;
            }
        }

        return null;
    }

    private static function normalize(string $text): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $text)));
    }
}