<?php

namespace App\Filament\Resources\MeetingTypes\Pages;

use App\Enums\MeetingStatus;
use App\Filament\Concerns\HasResourceBreadcrumbs;
use App\Filament\Resources\MeetingTypes\MeetingTypeResource;
use App\Filament\Resources\MeetingTypes\RelationManagers\MeetingsRelationManager;
use App\Filament\Resources\MeetingTypes\RelationManagers\ParticipantsRelationManager;
use App\Models\MeetingType;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ViewMeetingType extends ViewRecord
{
    use HasResourceBreadcrumbs;

    protected static string $resource = MeetingTypeResource::class;

    /**
     * @return array<class-string>
     */
    public function getRelationManagers(): array
    {
        return [];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('meeting_type_tabs')
                    ->columnSpanFull()
                    ->persistTabInQueryString('tab')
                    ->tabs([
                        Tab::make('Informasi Umum')
                            ->id('informasi-umum')
                            ->schema([
                                Section::make('Informasi Utama')
                                    ->headerActions([
                                        EditAction::make(),
                                    ])
                                    ->schema([
                                        TextEntry::make('name')
                                            ->label('Nama Jenis Musyawarah'),
                                        TextEntry::make('default_title')
                                            ->label('Judul Bawaan')
                                            ->placeholder('-'),
                                        TextEntry::make('participants_count')
                                            ->label('Jumlah Peserta')
                                            ->state(fn (MeetingType $record): int => $record->participants()->count()),
                                    ])
                                    ->columns(2),
                                Section::make('Status & Lingkup')
                                    ->schema([
                                        TextEntry::make('group.name')
                                            ->label('Grup'),
                                        IconEntry::make('is_active')
                                            ->label('Aktif')
                                            ->boolean(),
                                    ])
                                    ->columns(2),
                            ]),
                        Tab::make('Peserta')
                            ->id('peserta')
                            ->badge(fn (MeetingType $record): int => $record->participants()->count())
                            ->schema([
                                Livewire::make(
                                    ParticipantsRelationManager::class,
                                    fn (MeetingType $record): array => [
                                        'ownerRecord' => $record,
                                        'pageClass' => static::class,
                                    ],
                                ),
                            ]),
                        Tab::make('Musyawarah')
                            ->id('musyawarah')
                            ->badge(fn (MeetingType $record): int => $record->meetings()->count())
                            ->schema([
                                Section::make('Rekap Kehadiran')
                                    ->description(function (MeetingType $record): string {
                                        $currentYear = (int) now('Asia/Jakarta')->year;
                                        $closedCount = $record->meetings()
                                            ->where('status', MeetingStatus::Closed)
                                            ->whereYear('starts_at', $currentYear)
                                            ->count();

                                        return "Terdapat {$closedCount} musyawarah berstatus Closed pada tahun {$currentYear} untuk {$record->name}.";
                                    })
                                    ->headerActions([
                                        Action::make('open_attendance_matrix')
                                            ->label('Buka Matriks Kehadiran')
                                            ->icon(Heroicon::OutlinedTableCells)
                                            ->color('primary')
                                            ->url(fn (MeetingType $record): string => route('reports.attendance-matrix', [
                                                'meeting_type_id' => $record->getKey(),
                                                'year' => (int) now('Asia/Jakarta')->year,
                                                'locked' => 1,
                                            ])),
                                    ]),
                                Livewire::make(
                                    MeetingsRelationManager::class,
                                    fn (MeetingType $record): array => [
                                        'ownerRecord' => $record,
                                        'pageClass' => static::class,
                                    ],
                                ),
                            ]),
                    ]),
            ]);
    }
}
