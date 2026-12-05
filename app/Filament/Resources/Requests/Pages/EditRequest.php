<?php

namespace App\Filament\Resources\Requests\Pages;

use App\Filament\Resources\Requests\RequestResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Pages\Enums\ContentTabPosition;

class EditRequest extends EditRecord
{
    protected static string $resource = RequestResource::class;

    // fields whose changes appear in the Progress tab, and the activity type each is recorded as
    private const TRACKED_FIELDS = [
        'title' => 'field_change',
        'description' => 'field_change',
        'category_id' => 'field_change',
        'priority_id' => 'field_change',
        'state_id' => 'state_change',
        'assigned_agent_id' => 'assigned',
    ];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['last_updated_by_id'] = auth()->id();

        return $data;
    }

    protected function afterSave(): void
    {
        $request = $this->record;
        $user = auth()->user();

        $newValues = $request->getChanges();
        $oldValues = $request->getPrevious();

        foreach (self::TRACKED_FIELDS as $field => $type) {
            if (! array_key_exists($field, $newValues)) {
                continue;
            }

            $request->addActivity($type, $user, [
                'field' => $field,
                'old_value' => $oldValues[$field] ?? null,
                'new_value' => $newValues[$field],
            ]);
        }

        // assigning an agent to a "New" request automatically changes it to "In Progress"
        $agentWasAssigned = filled($newValues['assigned_agent_id'] ?? null);

        if ($agentWasAssigned && (int) $request->state_id === 1) {
            $request->state_id = 2;
            $request->save();

            $request->addActivity('state_change', null, [
                'field' => 'state_id',
                'old_value' => 1,
                'new_value' => 2,
            ]);
        }
    }

    // shows the [relation manager] | the [edit form] as tabs
    // labelled [Progress] | [Details]
    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }
    public function getContentTabLabel(): ?string
    {
        return 'Details';
    }
    public function getContentTabPosition(): ?ContentTabPosition
    {
        return ContentTabPosition::After;
    }

    public function getBreadcrumbs(): array
    {
        return [
            static::getResource()::getUrl() => static::getResource()::getBreadcrumb(),
            '#' => 'Edit',
        ];
    }
}
