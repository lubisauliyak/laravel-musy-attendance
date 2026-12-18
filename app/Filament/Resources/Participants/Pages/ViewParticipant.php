<?php

namespace App\Filament\Resources\Participants\Pages;

use App\Filament\Concerns\HasResourceBreadcrumbs;
use App\Filament\Resources\Participants\ParticipantResource;
use App\Models\Participant;
use App\Services\AttendanceReportService;
use App\Services\QrCardService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ViewParticipant extends ViewRecord
{
    use HasResourceBreadcrumbs;

    protected static string $resource = ParticipantResource::class;

    /**
     * @var array<string, mixed>|null
     */
    protected ?array $cachedParticipantSummary = null;

    /**
     * @return array<string, mixed>
     */
    protected function getSummary(Participant $record): array
    {
        return $this->cachedParticipantSummary ??= app(AttendanceReportService::class)->getParticipantSummary($record);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('participant_tabs')
                    ->columnSpanFull()
                    ->persistTabInQueryString('tab')
                    ->tabs([
                        Tab::make('Informasi Umum')
                            ->id('informasi-umum')
                            ->schema([
                                Section::make('Informasi Utama')
                                    ->schema([
                                        TextEntry::make('member_code')
                                            ->label('Kode Peserta')
                                            ->copyable(),
                                        TextEntry::make('name')
                                            ->label('Nama'),
                                    ])
                                    ->columns(2),
                                Section::make('Status & Lingkup')
                                    ->schema([
                                        TextEntry::make('group.name')
                                            ->label('Grup')
                                            ->placeholder('-'),
                                        TextEntry::make('position.name')
                                            ->label('Dapukan')
                                            ->placeholder('-'),
                                        IconEntry::make('is_active')
                                            ->label('Aktif')
                                            ->boolean(),
                                        TextEntry::make('created_at')
                                            ->label('Dibuat Pada')
                                            ->dateTime('d M Y H:i', 'Asia/Jakarta'),
                                        TextEntry::make('deleted_at')
                                            ->label('Dihapus Pada')
                                            ->dateTime('d M Y H:i', 'Asia/Jakarta')
                                            ->placeholder('-')
                                            ->visible(fn (Participant $record): bool => $record->trashed()),
                                    ])
                                    ->columns(2),
                            ]),
                        Tab::make('Kehadiran Musyawarah')
                            ->id('kehadiran-musyawarah')
                            ->schema([
                                Section::make('Ringkasan Kehadiran')
                                    ->schema([
                                        TextEntry::make('attendance_percentage')
                                            ->label('Persentase Kehadiran')
                                            ->state(fn (Participant $record): string => $this->getSummary($record)['percentage'].'%')
                                            ->badge()
                                            ->color('primary'),
                                        TextEntry::make('attendance_daerah')
                                            ->label('Kehadiran Daerah')
                                            ->state(function (Participant $record): string {
                                                $s = $this->getSummary($record);

                                                return "{$s['daerah_hadir']} / {$s['daerah_total']}";
                                            }),
                                        TextEntry::make('attendance_desa')
                                            ->label('Kehadiran Desa')
                                            ->state(function (Participant $record): string {
                                                $s = $this->getSummary($record);

                                                return "{$s['desa_hadir']} / {$s['desa_total']}";
                                            }),
                                        TextEntry::make('attendance_izin_th')
                                            ->label('Izin / Tidak Hadir')
                                            ->state(function (Participant $record): string {
                                                $s = $this->getSummary($record);

                                                return "{$s['izin']} Izin / {$s['tidak_hadir']} Tidak Hadir";
                                            }),
                                    ])
                                    ->columns(4),
                                Section::make('Riwayat Pertemuan (Closed)')
                                    ->schema([
                                        RepeatableEntry::make('attendance_history')
                                            ->label('')
                                            ->state(fn (Participant $record): array => $this->getSummary($record)['history'])
                                            ->schema([
                                                TextEntry::make('meeting_title')
                                                    ->label('Pertemuan'),
                                                TextEntry::make('meeting_type')
                                                    ->label('Jenis Musy'),
                                                TextEntry::make('level')
                                                    ->label('Tingkat'),
                                                TextEntry::make('starts_at')
                                                    ->label('Tanggal'),
                                                TextEntry::make('status')
                                                    ->label('Status')
                                                    ->badge()
                                                    ->color(fn (string $state): string => match ($state) {
                                                        'Hadir' => 'success',
                                                        'Izin' => 'warning',
                                                        default => 'danger',
                                                    }),
                                                TextEntry::make('represented_by')
                                                    ->label('Utusan')
                                                    ->placeholder('-'),
                                            ])
                                            ->columns(6)
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_qr')
                ->label('Unduh QR Code')
                ->tooltip('Unduh QR Code')
                ->iconButton()
                ->icon(Heroicon::OutlinedQrCode)
                ->color('gray')
                ->action(function (Participant $record, QrCardService $qrCardService): StreamedResponse {
                    $record->loadMissing(['group', 'position']);
                    $png = $qrCardService->generatePng($record);
                    $filename = $qrCardService->buildFilename($record);

                    return response()->streamDownload(
                        static function () use ($png): void {
                            echo $png;
                        },
                        $filename,
                        ['Content-Type' => 'image/png']
                    );
                }),
            EditAction::make(),
        ];
    }
}
