<?php

namespace App\Filament\Resources\Meetings\Pages;

use App\Enums\MeetingStatus;
use App\Enums\UserRole;
use App\Filament\Concerns\HasResourceBreadcrumbs;
use App\Filament\Resources\Meetings\MeetingResource;
use App\Filament\Resources\Meetings\RelationManagers\AuditLogsRelationManager;
use App\Filament\Resources\Meetings\RelationManagers\MeetingParticipantsRelationManager;
use App\Models\Meeting;
use App\Models\MeetingAttachment;
use App\Models\ScannerSession;
use App\Models\User;
use App\Services\MeetingAttachmentService;
use App\Services\MeetingService;
use App\Services\ReportExportService;
use App\Services\ScannerSessionService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;

class ViewMeeting extends ViewRecord
{
    use HasResourceBreadcrumbs;

    protected static string $resource = MeetingResource::class;

    protected function resolveRecord(int|string $key): Model
    {
        return parent::resolveRecord($key)->loadMissing(['attachments.uploader', 'meetingType']);
    }

    /**
     * @return array<int|string, string>
     */
    public function getBreadcrumbs(): array
    {
        /** @var Meeting $record */
        $record = $this->getRecord();

        return MeetingResource::getMeetingBreadcrumbs(record: $record);
    }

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
                Tabs::make('meeting_tabs')
                    ->columnSpanFull()
                    ->persistTabInQueryString('tab')
                    ->tabs([
                        Tab::make('Informasi Umum')
                            ->id('informasi-umum')
                            ->schema([
                                Section::make('Informasi Utama')
                                    ->columnSpanFull()
                                    ->headerActions([
                                        EditAction::make(),
                                    ])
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
                                    ->headerActions([
                                        Action::make('copy_agendas')
                                            ->label('Salin Agenda')
                                            ->tooltip('Salin Agenda')
                                            ->iconButton()
                                            ->icon(Heroicon::OutlinedClipboardDocument)
                                            ->color('gray')
                                            ->visible(fn (Meeting $record): bool => $record->agendas()->exists())
                                            ->alpineClickHandler(function (Meeting $record): string {
                                                $lines = $record->agendas()
                                                    ->orderBy('sort_order')
                                                    ->get(['title', 'description'])
                                                    ->values()
                                                    ->map(static function ($agenda, int $index): string {
                                                        $no = $index + 1;
                                                        $line = "{$no}. {$agenda->title}";
                                                        if (filled($agenda->description)) {
                                                            $line .= "\n   {$agenda->description}";
                                                        }

                                                        return $line;
                                                    })
                                                    ->implode("\n");

                                                return 'window.navigator.clipboard.writeText('.Js::from($lines).'); $tooltip("Disalin", { theme: $store.theme, timeout: 2000 })';
                                            }),
                                        Action::make('edit_agendas')
                                            ->label('Ubah')
                                            ->icon(Heroicon::OutlinedPencilSquare)
                                            ->visible(fn (Meeting $record): bool => $record->status !== MeetingStatus::Closed)
                                            ->fillForm(fn (Meeting $record): array => [
                                                'agendas' => $record->agendas()
                                                    ->orderBy('sort_order')
                                                    ->get(['title', 'description'])
                                                    ->map(static fn ($agenda): array => [
                                                        'title' => $agenda->title,
                                                        'description' => $agenda->description,
                                                    ])
                                                    ->all(),
                                            ])
                                            ->form([
                                                Repeater::make('agendas')
                                                    ->label('Agenda Pertemuan')
                                                    ->schema([
                                                        TextInput::make('title')
                                                            ->label('Judul Agenda')
                                                            ->required()
                                                            ->maxLength(200),
                                                        Textarea::make('description')
                                                            ->label('Keterangan')
                                                            ->rows(2),
                                                    ])
                                                    ->columnSpanFull(),
                                            ])
                                            ->action(function (Meeting $record, array $data): void {
                                                $record->agendas()->delete();
                                                foreach (array_values($data['agendas'] ?? []) as $index => $item) {
                                                    $record->agendas()->create([
                                                        'title' => (string) $item['title'],
                                                        'description' => $item['description'] ?? null,
                                                        'sort_order' => $index + 1,
                                                    ]);
                                                }

                                                Notification::make()
                                                    ->success()
                                                    ->title('Agenda berhasil diperbarui.')
                                                    ->send();
                                            }),
                                    ])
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
                                    ->headerActions([
                                        Action::make('copy_minutes')
                                            ->label('Salin Notulensi')
                                            ->tooltip('Salin Notulensi')
                                            ->iconButton()
                                            ->icon(Heroicon::OutlinedClipboardDocument)
                                            ->color('gray')
                                            ->visible(fn (Meeting $record): bool => filled($record->minutes))
                                            ->alpineClickHandler(fn (Meeting $record): string => 'window.navigator.clipboard.writeText('.Js::from((string) $record->minutes).'); $tooltip("Disalin", { theme: $store.theme, timeout: 2000 })'),
                                        Action::make('edit_minutes')
                                            ->label('Ubah')
                                            ->icon(Heroicon::OutlinedPencilSquare)
                                            ->fillForm(fn (Meeting $record): array => [
                                                'minutes' => $record->minutes,
                                            ])
                                            ->form([
                                                Textarea::make('minutes')
                                                    ->label('Notulensi (Teks Polos)')
                                                    ->rows(6)
                                                    ->columnSpanFull(),
                                            ])
                                            ->action(function (Meeting $record, array $data): void {
                                                $record->update([
                                                    'minutes' => $data['minutes'] ?? null,
                                                ]);

                                                Notification::make()
                                                    ->success()
                                                    ->title('Notulensi berhasil diperbarui.')
                                                    ->send();
                                            }),
                                    ])
                                    ->schema([
                                        TextEntry::make('minutes')
                                            ->label('Notulensi')
                                            ->placeholder('Belum ada notulensi.')
                                            ->formatStateUsing(static fn (?string $state): HtmlString => new HtmlString(nl2br(e((string) $state))))
                                            ->columnSpanFull(),
                                    ]),
                                Section::make('Lampiran Notulensi')
                                    ->columnSpanFull()
                                    ->headerActions([
                                        Action::make('upload_attachment')
                                            ->label('Unggah Lampiran')
                                            ->icon(Heroicon::OutlinedPaperClip)
                                            ->form([
                                                FileUpload::make('file')
                                                    ->label('File Lampiran (Maks 3 MB)')
                                                    ->storeFiles(false)
                                                    ->required(),
                                            ])
                                            ->action(function (Meeting $record, array $data, MeetingAttachmentService $service): void {
                                                /** @var User $actor */
                                                $actor = Auth::user();
                                                $service->upload($record, $data['file'], $actor);

                                                Notification::make()
                                                    ->success()
                                                    ->title('Lampiran berhasil diunggah.')
                                                    ->send();
                                            }),
                                    ])
                                    ->schema([
                                        RepeatableEntry::make('attachments')
                                            ->label('')
                                            ->schema([
                                                TextEntry::make('original_name')
                                                    ->label('Nama File'),
                                                TextEntry::make('size_bytes')
                                                    ->label('Ukuran')
                                                    ->formatStateUsing(fn (int $state): string => number_format($state / 1024, 1).' KB'),
                                                TextEntry::make('uploader.name')
                                                    ->label('Diunggah Oleh')
                                                    ->placeholder('-'),
                                                TextEntry::make('uid')
                                                    ->label('Aksi')
                                                    ->formatStateUsing(fn (): string => 'Unduh')
                                                    ->url(fn (MeetingAttachment $record): string => route('attachments.download', ['attachment' => $record]), shouldOpenInNewTab: true)
                                                    ->badge()
                                                    ->color('primary')
                                                    ->suffixAction(
                                                        Action::make('delete_attachment')
                                                            ->label('Hapus')
                                                            ->icon(Heroicon::OutlinedTrash)
                                                            ->color('danger')
                                                            ->requiresConfirmation()
                                                            ->action(function (MeetingAttachment $record, MeetingAttachmentService $service): void {
                                                                /** @var User $actor */
                                                                $actor = Auth::user();
                                                                $service->delete($record, $actor);

                                                                Notification::make()
                                                                    ->success()
                                                                    ->title('Lampiran dihapus.')
                                                                    ->send();
                                                            })
                                                    ),
                                            ])
                                            ->columns(4)
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                        Tab::make('Kehadiran Peserta')
                            ->id('kehadiran-peserta')
                            ->badge(fn (Meeting $record): int => $record->meetingParticipants()->count())
                            ->schema([
                                Livewire::make(
                                    MeetingParticipantsRelationManager::class,
                                    fn (Meeting $record): array => [
                                        'ownerRecord' => $record,
                                        'pageClass' => static::class,
                                    ],
                                ),
                            ]),
                        Tab::make('Log')
                            ->id('log')
                            ->badge(fn (Meeting $record): int => $record->auditLogs()->count())
                            ->schema([
                                Livewire::make(
                                    AuditLogsRelationManager::class,
                                    fn (Meeting $record): array => [
                                        'ownerRecord' => $record,
                                        'pageClass' => static::class,
                                    ],
                                ),
                            ]),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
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
                Action::make('export_attendance_excel')
                    ->label('Unduh Daftar Hadir (Excel)')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->visible(fn (Meeting $record): bool => in_array($record->status, [MeetingStatus::Published, MeetingStatus::Closed], true))
                    ->action(fn (Meeting $record, ReportExportService $exportService) => $exportService->exportMeetingAttendanceExcel($record)),
                Action::make('create_scanner_link')
                    ->label('Buat QR Auth Link Scanner')
                    ->icon(Heroicon::OutlinedLink)
                    ->visible(fn (Meeting $record): bool => $record->status === MeetingStatus::Published)
                    ->form(fn (Meeting $record): array => [
                        Select::make('user_id')
                            ->label('Petugas Scanner')
                            ->options(
                                User::query()
                                    ->where('group_id', $record->group_id)
                                    ->where('role', UserRole::Scanner)
                                    ->where('is_active', true)
                                    ->pluck('name', 'id')
                                    ->all()
                            )
                            ->required(),
                    ])
                    ->action(function (Meeting $record, array $data, ScannerSessionService $service): void {
                        $scanner = User::query()->findOrFail($data['user_id']);
                        $created = $service->create($record, $scanner);

                        Notification::make()
                            ->success()
                            ->title('QR Auth Link Scanner Dibuat')
                            ->body('Salin tautan sekali klaim: '.$created['claim_url'])
                            ->persistent()
                            ->send();
                    }),
                Action::make('revoke_scanner_sessions')
                    ->label('Cabut Semua Sesi Scanner')
                    ->icon(Heroicon::OutlinedShieldExclamation)
                    ->color('danger')
                    ->visible(fn (Meeting $record): bool => $record->scannerSessions()->where('mode', '!=', 'revoked')->exists())
                    ->requiresConfirmation()
                    ->action(function (Meeting $record, ScannerSessionService $service): void {
                        /** @var User $actor */
                        $actor = Auth::user();
                        $record->scannerSessions()
                            ->where('mode', '!=', 'revoked')
                            ->get()
                            ->each(fn (ScannerSession $session) => $service->revoke($session, $actor));

                        Notification::make()
                            ->warning()
                            ->title('Semua sesi scanner dicabut (graceful revoke).')
                            ->send();
                    }),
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
            ]),
        ];
    }
}
