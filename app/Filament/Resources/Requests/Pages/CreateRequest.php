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
        $data['last_updated_by_id'] = $requester->id;
        $data['state_id'] = 1;

        return $data;
    }

    protected function afterCreate(): void
    {
        // keep a copy of the original description, so later edits don't change the first card
        $this->record->addActivity('created', auth()->user(), [
            'body' => $this->record->description,
        ]);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

}
