<?php

namespace App\Filament\Resources\Meetings;

use App\Filament\Resources\Meetings\Pages\CreateMeeting;
use App\Filament\Resources\Meetings\Pages\EditMeeting;
use App\Filament\Resources\Meetings\Pages\ListMeetings;
use App\Filament\Resources\Meetings\Pages\ViewMeeting;
use App\Filament\Resources\Meetings\RelationManagers\AuditLogsRelationManager;
use App\Filament\Resources\Meetings\RelationManagers\MeetingParticipantsRelationManager;
use App\Filament\Resources\Meetings\Schemas\MeetingForm;
use App\Filament\Resources\Meetings\Tables\MeetingsTable;
use App\Filament\Resources\MeetingTypes\MeetingTypeResource;
use App\Models\Meeting;
use App\Models\MeetingType;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;
use UnitEnum;

class MeetingResource extends Resource
{
    protected static ?string $model = Meeting::class;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static string|UnitEnum|null $navigationGroup = 'Pertemuan';

    protected static ?string $navigationLabel = 'Musyawarah';

    protected static ?string $modelLabel = 'Musyawarah';

    protected static ?string $pluralModelLabel = 'Musyawarah';

    protected static ?int $navigationSort = 2;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return MeetingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MeetingsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            'participants' => MeetingParticipantsRelationManager::class,
            'logs' => AuditLogsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMeetings::route('/'),
            'create' => CreateMeeting::route('/create'),
            'view' => ViewMeeting::route('/{record}'),
            'edit' => EditMeeting::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    /**
     * @return array<int|string, string>
     */
    public static function getMeetingBreadcrumbs(?Meeting $record = null, ?MeetingType $meetingType = null, ?string $tail = null): array
    {
        $breadcrumbs = [
            MeetingTypeResource::getUrl('index') => 'Jenis Musyawarah',
        ];

        $resolvedType = $meetingType ?? $record?->meetingType;
        if ($resolvedType !== null) {
            $breadcrumbs[MeetingTypeResource::getUrl('view', ['record' => $resolvedType, 'tab' => 'musyawarah'])] = Str::limit($resolvedType->name, 30);
        }

        if ($record !== null) {
            $title = Str::limit($record->title, 30);
            if ($tail !== null && $tail !== '') {
                $breadcrumbs[static::getUrl('view', ['record' => $record])] = $title;
            } else {
                $breadcrumbs[] = $title;
            }
        }

        if ($tail !== null && $tail !== '') {
            $breadcrumbs[] = $tail;
        }

        return $breadcrumbs;
    }
}
