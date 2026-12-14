<?php

namespace App\Filament\Pages;

use App\Models\Group;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class MeetingCalendarPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = null;

    protected static string|UnitEnum|null $navigationGroup = 'Pertemuan';

    protected static ?string $navigationLabel = 'Kalender Pertemuan';

    protected static ?string $title = 'Kalender Pertemuan';

    protected static ?string $slug = 'meeting-calendar';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.meeting-calendar-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->is_active && ($user->isAdmin() || $user->isSuperadmin());
    }

    public function mount(): void
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->group !== null) {
            $this->redirect(route('calendar.show', ['group' => $user->group]));
        }
    }

    /**
     * @return Collection<int, Group>
     */
    public function getGroupsProperty()
    {
        return Group::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }
}
