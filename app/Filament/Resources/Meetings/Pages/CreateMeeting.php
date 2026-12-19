<?php

namespace App\Filament\Resources\Meetings\Pages;

use App\Filament\Resources\Meetings\MeetingResource;
use App\Models\MeetingType;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateMeeting extends CreateRecord
{
    protected static string $resource = MeetingResource::class;

    public ?string $lockedMeetingTypeUid = null;

    public function mount(): void
    {
        parent::mount();

        $meetingTypeUid = request()->query('meeting_type');
        if (! is_string($meetingTypeUid) || $meetingTypeUid === '') {
            return;
        }

        $meetingType = MeetingType::query()
            ->where('uid', $meetingTypeUid)
            ->where('is_active', true)
            ->first();

        $user = Auth::user();
        if (
            $meetingType === null
            || ! $user instanceof User
            || (! $user->isSuperadmin() && ! in_array((int) $meetingType->group_id, $user->accessibleGroupIds(), true))
        ) {
            return;
        }

        $this->lockedMeetingTypeUid = $meetingType->uid;

        $this->form->fill([
            ...$this->form->getRawState(),
            'group_id' => $meetingType->group_id,
            'meeting_type_id' => $meetingType->getKey(),
            'title' => $meetingType->default_title ?? '',
        ]);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = Auth::id();

        return $data;
    }

    /**
     * @return array<int|string, string>
     */
    public function getBreadcrumbs(): array
    {
        $meetingType = $this->lockedMeetingTypeUid !== null
            ? MeetingType::query()->where('uid', $this->lockedMeetingTypeUid)->first()
            : null;

        return MeetingResource::getMeetingBreadcrumbs(
            meetingType: $meetingType,
            tail: 'Buat Musyawarah',
        );
    }
}
