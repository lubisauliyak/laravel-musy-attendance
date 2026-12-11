<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum MeetingStatus: string implements HasLabel
{
    case Draft = 'draft';
    case Published = 'published';
    case Closed = 'closed';

    public function getLabel(): string
    {
        return $this->label();
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Published => 'Dipublikasikan',
            self::Closed => 'Ditutup',
        };
    }
}
