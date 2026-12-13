<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua')
                ->badge(fn (): int => UserResource::getEloquentQuery()->count()),
            'admin' => Tab::make('Admin')
                ->badge(fn (): int => UserResource::getEloquentQuery()->where('role', UserRole::Admin)->count())
                ->badgeColor(UserRole::Admin->getColor())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('role', UserRole::Admin)),
            'petugas' => Tab::make('Petugas')
                ->badge(fn (): int => UserResource::getEloquentQuery()->where('role', UserRole::Scanner)->count())
                ->badgeColor(UserRole::Scanner->getColor())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('role', UserRole::Scanner)),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
