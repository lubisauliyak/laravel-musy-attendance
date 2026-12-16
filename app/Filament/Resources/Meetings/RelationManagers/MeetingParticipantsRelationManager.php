<?php

namespace App\Filament\Resources\Meetings\RelationManagers;

use App\Enums\AttendanceStatus;
use App\Enums\MeetingStatus;
use App\Models\Meeting;
use App\Models\MeetingParticipant;
use App\Models\User;
use App\Services\AttendanceService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class MeetingParticipantsRelationManager extends RelationManager
{
    protected static string $relationship = 'meetingParticipants';

    protected static ?string $title = 'Peserta & Status Kehadiran';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->meetingParticipants()->count();
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('attendance'))
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('position_name')
                    ->label('Dapukan')
                    ->sortable(),
                TextColumn::make('group_name')
                    ->label('Grup')
                    ->sortable(),
                TextColumn::make('attendance.status')
                    ->label('Status')
                    ->state(function (MeetingParticipant $record): string {
                        if ($record->attendance !== null) {
                            return $record->attendance->status->label();
                        }

                        /** @var Meeting $meeting */
                        $meeting = $this->getOwnerRecord();

                        return $meeting->status === MeetingStatus::Closed ? 'Tidak hadir' : 'Belum tercatat';
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Hadir' => 'success',
                        'Izin' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('attendance.represented_by')
                    ->label('Catatan Utusan')
                    ->state(fn (MeetingParticipant $record): ?string => $record->attendance?->delegateLabel())
                    ->placeholder('-'),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('correct')
                        ->label('Koreksi status')
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->visible(function (): bool {
                            /** @var Meeting $meeting */
                            $meeting = $this->getOwnerRecord();

                            return $meeting->status === MeetingStatus::Closed;
                        })
                        ->fillForm(fn (MeetingParticipant $record): array => [
                            'status' => $record->attendance?->status?->value ?? AttendanceStatus::Present->value,
                            'represented_by' => $record->attendance?->represented_by,
                            'represented_participant_id' => $record->attendance?->represented_participant_id,
                        ])
                        ->schema([
                            Select::make('status')
                                ->label('Status Baru')
                                ->options(AttendanceStatus::class)
                                ->required(),
                            Select::make('represented_participant_id')
                                ->label('Diwakili oleh (Peserta Terdaftar)')
                                ->options(fn (MeetingParticipant $record): array => MeetingParticipant::query()
                                    ->where('meeting_id', $record->meeting_id)
                                    ->where('id', '!=', $record->getKey())
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all())
                                ->searchable()
                                ->nullable(),
                            Select::make('represented_participant_id')
                                ->label('Diwakili oleh (Peserta Terdaftar)')
                                ->options(fn (MeetingParticipant $record): array => MeetingParticipant::query()
                                    ->where('meeting_id', $record->meeting_id)
                                    ->where('id', '!=', $record->getKey())
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all())
                                ->searchable()
                                ->nullable(),
                            TextInput::make('represented_by')
                                ->label('Catatan Utusan (Opsional)')
                                ->maxLength(255),
                            Textarea::make('reason')
                                ->label('Alasan Koreksi')
                                ->required()
                                ->rows(3),
                        ])
                        ->requiresConfirmation()
                        ->modalHeading('Koreksi Status Kehadiran')
                        ->modalSubmitActionLabel('Simpan Koreksi')
                        ->action(function (MeetingParticipant $record, array $data, AttendanceService $service): void {
                            /** @var Meeting $meeting */
                            $meeting = $this->getOwnerRecord();
                            /** @var User $actor */
                            $actor = Auth::user();

                            $service->correctAfterClosed(
                                meeting: $meeting,
                                snapshot: $record,
                                actor: $actor,
                                newStatus: AttendanceStatus::from((string) $data['status']),
                                reason: (string) $data['reason'],
                                representedBy: $data['represented_by'] ?? null,
                                representedParticipantId: isset($data['represented_participant_id']) ? (int) $data['represented_participant_id'] : null,
                            );

                            Notification::make()
                                ->success()
                                ->title('Status kehadiran dikoreksi')
                                ->send();
                        }),
                ]),
            ]);
    }
}
