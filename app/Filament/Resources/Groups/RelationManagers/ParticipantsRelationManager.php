<?php

namespace App\Filament\Resources\Groups\RelationManagers;

use App\Filament\Resources\Participants\ParticipantResource;
use App\Filament\Resources\Participants\Schemas\ParticipantForm;
use App\Filament\Resources\Participants\Tables\ParticipantsTable;
use App\Models\Participant;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ParticipantsRelationManager extends RelationManager
{
    protected static string $relationship = 'participants';

    protected static ?string $title = 'Peserta';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->participants()->count();
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return ParticipantForm::configure($schema);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->recordUrl(fn (Participant $record): string => ParticipantResource::getUrl('view', ['record' => $record]))
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Peserta'),
            ])
            ->columns([
                TextColumn::make('member_code')
                    ->label('Kode')
                    ->searchable(),
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('position.name')
                    ->label('Dapukan')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('position_id')
                    ->label('Dapukan')
                    ->relationship('position', 'name'),
                TernaryFilter::make('is_active')
                    ->label('Status Aktif'),
            ])
            ->recordActions([
                ParticipantsTable::recordActionGroup(),
            ])
            ->toolbarActions([
                ParticipantsTable::bulkActionGroup(),
            ]);
    }
}
