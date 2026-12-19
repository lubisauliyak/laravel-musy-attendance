<?php

namespace App\Filament\Resources\MeetingTypes\RelationManagers;

use App\Filament\Resources\MeetingTypes\MeetingTypeResource;
use App\Models\Group;
use App\Models\MeetingType;
use App\Models\Participant;
use App\Models\Position;
use App\Models\User;
use App\Services\MeetingTypeService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ParticipantsRelationManager extends RelationManager
{
    protected static string $relationship = 'participants';

    protected static ?string $title = 'Peserta';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->participants()->count();
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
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
            ])
            ->headerActions([
                Action::make('manage_participants')
                    ->label('Pilih Peserta')
                    ->icon(Heroicon::OutlinedUsers)
                    ->modalHeading('Pilih Peserta Musyawarah')
                    ->modalSubmitActionLabel('Simpan Peserta')
                    ->schema([
                        Select::make('filter_group_id')
                            ->label('Filter Grup')
                            ->options(fn (): array => Group::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->default(fn (): ?int => $this->getOwnerRecord()->group_id)
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn (Set $set): mixed => $set('participant_ids', [])),
                        Select::make('filter_position_id')
                            ->label('Filter Dapukan')
                            ->options(fn (): array => Position::query()->orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn (Set $set): mixed => $set('participant_ids', [])),
                        CheckboxList::make('participant_ids')
                            ->label('Daftar Peserta Aktif')
                            ->options(function (Get $get): array {
                                /** @var MeetingType $record */
                                $record = $this->getOwnerRecord();
                                $existingIds = $record->participants()->pluck('participants.id')->all();

                                return Participant::query()
                                    ->where('is_active', true)
                                    ->whereNotIn('id', $existingIds)
                                    ->when($get('filter_group_id'), fn ($q, $groupId) => $q->where('group_id', $groupId))
                                    ->when($get('filter_position_id'), fn ($q, $positionId) => $q->where('position_id', $positionId))
                                    ->with(['group', 'position'])
                                    ->orderBy('name')
                                    ->get()
                                    ->mapWithKeys(fn (Participant $participant): array => [
                                        $participant->getKey() => "{$participant->name} ({$participant->group?->name} - {$participant->position?->name})",
                                    ])
                                    ->all();
                            })
                            ->searchable()
                            ->bulkToggleable()
                            ->columns(1)
                            ->required(),
                    ])
                    ->action(function (array $data, MeetingTypeService $service): void {
                        /** @var User $actor */
                        $actor = Auth::user();
                        /** @var MeetingType $record */
                        $record = $this->getOwnerRecord();
                        $ids = array_map('intval', $data['participant_ids'] ?? []);

                        $summary = $service->attachParticipants($record, $ids, $actor);

                        Notification::make()
                            ->success()
                            ->title('Peserta berhasil ditambahkan')
                            ->body("Total diproses: {$summary['total_selected']} peserta (nonaktif: {$summary['inactive_excluded_count']}).")
                            ->send();

                        $this->redirect(MeetingTypeResource::getUrl('view', [
                            'record' => $record,
                            'tab' => 'peserta',
                        ]), navigate: true);
                    }),
            ])
            ->recordActions([
                DetachAction::make()
                    ->label('Keluarkan'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make()
                        ->label('Keluarkan terpilih'),
                ]),
            ]);
    }
}
