<?php

namespace App\Filament\Resources\Meetings\Schemas;

use App\Enums\MeetingStatus;
use App\Models\Meeting;
use App\Models\MeetingType;
use App\Services\MeetingService;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class MeetingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Utama')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('group_id')
                            ->label('Grup Penyelenggara')
                            ->relationship(
                                name: 'group',
                                titleAttribute: 'name',
                                modifyQueryUsing: function (Builder $query): Builder {
                                    $user = Auth::user();
                                    $ids = $user !== null && method_exists($user, 'accessibleGroupIds')
                                        ? $user->accessibleGroupIds()
                                        : [];

                                    return $query
                                        ->where('is_active', true)
                                        ->when($ids !== [], fn (Builder $q): Builder => $q->whereIn('id', $ids));
                                }
                            )
                            ->searchable()
                            ->preload()
                            ->live()
                            ->disabled(fn (?Meeting $record, mixed $livewire): bool => ($record !== null && $record->status !== MeetingStatus::Draft) || ($record === null && filled($livewire->lockedMeetingTypeUid ?? null)))
                            ->dehydrated()
                            ->required(),
                        Select::make('meeting_type_id')
                            ->label('Jenis Musy')
                            ->relationship(
                                name: 'meetingType',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query->where('is_active', true)
                            )
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                                if ($state === null || filled($get('title'))) {
                                    return;
                                }

                                $type = MeetingType::query()->find($state);
                                if ($type?->default_title !== null) {
                                    $set('title', $type->default_title);
                                }
                            })
                            ->disabled(fn (?Meeting $record, mixed $livewire): bool => ($record !== null && $record->status !== MeetingStatus::Draft) || ($record === null && filled($livewire->lockedMeetingTypeUid ?? null)))
                            ->dehydrated()
                            ->required(),
                        TextInput::make('title')
                            ->label('Judul Pertemuan')
                            ->required()
                            ->maxLength(200)
                            ->disabled(fn (?Meeting $record): bool => $record?->status === MeetingStatus::Closed),
                        TextInput::make('location')
                            ->label('Lokasi')
                            ->maxLength(200)
                            ->disabled(fn (?Meeting $record): bool => $record?->status === MeetingStatus::Closed),
                        DateTimePicker::make('starts_at')
                            ->label('Waktu Mulai')
                            ->timezone('Asia/Jakarta')
                            ->live()
                            ->required()
                            ->disabled(fn (?Meeting $record): bool => $record?->status === MeetingStatus::Closed),
                        DateTimePicker::make('ends_at')
                            ->label('Waktu Selesai')
                            ->timezone('Asia/Jakarta')
                            ->live()
                            ->disabled(fn (?Meeting $record): bool => $record?->status === MeetingStatus::Closed),
                        Placeholder::make('schedule_conflict_warning')
                            ->label('')
                            ->columnSpanFull()
                            ->visible(function (Get $get, ?Meeting $record): bool {
                                $groupId = $get('group_id');
                                $startsAt = $get('starts_at');

                                if (blank($groupId) || blank($startsAt)) {
                                    return false;
                                }

                                $start = CarbonImmutable::parse($startsAt, 'Asia/Jakarta');
                                $end = filled($get('ends_at')) ? CarbonImmutable::parse($get('ends_at'), 'Asia/Jakarta') : null;

                                return app(MeetingService::class)
                                    ->findScheduleConflicts((int) $groupId, $start, $end, $record?->id)
                                    ->isNotEmpty();
                            })
                            ->content(function (Get $get, ?Meeting $record): HtmlString {
                                $start = CarbonImmutable::parse($get('starts_at'), 'Asia/Jakarta');
                                $end = filled($get('ends_at')) ? CarbonImmutable::parse($get('ends_at'), 'Asia/Jakarta') : null;

                                $conflicts = app(MeetingService::class)
                                    ->findScheduleConflicts((int) $get('group_id'), $start, $end, $record?->id);

                                $items = $conflicts
                                    ->map(fn (Meeting $m): string => '<li>'.e($m->title).' ('.e($m->starts_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '-').')</li>')
                                    ->implode('');

                                return new HtmlString(
                                    '<div class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-800 dark:border-amber-700 dark:bg-amber-950/50 dark:text-amber-200">'
                                    .'<strong>Peringatan Bentrok Jadwal:</strong> Terdapat pertemuan lain di grup yang sama pada waktu beririsan (Anda tetap dapat menyimpan):'
                                    .'<ul class="mt-1 list-disc pl-5">'.$items.'</ul>'
                                    .'</div>'
                                );
                            }),
                    ])
                    ->columns(2),
                Section::make('Agenda')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('agendas')
                            ->label('Agenda Pertemuan')
                            ->relationship('agendas')
                            ->orderColumn('sort_order')
                            ->schema([
                                TextInput::make('title')
                                    ->label('Judul Agenda')
                                    ->required()
                                    ->maxLength(200),
                                Textarea::make('description')
                                    ->label('Keterangan')
                                    ->rows(2),
                            ])
                            ->disabled(fn (?Meeting $record): bool => $record?->status === MeetingStatus::Closed)
                            ->columnSpanFull(),
                    ]),
                Section::make('Notulensi')
                    ->columnSpanFull()
                    ->visible(fn (?Meeting $record): bool => $record !== null)
                    ->collapsible()
                    ->collapsed(fn (?Meeting $record): bool => $record === null || blank($record->minutes))
                    ->schema([
                        Textarea::make('minutes')
                            ->label('Notulensi (Teks Polos)')
                            ->rows(6)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
