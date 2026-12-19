<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AttendanceStatus: string implements HasLabel
{
    case Present = 'present';
    case Excused = 'excused';

    public function getLabel(): string
    {
        return $this->label();
    }

    public function label(): string
    {
        return match ($this) {
            self::Present => 'Hadir',
            self::Excused => 'Izin',
        };
    }

    public static function shortCodeFor(?string $status): string
    {
        return match ($status) {
            self::Present->value, 'hadir' => 'H',
            self::Excused->value, 'izin' => 'I',
            'tidak_hadir', null => 'TH',
            default => '-',
        };
    }

    public static function labelFor(?string $status): string
    {
        return match ($status) {
            self::Present->value, 'hadir' => self::Present->label(),
            self::Excused->value, 'izin' => self::Excused->label(),
            default => 'Tidak Hadir',
        };
    }

    public static function badgeClassesFor(?string $status): string
    {
        return match ($status) {
            self::Present->value, 'hadir' => 'bg-emerald-100 text-emerald-800',
            self::Excused->value, 'izin' => 'bg-amber-100 text-amber-800',
            'tidak_hadir' => 'bg-red-100 text-red-800',
            default => 'bg-slate-100 border border-slate-200 text-slate-700',
        };
    }
}
