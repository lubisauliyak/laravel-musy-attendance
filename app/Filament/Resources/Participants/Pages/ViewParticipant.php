<?php

namespace App\Filament\Resources\Participants\Pages;

use App\Filament\Concerns\HasResourceBreadcrumbs;
use App\Filament\Resources\Participants\ParticipantResource;
use App\Models\Participant;
use App\Services\QrCardService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ViewParticipant extends ViewRecord
{
    use HasResourceBreadcrumbs;

    protected static string $resource = ParticipantResource::class;

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Peserta')
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('member_code')
                            ->label('Kode Peserta')
                            ->copyable(),
                        TextEntry::make('name')
                            ->label('Nama'),
                        TextEntry::make('group.name')
                            ->label('Grup'),
                        TextEntry::make('position.name')
                            ->label('Dapukan'),
                        IconEntry::make('is_active')
                            ->label('Aktif')
                            ->boolean(),
                        TextEntry::make('deleted_at')
                            ->label('Dihapus Pada')
                            ->dateTime('d M Y H:i', 'Asia/Jakarta')
                            ->placeholder('-'),
                    ])
                    ->columns(2),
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
