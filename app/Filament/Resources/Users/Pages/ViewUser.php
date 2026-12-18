<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Concerns\HasResourceBreadcrumbs;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ViewUser extends ViewRecord
{
    use HasResourceBreadcrumbs;

    protected static string $resource = UserResource::class;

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
                            ->label('Nama'),
                        TextEntry::make('email')
                            ->label('Email'),
                        TextEntry::make('group.name')
                            ->label('Grup')
                            ->placeholder('-'),
                        TextEntry::make('role')
                            ->label('Peran')
                            ->badge(),
                    ])
                    ->columns(2),
                Section::make('Status & Lingkup')
                    ->schema([
                        IconEntry::make('is_active')
                            ->label('Aktif')
                            ->boolean(),
                        TextEntry::make('created_at')
                            ->label('Dibuat Pada')
                            ->dateTime('d M Y H:i', 'Asia/Jakarta'),
                    ])
                    ->columns(2),
            ]);
    }
}
