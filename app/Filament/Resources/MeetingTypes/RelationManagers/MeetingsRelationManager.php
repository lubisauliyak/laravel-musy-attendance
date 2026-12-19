<?php

namespace App\Filament\Resources\MeetingTypes\RelationManagers;

use App\Enums\MeetingStatus;
use App\Filament\Resources\Meetings\MeetingResource;
use App\Filament\Resources\Meetings\Tables\MeetingsTable;
use App\Models\Meeting;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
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
            ->headerActions([
                Action::make('create_meeting')
                    ->label('Buat Musyawarah')
                    ->icon(Heroicon::OutlinedPlus)
                    ->color('primary')
                    ->url(fn (): string => MeetingResource::getUrl('create', ['meeting_type' => $this->getOwnerRecord()->getRouteKey()])),
            ])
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
                TextColumn::make('meeting_participants_count')
                    ->label('Peserta')
                    ->counts('meetingParticipants')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(MeetingStatus::class),
            ])
            ->recordActions([
                MeetingsTable::recordActionGroup(),
            ]);
    }
}
