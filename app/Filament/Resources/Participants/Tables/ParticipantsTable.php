<?php

namespace App\Filament\Resources\Participants\Tables;

use App\Models\Participant;
use App\Services\QrCardService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ParticipantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                return $query
                    ->select('participants.*')
                    ->leftJoin('groups as pg_group', 'pg_group.id', '=', 'participants.group_id')
                    ->leftJoin('groups as pg_parent', 'pg_parent.id', '=', 'pg_group.parent_id')
                    ->leftJoin('positions as pg_pos', 'pg_pos.id', '=', 'participants.position_id')
                    ->orderByRaw('COALESCE(pg_parent.name, pg_group.name) asc')
                    ->orderBy('pg_group.name')
                    ->orderByRaw('COALESCE(pg_pos.sort_order, 9999) asc')
                    ->orderBy('participants.name');
            })
            ->columns([
                TextColumn::make('member_code')
                    ->label('Kode')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('group.name')
                    ->label('Grup')
                    ->sortable(),
                TextColumn::make('position.name')
                    ->label('Dapukan')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('group_id')
                    ->label('Grup')
                    ->relationship('group', 'name'),
                SelectFilter::make('position_id')
                    ->label('Dapukan')
                    ->relationship('position', 'name'),
                TernaryFilter::make('is_active')
                    ->label('Status Aktif'),
            ])
            ->recordActions([
                self::recordActionGroup(),
            ])
            ->toolbarActions([
                self::bulkActionGroup(),
            ]);
    }

    public static function recordActionGroup(): ActionGroup
    {
        return ActionGroup::make([
            ViewAction::make(),
            Action::make('download_qr')
                ->label('Unduh QR')
                ->icon(Heroicon::OutlinedQrCode)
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
            DeleteAction::make(),
            RestoreAction::make(),
        ]);
    }

    public static function bulkActionGroup(): BulkActionGroup
    {
        return BulkActionGroup::make([
            BulkAction::make('download_qr_bulk')
                ->label('Unduh QR terpilih')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->action(function (Collection $records, QrCardService $qrCardService): ?BinaryFileResponse {
                    if ($records->count() > QrCardService::DEFAULT_BATCH_SIZE) {
                        Notification::make()
                            ->warning()
                            ->title('Terlalu banyak peserta dipilih')
                            ->body('Maksimal '.QrCardService::DEFAULT_BATCH_SIZE.' peserta per unduhan ZIP agar aman di server.')
                            ->send();

                        return null;
                    }

                    $batch = $qrCardService->createZipBatch($records);

                    if ($batch['conflicts'] !== []) {
                        $summary = collect($batch['conflicts'])
                            ->map(static fn (array $item): string => "{$item['original_name']} -> {$item['resolved_name']}")
                            ->implode(', ');

                        Notification::make()
                            ->warning()
                            ->title('Ada nama file QR yang bentrok')
                            ->body("Penamaan otomatis disesuaikan: {$summary}")
                            ->send();
                    }

                    return response()->download($batch['path'], $batch['filename'])->deleteFileAfterSend(true);
                }),
            DeleteBulkAction::make(),
            RestoreBulkAction::make(),
        ]);
    }
}
