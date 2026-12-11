<?php

namespace App\Filament\Resources\MeetingTypes\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class MeetingTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('group_id')
                    ->label('Grup Pemilik')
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
                    ->required(),
                TextInput::make('name')
                    ->label('Nama Jenis Musy')
                    ->required()
                    ->maxLength(150),
                TextInput::make('default_title')
                    ->label('Judul Bawaan Pertemuan')
                    ->maxLength(200),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
            ]);
    }
}
