<?php

namespace App\Filament\Resources\Requests\Pages;

use App\Filament\Resources\Requests\RequestResource;
use Filament\Resources\Pages\ViewRecord;

class ViewRequest extends ViewRecord
{
    protected static string $resource = RequestResource::class;

    public function mount(int | string $record): void
    {
        parent::mount($record);

        //agents with 'update' permissions are sent to edit instead of view
        if (auth()->user()->can('update', $this->getRecord())) {
            $this->redirect(RequestResource::getUrl('edit', ['record' => $this->getRecord()]));
        }
    }

    public function getBreadcrumbs(): array
    {
        return [
            static::getResource()::getUrl() => static::getResource()::getBreadcrumb(),
            '#' => 'View',
        ];
    }
}
