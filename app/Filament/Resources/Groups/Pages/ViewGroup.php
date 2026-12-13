<?php

namespace App\Filament\Resources\Groups\Pages;

use App\Enums\GroupLevel;
use App\Filament\Concerns\HasResourceBreadcrumbs;
use App\Filament\Resources\Groups\GroupResource;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ViewGroup extends ViewRecord
{
    use HasResourceBreadcrumbs;

    protected static string $resource = GroupResource::class;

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
                            ->label('Nama Grup'),
                        TextEntry::make('level')
                            ->label('Tingkat')
                            ->badge()
                            ->formatStateUsing(fn (GroupLevel $state): string => ucfirst($state->value)),
                        TextEntry::make('parent.name')
                            ->label('Induk')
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
