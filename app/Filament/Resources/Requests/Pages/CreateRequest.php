<?php

namespace App\Filament\Resources\Requests\Pages;

use App\Filament\Resources\Requests\RequestResource;
use App\Services\RequestWorkflow;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateRequest extends CreateRecord
{
    protected static string $resource = RequestResource::class;

    public function getTitle(): string
    {
        return ('Submit a Request');
    }

    // sets the requester and records the "created" activity (shared with the API)
    protected function handleRecordCreation(array $data): Model
    {
        return app(RequestWorkflow::class)->submit($data, auth()->user());
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

}
