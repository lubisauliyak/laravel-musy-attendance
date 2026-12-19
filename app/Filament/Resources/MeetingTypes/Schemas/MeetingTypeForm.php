<?php

namespace App\Filament\Resources\MeetingTypes\Schemas;

use App\Enums\GroupLevel;
use App\Models\Group;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class MeetingTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('group_id')
                    ->label('Grup Pemilik')
                    ->options(function (): array {
                        $user = Auth::user();
                        $ids = $user !== null && method_exists($user, 'accessibleGroupIds')
                            ? $user->accessibleGroupIds()
                            : [];

                        return Group::dropdownOptions(
                            levels: [GroupLevel::Daerah, GroupLevel::Desa],
                            onlyIds: $ids !== [] ? $ids : null,
                        );
                    })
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
                    ->label('Status Aktif')
                    ->inline(false)
                    ->default(true),
            ]);
    }
}
