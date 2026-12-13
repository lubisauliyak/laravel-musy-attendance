<?php

namespace App\Filament\Resources\Positions\Tables;

use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PositionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('level')->orderBy('sort_order')->orderBy('name'))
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
                    ->badge()
                    ->sortable(),
                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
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
