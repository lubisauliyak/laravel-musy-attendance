<?php

namespace App\Filament\Resources\Positions\Pages;

use App\Enums\GroupLevel;
use App\Filament\Resources\Positions\PositionResource;
use App\Models\Position;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPositions extends ListRecords
{
    protected static string $resource = PositionResource::class;

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua')
                ->badge(fn (): int => Position::query()->count()),
            'daerah' => Tab::make('Daerah')
                ->badge(fn (): int => Position::query()->where('level', GroupLevel::Daerah)->count())
                ->badgeColor(GroupLevel::Daerah->getColor())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('level', GroupLevel::Daerah)),
            'desa' => Tab::make('Desa')
                ->badge(fn (): int => Position::query()->where('level', GroupLevel::Desa)->count())
                ->badgeColor(GroupLevel::Desa->getColor())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('level', GroupLevel::Desa)),
            'kelompok' => Tab::make('Kelompok')
                ->badge(fn (): int => Position::query()->where('level', GroupLevel::Kelompok)->count())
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
