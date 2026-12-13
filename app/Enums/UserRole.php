<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasColor, HasLabel
{
    case Admin = 'admin';
    case Scanner = 'scanner';

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Admin => 'primary',
            self::Scanner => 'info',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Scanner => 'Petugas',
        };
    }
}
