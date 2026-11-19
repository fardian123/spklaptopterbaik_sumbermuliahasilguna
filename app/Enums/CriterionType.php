<?php

namespace App\Enums;

enum CriterionType: string
{
    case Benefit = 'benefit';
    case Cost = 'cost';

    public function label(): string
    {
        return match ($this) {
            self::Benefit => 'Benefit (semakin besar semakin baik)',
            self::Cost => 'Cost (semakin kecil semakin baik)',
        };
    }

    public function shortLabel(): string
    {
        return $this === self::Benefit ? 'Benefit' : 'Cost';
    }

    public function tone(): string
    {
        return $this === self::Benefit ? 'info' : 'warning';
    }
}