<?php

namespace App\Filament\Resources\Participants\Schemas;

use App\Enums\GroupLevel;
use App\Models\Group;
use App\Models\Position;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ParticipantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Utama')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('group_id')
                            ->label('Grup')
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
                            ->required(),
                        Select::make('position_id')
                            ->label('Dapukan')
                            ->relationship(
                                name: 'position',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query->where('is_active', true)
                            )
                            ->searchable()
                            ->preload()
                            ->live()
                            ->required()
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('Nama Dapukan')
                                    ->required()
                                    ->maxLength(100),
                                Select::make('level')
                                    ->label('Tingkat')
                                    ->options(GroupLevel::class)
                                    ->default(GroupLevel::Daerah)
                                    ->required(),
                                Toggle::make('is_active')
                                    ->label('Aktif')
                                    ->default(true),
                            ])
                            ->createOptionUsing(function (array $data, Get $get): int {
                                $data['group_id'] = $get('group_id') ?: Auth::user()?->group_id;
                                $position = Position::query()->create($data);

                                return (int) $position->getKey();
                            })
                            ->createOptionAction(fn (Action $action): Action => $action->visible(
                                fn (): bool => Auth::user()?->isAdmin() && Auth::user()?->group?->level === GroupLevel::Daerah
                            ))
                            ->helperText(function (Get $get): ?string {
                                $groupId = $get('group_id');
                                $positionId = $get('position_id');

                                if (empty($groupId) || empty($positionId)) {
                                    return null;
                                }

                                $group = Group::query()->find($groupId);
                                $position = Position::query()->find($positionId);

                                if ($group !== null && $position !== null && $group->level !== $position->level) {
                                    return 'Perhatian: tingkat dapukan berbeda dengan tingkat grup peserta.';
                                }

                                return null;
                            }),
                        TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(150),
                        TextInput::make('member_code')
                            ->label('Kode Peserta')
                            ->disabled()
                            ->dehydrated(false)
                            ->visibleOn('edit'),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->inline(false)
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }
}
