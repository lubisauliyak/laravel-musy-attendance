<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AttendanceSource: string implements HasLabel
{
    case Qr = 'qr';
    case Manual = 'manual';

    public function getLabel(): string
    {
        return $this->label();
    }

    public function label(): string
    {
        return match ($this) {
            self::Qr => 'Scan QR',
            self::Manual => 'Input Manual',
        };
    }
}
