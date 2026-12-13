<?php

namespace App\Filament\Resources\Meetings\Pages;

use App\Enums\MeetingStatus;
use App\Filament\Resources\Meetings\MeetingResource;
use App\Models\Meeting;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListMeetings extends ListRecords
{
    protected static string $resource = MeetingResource::class;

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua')
                ->badge(fn (): int => Meeting::query()->count()),
            'draf' => Tab::make('Draf')
                ->badge(fn (): int => Meeting::query()->where('status', MeetingStatus::Draft)->count())
                ->badgeColor(MeetingStatus::Draft->getColor())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', MeetingStatus::Draft)),
            'publis' => Tab::make('Publis')
                ->badge(fn (): int => Meeting::query()->where('status', MeetingStatus::Published)->count())
                ->badgeColor(MeetingStatus::Published->getColor())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', MeetingStatus::Published)),
            'tutup' => Tab::make('Tutup')
                ->badge(fn (): int => Meeting::query()->where('status', MeetingStatus::Closed)->count())
                ->badgeColor(MeetingStatus::Closed->getColor())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', MeetingStatus::Closed)),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
