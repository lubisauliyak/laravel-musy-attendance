<?php

namespace App\Filament\Resources\Positions\Pages;

use App\Filament\Concerns\HasResourceBreadcrumbs;
use App\Filament\Resources\Positions\PositionResource;
use App\Filament\Resources\Positions\RelationManagers\ParticipantsRelationManager;
use App\Models\Position;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class ViewPosition extends ViewRecord
{
    use HasResourceBreadcrumbs;

    protected static string $resource = PositionResource::class;

    /**
     * @return array<class-string>
     */
    public function getRelationManagers(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('position_tabs')
                    ->columnSpanFull()
                    ->persistTabInQueryString('tab')
                    ->tabs([
                        Tab::make('Informasi Umum')
                            ->id('informasi-umum')
                            ->schema([
                                Section::make('Informasi Utama')
                                    ->schema([
                                        TextEntry::make('name')
                                            ->label('Nama Dapukan'),
                                        TextEntry::make('sort_order')
                                            ->label('Urutan'),
                                        TextEntry::make('participants_count')
                                            ->label('Jumlah Peserta')
                                            ->state(fn (Position $record): int => $record->participants()->count()),
                                    ])
                                    ->columns(2),
                                Section::make('Status & Lingkup')
                                    ->schema([
                                        TextEntry::make('level')
                                            ->label('Tingkat')
                                            ->badge(),
                                        TextEntry::make('group.name')
                                            ->label('Grup')
                                            ->placeholder('-'),
                                        IconEntry::make('is_active')
                                            ->label('Aktif')
                                            ->boolean(),
                                        TextEntry::make('created_at')
                                            ->label('Dibuat Pada')
                                            ->dateTime('d M Y H:i', 'Asia/Jakarta'),
                                    ])
                                    ->columns(2),
                            ]),
                        Tab::make('Peserta')
                            ->id('peserta')
                            ->badge(fn (Position $record): int => $record->participants()->count())
                            ->schema([
                                Livewire::make(
                                    ParticipantsRelationManager::class,
                                    fn (Position $record): array => [
                                        'ownerRecord' => $record,
                                        'pageClass' => static::class,
                                    ],
                                ),
                            ]),
                    ]),
            ]);
    }
}
