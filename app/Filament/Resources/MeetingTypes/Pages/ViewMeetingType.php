<?php

namespace App\Filament\Resources\MeetingTypes\Pages;

use App\Filament\Resources\MeetingTypes\MeetingTypeResource;
use App\Models\MeetingType;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ViewMeetingType extends ViewRecord
{
    protected static string $resource = MeetingTypeResource::class;

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return 'Informasi Umum';
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Umum')
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('name')
                            ->label('Nama Jenis Musyawarah'),
                        TextEntry::make('group.name')
                            ->label('Grup'),
                        TextEntry::make('default_title')
                            ->label('Judul Bawaan')
                            ->placeholder('-'),
                        IconEntry::make('is_active')
                            ->label('Aktif')
                            ->boolean(),
                        TextEntry::make('participants_count')
                            ->label('Jumlah Peserta')
                            ->state(fn (MeetingType $record): int => $record->participants()->count()),
                    ])
                    ->columns(2),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->visible(fn (): bool => blank($this->activeRelationManager)),
            Action::make('manage_participants')
                ->label('Pilih Peserta')
                ->icon(Heroicon::OutlinedUsers)
                ->url(fn (MeetingType $record): string => MeetingTypeResource::getUrl('participants', ['record' => $record]))
                ->visible(fn (): bool => $this->activeRelationManager === 'participants'),
        ];
    }
}
