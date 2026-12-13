<?php

namespace App\Filament\Resources\Groups\Pages;

use App\Filament\Concerns\HasResourceBreadcrumbs;
use App\Filament\Resources\Groups\GroupResource;
use App\Models\Group;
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

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return 'Informasi Umum';
    }

    /**
     * @return array<string, string>
     */
    protected function getRelationBreadcrumbLabels(): array
    {
        return [
            'participants' => 'Peserta',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->visible(fn (): bool => blank($this->activeRelationManager)),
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
                            ->badge(),
                        TextEntry::make('parent.name')
                            ->label('Induk')
                            ->placeholder('-'),
                        TextEntry::make('participants_count')
                            ->label('Jumlah Peserta')
                            ->state(fn (Group $record): int => $record->participants()->count()),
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
