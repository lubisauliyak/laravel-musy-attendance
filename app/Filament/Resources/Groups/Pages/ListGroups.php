<?php

namespace App\Filament\Resources\Groups\Pages;

use App\Enums\GroupLevel;
use App\Filament\Resources\Groups\GroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListGroups extends ListRecords
{
    protected static string $resource = GroupResource::class;

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua')
                ->badge(fn (): int => GroupResource::getEloquentQuery()->count()),
            'daerah' => Tab::make('Daerah')
                ->badge(fn (): int => GroupResource::getEloquentQuery()->where('level', GroupLevel::Daerah)->count())
                ->badgeColor(GroupLevel::Daerah->getColor())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('level', GroupLevel::Daerah)),
            'desa' => Tab::make('Desa')
                ->badge(fn (): int => GroupResource::getEloquentQuery()->where('level', GroupLevel::Desa)->count())
                ->badgeColor(GroupLevel::Desa->getColor())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('level', GroupLevel::Desa)),
            'kelompok' => Tab::make('Kelompok')
                ->badge(fn (): int => GroupResource::getEloquentQuery()->where('level', GroupLevel::Kelompok)->count())
                ->badgeColor(GroupLevel::Kelompok->getColor())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('level', GroupLevel::Kelompok)),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
