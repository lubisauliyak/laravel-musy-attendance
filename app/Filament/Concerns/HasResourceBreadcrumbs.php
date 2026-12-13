<?php

namespace App\Filament\Concerns;

use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait HasResourceBreadcrumbs
{
    /**
     * @return array<int|string, string>
     */
    public function getBreadcrumbs(): array
    {
        $resource = static::getResource();
        /** @var Model $record */
        $record = $this->getRecord();
        $truncatedTitle = Str::limit($this->getBreadcrumbRecordTitle($record), 30);

        $breadcrumbs = [
            $resource::getUrl('index') => (string) $resource::getPluralModelLabel(),
        ];

        if ($this instanceof EditRecord) {
            $breadcrumbs[$resource::getUrl('view', ['record' => $record])] = $truncatedTitle;
            $breadcrumbs[] = 'Ubah';

            return $breadcrumbs;
        }

        $activeTabLabel = $this->getActiveRelationBreadcrumbLabel();

        if ($activeTabLabel !== null) {
            $breadcrumbs[$resource::getUrl('view', ['record' => $record])] = $truncatedTitle;
            $breadcrumbs[] = $activeTabLabel;

            return $breadcrumbs;
        }

        $breadcrumbs[] = $truncatedTitle;

        return $breadcrumbs;
    }

    protected function getBreadcrumbRecordTitle(Model $record): string
    {
        return (string) ($record->getAttribute('name')
            ?? $record->getAttribute('title')
            ?? $record->getRouteKey());
    }

    protected function getActiveRelationBreadcrumbLabel(): ?string
    {
        if (! property_exists($this, 'activeRelationManager') || blank($this->activeRelationManager)) {
            return null;
        }

        $labels = $this->getRelationBreadcrumbLabels();

        return $labels[$this->activeRelationManager] ?? null;
    }

    /**
     * @return array<string, string>
     */
    protected function getRelationBreadcrumbLabels(): array
    {
        return [];
    }
}
