<?php

namespace App\Filament\Pages;

use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class AttendanceMatrixPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = null;

    protected static string|UnitEnum|null $navigationGroup = 'Pertemuan';

    protected static ?string $navigationLabel = 'Matriks Kehadiran';

    protected static ?string $title = 'Matriks Kehadiran';

    protected static ?string $slug = 'attendance-matrix';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.meeting-calendar-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->is_active && ($user->isAdmin() || $user->isSuperadmin());
    }

    public function mount(): void
    {
        $this->redirect(route('reports.attendance-matrix'));
    }
}
