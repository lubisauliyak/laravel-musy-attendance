<?php

namespace App\Filament\Resources\Meetings\Pages;

use App\Filament\Concerns\HasResourceBreadcrumbs;
use App\Filament\Resources\Meetings\MeetingResource;
use App\Filament\Resources\MeetingTypes\MeetingTypeResource;
use App\Models\Meeting;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditMeeting extends EditRecord
{
    use HasResourceBreadcrumbs;

    protected static string $resource = MeetingResource::class;

    /**
     * @return array<class-string>
     */
    public function getRelationManagers(): array
    {
        return [];
    }

    /**
     * @return array<int|string, string>
     */
    public function getBreadcrumbs(): array
    {
        /** @var Meeting $record */
        $record = $this->getRecord();
        $record->loadMissing('meetingType');

        return MeetingResource::getMeetingBreadcrumbs(record: $record, tail: 'Ubah');
    }

    protected function getHeaderActions(): array
    {
        $redirectAfterDelete = function (): string {
            /** @var Meeting $record */
            $record = $this->getRecord();
            $record->loadMissing('meetingType');

            if ($record->meetingType !== null) {
                return MeetingTypeResource::getUrl('view', ['record' => $record->meetingType, 'tab' => 'musyawarah']);
            }

            return MeetingTypeResource::getUrl('index');
        };

        return [
            ViewAction::make(),
            DeleteAction::make()->successRedirectUrl($redirectAfterDelete),
            ForceDeleteAction::make()->successRedirectUrl($redirectAfterDelete),
            RestoreAction::make(),
        ];
    }
}
