<?php

namespace App\Filament\Resources\Positions\Tables;

use App\Enums\GroupLevel;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PositionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('group.name')
                    ->label('Grup')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Dapukan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('level')
                    ->label('Tingkat')
                    ->badge(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('level')
                    ->label('Tingkat')
                    ->options(GroupLevel::class),
                TernaryFilter::make('is_active')
                    ->label('Status Aktif'),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                ]),
            ]);
    }
}
