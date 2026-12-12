<?php

namespace App\Filament\Resources\Meetings\Schemas;

use App\Enums\MeetingStatus;
use App\Models\Meeting;
use App\Models\MeetingType;
use Filament\Forms\Components\DateTimePicker;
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
                            ->disabled(fn (?Meeting $record): bool => $record !== null && $record->status !== MeetingStatus::Draft)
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
                            ->disabled(fn (?Meeting $record): bool => $record !== null && $record->status !== MeetingStatus::Draft)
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
                            ->required()
                            ->disabled(fn (?Meeting $record): bool => $record?->status === MeetingStatus::Closed),
                        DateTimePicker::make('ends_at')
                            ->label('Waktu Selesai')
                            ->timezone('Asia/Jakarta')
                            ->disabled(fn (?Meeting $record): bool => $record?->status === MeetingStatus::Closed),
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
