<?php

namespace App\Filament\Resources\MeetingTypes\Pages;

use App\Filament\Resources\MeetingTypes\MeetingTypeResource;
use App\Models\MeetingType;
use App\Models\Participant;
use App\Models\User;
use App\Services\MeetingTypeService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class ManageMeetingTypeParticipants extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = MeetingTypeResource::class;

    protected static ?string $title = 'Pilih Peserta Jenis Musy';

    public function getSubheading(): string
    {
        /** @var MeetingType $record */
        $record = $this->getRecord();

        return "Jenis Musy: {$record->name} — Centang baris untuk pilih halaman ini, atau klik Pilih semua hasil filter.";
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                EmbeddedTable::make(),
            ]);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function table(Table $table): Table
    {
        /** @var MeetingType $meetingType */
        $meetingType = $this->getRecord();
        $existingIds = $meetingType->participants()->pluck('participants.id')->all();

        return $table
            ->query(Participant::query()->with(['group', 'position']))
            ->columns([
                TextColumn::make('member_code')
                    ->label('Kode')
                    ->searchable(),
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
                TextColumn::make('in_meeting_type')
                    ->label('Status')
                    ->state(static fn (Participant $record): string => in_array((int) $record->getKey(), $existingIds, true) ? 'Terdaftar' : 'Belum')
                    ->badge()
                    ->color(static fn (string $state): string => $state === 'Terdaftar' ? 'success' : 'gray'),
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
            ->headerActions([
                Action::make('select_all_filtered')
                    ->label(fn (): string => 'Pilih semua hasil filter ('.$this->getFilteredTableQuery()->count().' peserta)')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Simpan Semua Hasil Filter')
                    ->modalDescription(function (MeetingTypeService $service): string {
                        $ids = $this->getFilteredTableQuery()->pluck('id')->all();
                        /** @var MeetingType $record */
                        $record = $this->getRecord();

                        return $this->formatSummaryText($service->buildSelectionSummary($record, $ids));
                    })
                    ->modalSubmitActionLabel('Yakin, simpan')
                    ->action(function (MeetingTypeService $service): void {
                        /** @var User $actor */
                        $actor = Auth::user();
                        /** @var MeetingType $record */
                        $record = $this->getRecord();
                        $ids = $this->getFilteredTableQuery()->pluck('id')->all();

                        $summary = $service->attachParticipants($record, $ids, $actor);

                        Notification::make()
                            ->success()
                            ->title('Peserta berhasil ditambahkan')
                            ->body("Total diproses: {$summary['total_selected']} peserta (nonaktif: {$summary['inactive_excluded_count']}).")
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkAction::make('save_selected_page')
                    ->label('Simpan peserta terpilih')
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Simpan Peserta Terpilih')
                    ->modalDescription(function (Collection $records, MeetingTypeService $service): string {
                        /** @var MeetingType $record */
                        $record = $this->getRecord();
                        $ids = $records->pluck('id')->all();

                        return $this->formatSummaryText($service->buildSelectionSummary($record, $ids));
                    })
                    ->modalSubmitActionLabel('Yakin, simpan')
                    ->action(function (Collection $records, MeetingTypeService $service): void {
                        /** @var User $actor */
                        $actor = Auth::user();
                        /** @var MeetingType $record */
                        $record = $this->getRecord();
                        $ids = $records->pluck('id')->all();

                        $summary = $service->attachParticipants($record, $ids, $actor);

                        Notification::make()
                            ->success()
                            ->title('Peserta berhasil ditambahkan')
                            ->body("Total diproses: {$summary['total_selected']} peserta (nonaktif: {$summary['inactive_excluded_count']}).")
                            ->send();
                    }),
            ]);
    }

    /**
     * @param  array{
     *     total_selected: int,
     *     active_count: int,
     *     inactive_excluded_count: int,
     *     by_group: array<string, int>,
     *     by_position: array<string, int>
     * }  $summary
     */
    private function formatSummaryText(array $summary): string
    {
        $lines = [
            "Total dipilih: {$summary['total_selected']} peserta",
            "Peserta aktif: {$summary['active_count']} | Nonaktif (dikecualikan saat publish): {$summary['inactive_excluded_count']}",
        ];

        if ($summary['by_group'] !== []) {
            $groupText = collect($summary['by_group'])
                ->map(static fn (int $count, string $name): string => "{$name}: {$count}")
                ->implode(', ');
            $lines[] = "Per grup: {$groupText}";
        }

        if ($summary['by_position'] !== []) {
            $positionText = collect($summary['by_position'])
                ->map(static fn (int $count, string $name): string => "{$name}: {$count}")
                ->implode(', ');
            $lines[] = "Per dapukan: {$positionText}";
        }

        return implode("\n", $lines);
    }
}
