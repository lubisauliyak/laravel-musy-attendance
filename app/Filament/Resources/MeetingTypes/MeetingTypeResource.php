<?php

namespace App\Filament\Resources\MeetingTypes;

use App\Filament\Resources\MeetingTypes\Pages\CreateMeetingType;
use App\Filament\Resources\MeetingTypes\Pages\EditMeetingType;
use App\Filament\Resources\MeetingTypes\Pages\ListMeetingTypes;
use App\Filament\Resources\MeetingTypes\Pages\ManageMeetingTypeParticipants;
use App\Filament\Resources\MeetingTypes\Pages\ViewMeetingType;
use App\Filament\Resources\MeetingTypes\RelationManagers\MeetingsRelationManager;
use App\Filament\Resources\MeetingTypes\RelationManagers\ParticipantsRelationManager;
use App\Filament\Resources\MeetingTypes\Schemas\MeetingTypeForm;
use App\Filament\Resources\MeetingTypes\Tables\MeetingTypesTable;
use App\Models\MeetingType;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class MeetingTypeResource extends Resource
{
    protected static ?string $model = MeetingType::class;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static string|UnitEnum|null $navigationGroup = 'Pertemuan';

    protected static ?string $navigationLabel = 'Jenis Musyawarah';

    protected static ?string $modelLabel = 'Jenis Musyawarah';

    protected static ?string $pluralModelLabel = 'Jenis Musyawarah';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return MeetingTypeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MeetingTypesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            'participants' => ParticipantsRelationManager::class,
            'meetings' => MeetingsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMeetingTypes::route('/'),
            'create' => CreateMeetingType::route('/create'),
            'view' => ViewMeetingType::route('/{record}'),
            'edit' => EditMeetingType::route('/{record}/edit'),
            'participants' => ManageMeetingTypeParticipants::route('/{record}/participants'),
        ];
    }
}
