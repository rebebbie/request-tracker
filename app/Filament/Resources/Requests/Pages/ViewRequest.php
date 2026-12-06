<?php

namespace App\Filament\Resources\Requests\Pages;

use App\Enums\RequestState;
use App\Filament\Resources\Requests\RequestResource;
use App\Services\RequestWorkflow;
use Filament\Resources\Pages\ViewRecord;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class ViewRequest extends ViewRecord
{
    protected static string $resource = RequestResource::class;

    public function mount(int | string $record): void
    {
        parent::mount($record);

        //agents with 'update' permissions are sent to edit instead of view
        //closed requests are read-only, so everyone stays on view
        $record = $this->getRecord();
        if ($record->state_id !== RequestState::Closed->value
            && auth()->user()->can('update', $record)) {
            $this->redirect(RequestResource::getUrl('edit', ['record' => $record]));
        }
    }
    public function getHeading(): string|Htmlable|null
    {
        return "View Request: {$this->record->getRequestCode()}";
    }

    public function getHeaderActions(): array
    {
        $state_transitions = auth()->user()->isAgent() ?
            RequestState::agentTransitions() :
            RequestState::requesterTransitions();

        $allow_transitions = $state_transitions[$this->record->state_id] ?? [];
        $actions = [];

        foreach($allow_transitions as $new_state) {
            $actions[] = Action::make('state_' . $new_state->name)
            ->label(match($new_state->name){
                'InProgress' => 'Mark as In Progress',
                default => 'Close Request'
            })
            ->color(match($new_state->name){
                'InProgress' => 'warning',
                default => 'success'
            })
            ->schema($this->record->state_id === RequestState::Resolved->value && $new_state === RequestState::InProgress ? [
                Textarea::make('note')
                    ->label('Re-open reason')
                    ->required()
                    ->maxLength(1000),
            ] : null)
            ->requiresConfirmation($this->record->state_id === RequestState::Resolved->value && $new_state === RequestState::Closed)
            ->modalIcon($new_state === RequestState::Closed ? Heroicon::OutlinedCheckCircle : null)
            ->modalIconColor($new_state === RequestState::Closed ? 'success' : null)
            ->modalHeading($new_state === RequestState::Closed ? 'Is everything working?' : null)
            ->modalDescription($new_state === RequestState::Closed ? 'Close this request once you\'ve confirmed the fix works. Closed requests can\'t be re-opened.' : null)
            ->modalSubmitActionLabel($new_state === RequestState::Closed ? 'Close request' : null)
            ->action(function(array $data) use($new_state) {
                RequestWorkflow::changeState($this->record, $new_state, auth()->user(), $data['note'] ?? null);
                
                //reloads page with new information
                //(mount() forwards agents to edit if the request is still editable)
                $this->redirect(static::getResource()::getUrl('view', ['record' => $this->record]));
            });
        }

        return $actions;
    }

    public function getBreadcrumbs(): array
    {
        return [
            static::getResource()::getUrl() => static::getResource()::getBreadcrumb(),
            '#' => 'View',
        ];
    }
}
