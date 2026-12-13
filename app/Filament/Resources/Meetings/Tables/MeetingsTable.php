<?php

namespace App\Filament\Resources\Meetings\Tables;

use App\Enums\MeetingStatus;
use App\Filament\Resources\Meetings\MeetingResource;
use App\Models\Meeting;
use App\Models\User;
use App\Services\MeetingService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;

class MeetingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('group.name')
                    ->label('Grup')
                    ->sortable(),
                TextColumn::make('starts_at')
                    ->label('Waktu Mulai')
                    ->dateTime('d M Y H:i', 'Asia/Jakarta')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('meeting_participants_count')
                    ->label('Peserta')
                    ->counts('meetingParticipants')
                    ->sortable(),
            ])
            ->recordActions([
                ActionGroup::make([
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
                        ->modalHeading('Duplikat Pertemuan')
                        ->modalDescription('Judul, lokasi, Jenis Musy, dan agenda akan disalin ke draf baru. Waktu mulai wajib diisi ulang.')
                        ->action(function (Meeting $record, MeetingService $service): mixed {
                            /** @var User $actor */
                            $actor = Auth::user();
                            $cloned = $service->clone($record, $actor);

                            return redirect(MeetingResource::getUrl('edit', ['record' => $cloned]));
                        }),
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make()
                        ->using(function (Meeting $record): bool {
                            try {
                                return (bool) $record->delete();
                            } catch (QueryException) {
                                Notification::make()
                                    ->danger()
                                    ->title('Pertemuan tidak dapat dihapus')
                                    ->body('Pertemuan ini masih memiliki data peserta atau kehadiran yang terhubung.')
                                    ->send();

                                return false;
                            }
                        }),
                ]),
            ]);
    }
}
