<?php

namespace App\Filament\Resources\MeetingTypes\Tables;

use App\Filament\Resources\MeetingTypes\MeetingTypeResource;
use App\Models\MeetingType;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class MeetingTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Jenis Musy')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('group.name')
                    ->label('Grup')
                    ->sortable(),
                TextColumn::make('default_title')
                    ->label('Judul Bawaan')
                    ->placeholder('-'),
                TextColumn::make('participants_count')
                    ->label('Jumlah Peserta')
                    ->counts('participants'),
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
                    Action::make('manage_participants')
                        ->label('Pilih Peserta')
                        ->icon(Heroicon::OutlinedUsers)
                        ->url(fn (MeetingType $record): string => MeetingTypeResource::getUrl('participants', ['record' => $record])),
                    EditAction::make(),
                ]),
            ]);
    }
}
