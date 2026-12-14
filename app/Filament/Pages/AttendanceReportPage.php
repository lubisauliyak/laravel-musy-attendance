<?php

namespace App\Filament\Pages;

use App\Enums\GroupLevel;
use App\Models\Group;
use App\Models\MeetingType;
use App\Services\AttendanceReportService;
use App\Services\ReportExportService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class AttendanceReportPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = null;

    protected static string|UnitEnum|null $navigationGroup = 'Pertemuan';

    protected static ?string $navigationLabel = 'Rekap Kehadiran';

    protected static ?string $title = 'Rekap Kehadiran Tahunan';

    protected static ?string $slug = 'attendance-reports';

    protected static ?int $navigationSort = 3;

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.attendance-report-page';

    public int $year;

    public ?int $groupId = null;

    public ?int $meetingTypeId = null;

    public ?string $level = null;

    public function mount(): void
    {
        $this->year = (int) now('Asia/Jakarta')->year;
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->is_active && ($user->isAdmin() || $user->isSuperadmin());
    }

    /**
     * @return array<string, mixed>
     */
    public function getReportDataProperty(): array
    {
        return app(AttendanceReportService::class)->getAnnualReport(
            year: $this->year,
            groupId: $this->groupId,
            meetingTypeId: $this->meetingTypeId,
            level: $this->level,
        );
    }

    /**
     * @return array<int, int>
     */
    public function getYearOptionsProperty(): array
    {
        $currentYear = (int) now('Asia/Jakarta')->year;
        $years = range($currentYear, $currentYear - 4);

        return array_combine($years, $years);
    }

    /**
     * @return array<int, string>
     */
    public function getGroupOptionsProperty(): array
    {
        return Group::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function getMeetingTypeOptionsProperty(): array
    {
        return MeetingType::query()
            ->when($this->groupId !== null, fn ($q) => $q->where('group_id', $this->groupId))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function getLevelOptionsProperty(): array
    {
        $options = [];
        foreach (GroupLevel::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_excel')
                ->label('Ekspor Excel (.xlsx)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('primary')
                ->action(function (ReportExportService $exportService): StreamedResponse {
                    return $exportService->exportAnnualReportExcel(
                        year: $this->year,
                        groupId: $this->groupId,
                        meetingTypeId: $this->meetingTypeId,
                        level: $this->level,
                    );
                }),
        ];
    }
}
