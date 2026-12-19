<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum GroupLevel: string implements HasColor, HasLabel
{
    case Daerah = 'daerah';
    case Desa = 'desa';
    case Kelompok = 'kelompok';

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Daerah => 'primary',
            self::Desa => 'info',
            self::Kelompok => 'gray',
        };
    }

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

    public function code(): string
    {
        return match ($this) {
            self::Daerah => 'DRH',
            self::Desa => 'DES',
            self::Kelompok => 'KEL',
        };
    }
}
