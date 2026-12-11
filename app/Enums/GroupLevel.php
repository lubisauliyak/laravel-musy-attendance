<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum GroupLevel: string implements HasLabel
{
    case Daerah = 'daerah';
    case Desa = 'desa';
    case Kelompok = 'kelompok';

    public function getLabel(): string
    {
        return $this->label();
    }

    public function label(): string
    {
        return match ($this) {
            self::Daerah => 'Daerah',
            self::Desa => 'Desa',
            self::Kelompok => 'Kelompok',
        };
    }
}
