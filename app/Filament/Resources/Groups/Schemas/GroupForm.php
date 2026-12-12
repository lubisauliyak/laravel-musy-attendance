<?php

namespace App\Filament\Resources\Groups\Schemas;

use App\Enums\GroupLevel;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class GroupForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('parent_id')
                    ->default(null),
                Hidden::make('level')
                    ->default(GroupLevel::Daerah->value),
                TextInput::make('name')
                    ->label('Nama Grup')
                    ->required()
                    ->maxLength(150),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->inline(false)
                    ->default(true),
            ]);
    }
}
