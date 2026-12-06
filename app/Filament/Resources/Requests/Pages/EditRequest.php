<?php

namespace App\Filament\Resources\Requests\Pages;

use App\Models\Request;
use App\Enums\RequestState;
use App\Filament\Resources\Requests\RequestResource;
use App\Services\RequestWorkflow;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

class EditRequest extends EditRecord
{
    protected static string $resource = RequestResource::class;

    // fields whose changes appear in the Progress tab, and the activity type each is recorded as
    // (state and assigned agent are changed and logged by RequestWorkflow, not this page)
    private const TRACKED_FIELDS = [
        'title' => 'field_change',
        'description' => 'field_change',
        'category_id' => 'field_change',
        'priority_id' => 'field_change',
    ];

    public function mount(int | string $record): void
    {
        //users who can view but not edit (e.g. closed requests) are sent to view instead of a 403
        $model = $this->resolveRecord($record);
        if (! auth()->user()->can('update', $model) && auth()->user()->can('view', $model)) {
            $this->redirect(RequestResource::getUrl('view', ['record' => $model]));

            return;
        }

        parent::mount($record);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('assignToMe')
                ->label('Assign to me')
                ->icon(Heroicon::OutlinedUserPlus)
                ->action(function (): void {
                    try {
                        app(RequestWorkflow::class)->assign($this->record, auth()->user(), auth()->user());
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->title(collect($exception->errors())->flatten()->first())
                            ->danger()
                            ->send();

                        return;
                    }

                    Notification::make()->title('Assigned to you')->success()->send();

                    //reloads page with new information
                    $this->redirect(static::getResource()::getUrl('edit', ['record' => $this->record]));
                })
                ->visible(fn() => auth()->id() != $this->record->assigned_agent_id),
            Action::make('currentlyAssigned')
                ->label(function(Request $request){
                    return 'Assigned To: ' . 
                        $request?->assigned_agent?->name;
                })
                ->visible(function(Request $request){
                    return filled($request?->assigned_agent);
                })
                ->color('gray')
                ->disabled(),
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
    }
    protected function getFormActions(): array
    {
        $state_transitions = auth()->user()->isAgent() ?
            RequestState::agentTransitions() :
            RequestState::requesterTransitions();

        $allow_transitions = $state_transitions[$this->record->state_id] ?? [];
        $actions = [$this->getSaveFormAction()];

        foreach($allow_transitions as $new_state) {
            $actions[] = Action::make('state_' . $new_state->name)
            ->label(match($new_state->name){
                'New' => 'New',
                'InProgress' => 'Mark as In Progress',
                'OnHold' => 'Put Request On Hold',
                'Resolved' => 'Mark as Resolved',
                default => 'Close Request'
            })
            ->color(match($new_state->name){
                'New' => 'info',
                'InProgress' => 'warning',
                'OnHold' => 'danger',
                'Resolved' => 'success',
                default => 'gray'
            })
            ->schema(match ($new_state) {
                RequestState::OnHold => [
                    Textarea::make('note')
                        ->label('Hold reason')
                        ->required()
                        ->maxLength(1000),
                ],
                RequestState::Resolved => [
                    Textarea::make('note')
                        ->label('Resolution notes')
                        ->required()
                        ->maxLength(1000),
                ],
                default => null,
            })
            ->requiresConfirmation($this->record->state_id === RequestState::Resolved->value && $new_state === RequestState::Closed)
            ->modalIcon($new_state === RequestState::Closed ? Heroicon::OutlinedCheckCircle : null)
            ->modalIconColor($new_state === RequestState::Closed ? 'success' : null)
            ->modalHeading($new_state === RequestState::Closed ? 'Is everything working?' : null)
            ->modalDescription($new_state === RequestState::Closed ? 'Close this request once you\'ve confirmed the fix works. Closed requests can\'t be re-opened.' : null)
            ->modalSubmitActionLabel($new_state === RequestState::Closed ? 'Close request' : null)
            ->action(function(array $data) use($new_state) {
                RequestWorkflow::changeState($this->record, $new_state, auth()->user(), $data['note'] ?? null);
                
                //reloads page with new information; closed requests can't be edited, so show them read-only
                $page = $new_state === RequestState::Closed ? 'view' : 'edit';
                $this->redirect(static::getResource()::getUrl($page, ['record' => $this->record]));
            });
        }

        $actions[] = $this->getCancelFormAction()->label('Back to Requests');
        return $actions;
    }

    public function getBreadcrumbs(): array
    {
        return [
            static::getResource()::getUrl() => static::getResource()::getBreadcrumb(),
            '#' => 'Edit',
        ];
    }
    
}
