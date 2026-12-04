<?php

namespace App\Filament\Resources\Requests\Pages;

use App\Filament\Resources\Requests\RequestResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRequest extends CreateRecord
{
    protected static string $resource = RequestResource::class;

    public function getTitle(): string
    {
        return ('Submit a Request');
    }
    
    protected function mutateFormDataBeforeCreate(array $data): array {
        $requester = auth()->user();

        $data['requester_id'] = $requester->id;

        return $data;
    }
    
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

}
