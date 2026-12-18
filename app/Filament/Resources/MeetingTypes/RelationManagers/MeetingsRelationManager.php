<?php

namespace App\Filament\Resources\MeetingTypes\RelationManagers;

use App\Enums\MeetingStatus;
use App\Filament\Resources\Meetings\MeetingResource;
use App\Models\Meeting;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class MeetingsRelationManager extends RelationManager
{
    protected static string $relationship = 'meetings';

    protected static ?string $title = 'Musyawarah';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->meetings()->count();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Daftar Musyawarah')
            ->defaultSort('starts_at', 'desc')
            ->recordUrl(fn (Meeting $record): string => MeetingResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('group.name')
                    ->label('Grup')
                    ->sortable(),
                TextColumn::make('starts_at')
                    ->label('Waktu Mulai')
                    ->dateTime('d M Y H:i', 'Asia/Jakarta')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(MeetingStatus::class),
            ]);
    }
}
