<?php

namespace App\Filament\Resources\MeetingTypes\Pages;

use App\Filament\Concerns\HasResourceBreadcrumbs;
use App\Filament\Resources\MeetingTypes\MeetingTypeResource;
use App\Models\Group;
use App\Models\MeetingType;
use App\Models\Participant;
use App\Models\Position;
use App\Models\User;
use App\Services\MeetingTypeService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class ViewMeetingType extends ViewRecord
{
    use HasResourceBreadcrumbs;

    protected static string $resource = MeetingTypeResource::class;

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
            'participants' => 'Peserta Musyawarah',
            'meetings' => 'Musyawarah',
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Umum')
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('name')
                            ->label('Nama Jenis Musyawarah'),
                        TextEntry::make('group.name')
                            ->label('Grup'),
                        TextEntry::make('default_title')
                            ->label('Judul Bawaan')
                            ->placeholder('-'),
                        IconEntry::make('is_active')
                            ->label('Aktif')
                            ->boolean(),
                        TextEntry::make('participants_count')
                            ->label('Jumlah Peserta')
                            ->state(fn (MeetingType $record): int => $record->participants()->count()),
                    ])
                    ->columns(2),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->visible(fn (): bool => blank($this->activeRelationManager)),
            Action::make('manage_participants')
                ->label('Pilih Peserta')
                ->icon(Heroicon::OutlinedUsers)
                ->visible(fn (): bool => $this->activeRelationManager === 'participants')
                ->modalHeading('Pilih Peserta Musyawarah')
                ->modalSubmitActionLabel('Simpan Peserta')
                ->schema([
                    Select::make('filter_group_id')
                        ->label('Filter Grup')
                        ->options(fn (): array => Group::query()->orderBy('name')->pluck('name', 'id')->all())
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
                            $record = $this->getRecord();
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
                    $record = $this->getRecord();
                    $ids = array_map('intval', $data['participant_ids'] ?? []);

                    $summary = $service->attachParticipants($record, $ids, $actor);

                    Notification::make()
                        ->success()
                        ->title('Peserta berhasil ditambahkan')
                        ->body("Total diproses: {$summary['total_selected']} peserta (nonaktif: {$summary['inactive_excluded_count']}).")
                        ->send();

                    $this->redirect(MeetingTypeResource::getUrl('view', [
                        'record' => $record,
                        'relation' => 'participants',
                    ]), navigate: true);
                }),
        ];
    }
}
