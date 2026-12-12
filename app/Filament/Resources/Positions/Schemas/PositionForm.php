<?php

namespace App\Filament\Resources\Positions\Schemas;

use App\Enums\GroupLevel;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PositionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('group_id')
                    ->default(fn (): ?int => auth()->user()?->group_id),
                TextInput::make('name')
                    ->label('Nama Dapukan')
                    ->required()
                    ->maxLength(100),
                Select::make('level')
                    ->label('Tingkat')
                    ->options(GroupLevel::class)
                    ->default(GroupLevel::Daerah)
                    ->required(),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->inline(false)
                    ->default(true),
            ]);
    }
}
