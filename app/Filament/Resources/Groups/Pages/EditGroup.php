<?php

namespace App\Filament\Resources\Groups\Pages;

use App\Filament\Concerns\HasResourceBreadcrumbs;
use App\Filament\Resources\Groups\GroupResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditGroup extends EditRecord
{
    use HasResourceBreadcrumbs;

    protected static string $resource = GroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
