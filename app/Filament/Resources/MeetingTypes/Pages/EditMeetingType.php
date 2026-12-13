<?php

namespace App\Filament\Resources\MeetingTypes\Pages;

use App\Filament\Concerns\HasResourceBreadcrumbs;
use App\Filament\Resources\MeetingTypes\MeetingTypeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMeetingType extends EditRecord
{
    use HasResourceBreadcrumbs;

    protected static string $resource = MeetingTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
