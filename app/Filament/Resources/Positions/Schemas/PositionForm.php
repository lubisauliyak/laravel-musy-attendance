<?php

namespace App\Filament\Resources\Positions\Schemas;

use App\Enums\GroupLevel;
use App\Models\Position;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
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
                    ->live()
                    ->afterStateUpdated(function (Get $get, Set $set, ?GroupLevel $state): void {
                        $groupId = $get('group_id') ?? auth()->user()?->group_id;

                        if ($groupId === null || $state === null) {
                            return;
                        }

                        $nextOrder = ((int) Position::withoutGlobalScopes()
                            ->where('group_id', $groupId)
                            ->where('level', $state)
                            ->max('sort_order')) + 1;

                        $set('sort_order', $nextOrder);
                    })
                    ->required(),
                TextInput::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->minValue(1)
                    ->default(function (Get $get): int {
                        $groupId = $get('group_id') ?? auth()->user()?->group_id;
                        $level = $get('level') ?? GroupLevel::Daerah;

                        if ($groupId === null) {
                            return 1;
                        }

                        return ((int) Position::withoutGlobalScopes()
                            ->where('group_id', $groupId)
                            ->where('level', $level)
                            ->max('sort_order')) + 1;
                    })
                    ->required(),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->inline(false)
                    ->default(true),
            ]);
    }
}
