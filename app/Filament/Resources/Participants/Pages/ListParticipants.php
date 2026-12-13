<?php

namespace App\Filament\Resources\Participants\Pages;

use App\Enums\GroupLevel;
use App\Filament\Resources\Participants\ParticipantResource;
use App\Models\Participant;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListParticipants extends ListRecords
{
    protected static string $resource = ParticipantResource::class;

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua')
                ->badge(fn (): int => Participant::query()->count()),
            'daerah' => Tab::make('Daerah')
                ->badge(fn (): int => Participant::query()->whereHas('group', fn (Builder $q): Builder => $q->where('level', GroupLevel::Daerah))->count())
                ->badgeColor(GroupLevel::Daerah->getColor())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereHas('group', fn (Builder $q): Builder => $q->where('level', GroupLevel::Daerah))),
            'desa' => Tab::make('Desa')
                ->badge(fn (): int => Participant::query()->whereHas('group', fn (Builder $q): Builder => $q->where('level', GroupLevel::Desa))->count())
                ->badgeColor(GroupLevel::Desa->getColor())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereHas('group', fn (Builder $q): Builder => $q->where('level', GroupLevel::Desa))),
            'kelompok' => Tab::make('Kelompok')
                ->badge(fn (): int => Participant::query()->whereHas('group', fn (Builder $q): Builder => $q->where('level', GroupLevel::Kelompok))->count())
                ->badgeColor(GroupLevel::Kelompok->getColor())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereHas('group', fn (Builder $q): Builder => $q->where('level', GroupLevel::Kelompok))),
            'dihapus' => Tab::make('Dihapus')
                ->badge(fn (): int => Participant::onlyTrashed()->count())
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->onlyTrashed()),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
