<?php

namespace App\Filament\Resources\Groups\Pages;

use App\Filament\Concerns\HasResourceBreadcrumbs;
use App\Filament\Resources\Groups\GroupResource;
use App\Filament\Resources\Groups\RelationManagers\ParticipantsRelationManager;
use App\Models\Group;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Hash;

class ViewGroup extends ViewRecord
{
    use HasResourceBreadcrumbs;

    protected static string $resource = GroupResource::class;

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
                Tabs::make('group_tabs')
                    ->columnSpanFull()
                    ->persistTabInQueryString('tab')
                    ->tabs([
                        Tab::make('Informasi Umum')
                            ->schema([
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
                            ]),
                        Tab::make('Peserta')
                            ->badge(fn (Group $record): int => $record->participants()->count())
                            ->schema([
                                Livewire::make(
                                    ParticipantsRelationManager::class,
                                    fn (Group $record): array => [
                                        'ownerRecord' => $record,
                                        'pageClass' => static::class,
                                    ],
                                ),
                            ]),
                        Tab::make('Pengaturan')
                            ->schema([
                                Section::make('Pengaturan Kalender & Preview Publik')
                                    ->description('Kelola akses preview kalender tanpa login dan password untuk melihat notulensi serta mengunduh lampiran.')
                                    ->headerActions([
                                        Action::make('toggle_calendar_public')
                                            ->label(fn (Group $record): string => $record->is_calendar_public ? 'Nonaktifkan Preview' : 'Aktifkan Preview')
                                            ->color(fn (Group $record): string => $record->is_calendar_public ? 'warning' : 'success')
                                            ->icon(Heroicon::OutlinedGlobeAlt)
                                            ->action(function (Group $record): void {
                                                $record->update([
                                                    'is_calendar_public' => ! $record->is_calendar_public,
                                                ]);

                                                Notification::make()
                                                    ->success()
                                                    ->title($record->is_calendar_public ? 'Preview kalender diaktifkan.' : 'Preview kalender dinonaktifkan.')
                                                    ->send();
                                            }),
                                        Action::make('set_preview_password')
                                            ->label(fn (Group $record): string => $record->calendar_preview_password ? 'Ubah Password' : 'Atur Password')
                                            ->icon(Heroicon::OutlinedKey)
                                            ->form([
                                                TextInput::make('password')
                                                    ->label('Password Preview Lengkap')
                                                    ->password()
                                                    ->revealable()
                                                    ->required()
                                                    ->minLength(4)
                                                    ->maxLength(64),
                                            ])
                                            ->action(function (Group $record, array $data): void {
                                                $record->update([
                                                    'calendar_preview_password' => Hash::make($data['password']),
                                                ]);

                                                Notification::make()
                                                    ->success()
                                                    ->title('Password preview kalender disimpan.')
                                                    ->send();
                                            }),
                                        Action::make('clear_preview_password')
                                            ->label('Hapus Password')
                                            ->icon(Heroicon::OutlinedTrash)
                                            ->color('danger')
                                            ->visible(fn (Group $record): bool => filled($record->calendar_preview_password))
                                            ->requiresConfirmation()
                                            ->action(function (Group $record): void {
                                                $record->update([
                                                    'calendar_preview_password' => null,
                                                ]);

                                                Notification::make()
                                                    ->success()
                                                    ->title('Password preview dihapus.')
                                                    ->send();
                                            }),
                                    ])
                                    ->schema([
                                        IconEntry::make('is_calendar_public')
                                            ->label('Preview Kalender Publik')
                                            ->boolean(),
                                        TextEntry::make('password_status')
                                            ->label('Password Preview Lengkap')
                                            ->state(fn (Group $record): string => $record->calendar_preview_password ? 'Sudah diatur' : 'Belum diatur')
                                            ->badge()
                                            ->color(fn (Group $record): string => $record->calendar_preview_password ? 'success' : 'gray'),
                                        TextEntry::make('calendar_basic_url')
                                            ->label('Link Dasar (Jadwal Saja)')
                                            ->state(fn (Group $record): string => route('calendar.show', ['group' => $record]))
                                            ->copyable()
                                            ->columnSpanFull(),
                                        TextEntry::make('calendar_full_url')
                                            ->label('Link Lengkap (Dengan Akses Notulensi & Lampiran)')
                                            ->state(function (Group $record): string {
                                                $token = $record->calendarPreviewToken();
                                                if ($token === null) {
                                                    return 'Atur password terlebih dahulu untuk membuat link lengkap.';
                                                }

                                                return route('calendar.show', ['group' => $record, 'k' => $token]);
                                            })
                                            ->copyable(fn (Group $record): bool => $record->calendarPreviewToken() !== null)
                                            ->visible(fn (Group $record): bool => $record->is_calendar_public)
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),
                            ]),
                    ]),
            ]);
    }
}
