<?php

namespace App\Filament\Pages;

use App\Enums\GroupLevel;
use App\Models\Group;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class MeetingCalendarPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static string|UnitEnum|null $navigationGroup = 'Pertemuan';

    protected static ?string $navigationLabel = 'Kalender Musyawarah';

    protected static ?string $title = 'Kalender Musyawarah';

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

    public function table(Table $table): Table
    {
        return $table
            ->query(Group::query()->where('level', GroupLevel::Daerah)->orderBy('name'))
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Daerah')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_calendar_public')
                    ->label('Kalender Publik')
                    ->boolean(),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Buka Kalender')
                    ->url(fn (Group $record): string => route('calendar.show', ['group' => $record])),
            ]);
    }
}
