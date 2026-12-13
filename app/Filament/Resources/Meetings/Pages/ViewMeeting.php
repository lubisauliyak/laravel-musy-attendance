<?php

namespace App\Filament\Resources\Meetings\Pages;

use App\Enums\MeetingStatus;
use App\Filament\Concerns\HasResourceBreadcrumbs;
use App\Filament\Resources\Meetings\MeetingResource;
use App\Models\Meeting;
use App\Models\User;
use App\Services\MeetingService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class ViewMeeting extends ViewRecord
{
    use HasResourceBreadcrumbs;

    protected static string $resource = MeetingResource::class;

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
            'participants' => 'Kehadiran Peserta',
            'logs' => 'Log',
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Utama')
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('title')
                            ->label('Judul Pertemuan'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge(),
                        TextEntry::make('group.name')
                            ->label('Grup Penyelenggara'),
                        TextEntry::make('location')
                            ->label('Lokasi')
                            ->placeholder('-'),
                        TextEntry::make('starts_at')
                            ->label('Waktu Mulai')
                            ->dateTime('d M Y H:i', 'Asia/Jakarta'),
                        TextEntry::make('ends_at')
                            ->label('Waktu Selesai')
                            ->dateTime('d M Y H:i', 'Asia/Jakarta')
                            ->placeholder('-'),
                        TextEntry::make('meeting_participants_count')
                            ->label('Jumlah Peserta Snapshot')
                            ->state(fn (Meeting $record): int => $record->meetingParticipants()->count()),
                    ])
                    ->columns(2),
                Section::make('Agenda')
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('agendas')
                            ->label('Agenda Pertemuan')
                            ->schema([
                                TextEntry::make('title')
                                    ->label('Judul'),
                                TextEntry::make('description')
                                    ->label('Keterangan')
                                    ->placeholder('-'),
                            ])
                            ->columnSpanFull(),
                    ]),
                Section::make('Notulensi')
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('minutes')
                            ->label('Notulensi')
                            ->placeholder('Belum ada notulensi.')
                            ->formatStateUsing(static fn (?string $state): HtmlString => new HtmlString(nl2br(e((string) $state))))
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->visible(fn (): bool => blank($this->activeRelationManager)),
            ActionGroup::make([
                Action::make('open_scanner')
                    ->label('Buka Scanner')
                    ->icon(Heroicon::OutlinedQrCode)
                    ->visible(fn (Meeting $record): bool => $record->status === MeetingStatus::Published)
                    ->url(fn (Meeting $record): string => route('scan.show', ['meeting' => $record]), shouldOpenInNewTab: true),
                Action::make('live_monitor')
                    ->label('Live Monitor')
                    ->icon(Heroicon::OutlinedTv)
                    ->visible(fn (Meeting $record): bool => $record->status === MeetingStatus::Published)
                    ->url(fn (Meeting $record): string => route('meetings.live', ['meeting' => $record]), shouldOpenInNewTab: true),
                Action::make('edit_minutes')
                    ->label('Isi / Ubah Notulensi')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->fillForm(fn (Meeting $record): array => [
                        'minutes' => $record->minutes,
                    ])
                    ->form([
                        Textarea::make('minutes')
                            ->label('Notulensi (Teks Polos)')
                            ->rows(8),
                    ])
                    ->action(function (Meeting $record, array $data): void {
                        $record->update([
                            'minutes' => $data['minutes'] ?? null,
                        ]);

                        Notification::make()
                            ->title('Notulensi berhasil disimpan.')
                            ->success()
                            ->send();
                    }),
                Action::make('publish')
                    ->label('Publikasikan')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Meeting $record): bool => $record->status === MeetingStatus::Draft)
                    ->requiresConfirmation()
                    ->modalHeading('Publikasikan Pertemuan')
                    ->modalDescription(function (Meeting $record, MeetingService $service): string {
                        $preview = $service->previewPublish($record);
                        $text = "Peserta aktif yang akan masuk snapshot: {$preview['active_count']} orang.";

                        if ($preview['excluded_inactive_count'] > 0) {
                            $text .= " Peringatan: {$preview['excluded_inactive_count']} peserta nonaktif/terhapus akan dikecualikan.";
                        }

                        return $text;
                    })
                    ->modalSubmitActionLabel('Ya, publikasikan')
                    ->action(function (Meeting $record, MeetingService $service): void {
                        /** @var User $actor */
                        $actor = Auth::user();
                        $result = $service->publish($record, $actor);

                        Notification::make()
                            ->success()
                            ->title('Pertemuan dipublikasikan')
                            ->body("Snapshot {$result['snapshot_count']} peserta berhasil dibuat.")
                            ->send();
                    }),
                Action::make('close')
                    ->label('Tutup pertemuan')
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->color('danger')
                    ->visible(fn (Meeting $record): bool => $record->status === MeetingStatus::Published)
                    ->requiresConfirmation()
                    ->modalHeading('Tutup Pertemuan')
                    ->modalDescription(function (Meeting $record, MeetingService $service): string {
                        $preview = $service->previewClose($record);

                        return "Ringkasan saat ini: Hadir {$preview['present']}, Izin {$preview['excused']}, Belum tercatat (akan menjadi Tidak hadir) {$preview['unrecorded']}. Setelah ditutup, petugas presensi terkunci.";
                    })
                    ->modalSubmitActionLabel('Ya, tutup pertemuan')
                    ->action(function (Meeting $record, MeetingService $service): void {
                        /** @var User $actor */
                        $actor = Auth::user();
                        $summary = $service->close($record, $actor);

                        Notification::make()
                            ->success()
                            ->title('Pertemuan ditutup')
                            ->body("Rekap akhir: Hadir {$summary['present']}, Izin {$summary['excused']}, Tidak hadir {$summary['absent']}.")
                            ->send();
                    }),
                Action::make('clone')
                    ->label('Duplikat')
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->requiresConfirmation()
                    ->action(function (Meeting $record, MeetingService $service): mixed {
                        /** @var User $actor */
                        $actor = Auth::user();
                        $cloned = $service->clone($record, $actor);

                        return redirect(MeetingResource::getUrl('edit', ['record' => $cloned]));
                    }),
            ])->visible(fn (): bool => blank($this->activeRelationManager)),
        ];
    }
}
