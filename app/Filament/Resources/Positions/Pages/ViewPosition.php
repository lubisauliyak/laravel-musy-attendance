<?php

namespace App\Filament\Resources\Positions\Pages;

use App\Enums\GroupLevel;
use App\Filament\Concerns\HasResourceBreadcrumbs;
use App\Filament\Resources\Positions\PositionResource;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ViewPosition extends ViewRecord
{
    use HasResourceBreadcrumbs;

    protected static string $resource = PositionResource::class;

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
                Section::make('Informasi Utama')
                    ->schema([
                        TextEntry::make('name')
                            ->label('Nama Dapukan'),
                        TextEntry::make('level')
                            ->label('Tingkat')
                            ->badge()
                            ->formatStateUsing(fn (GroupLevel $state): string => ucfirst($state->value)),
                        TextEntry::make('group.name')
                            ->label('Grup')
                            ->placeholder('-'),
                    ])
                    ->columns(2),
                Section::make('Status & Lingkup')
                    ->schema([
                        IconEntry::make('is_active')
                            ->label('Aktif')
                            ->boolean(),
                        TextEntry::make('created_at')
                            ->label('Dibuat Pada')
                            ->dateTime('d M Y H:i'),
                    ])
                    ->columns(2),
            ]);
    }
}
