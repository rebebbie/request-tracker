<?php

namespace App\Services;

use App\Enums\RequestState;
use App\Models\Request;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Handles changes to request with server validation
 * Changes are recorded in ActivitiesRelationManager 
 */
class RequestWorkflow
{
    // submits a new request as $by (Filament's create page and the API both use this)
    public function submit(array $data, User $by): Request
    {
        Gate::forUser($by)->authorize('create', Request::class);

        return DB::transaction(function () use ($data, $by): Request {
            $request = Request::create([
                'title' => $data['title'],
                'description' => $data['description'],
                'category_id' => $data['category_id'],
                'priority_id' => $data['priority_id'],
                'requester_id' => $by->id,
                'last_updated_by_id' => $by->id,
            ]);

            $request->addActivity('created', $by, ['body' => $request->description]);

            return $request;
        });
    }

    public function assign(Request $request, User $agent, User $by): void
    {
        Gate::forUser($by)->authorize('assign', $request);

        if (! $agent->isAgent()) {
            throw ValidationException::withMessages(['assigned_agent_id' => 'Only agents can be assigned to a request.']);
        }

        DB::transaction(function () use ($request, $agent, $by): void {
            $locked = Request::whereKey($request->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->state_id === RequestState::Closed->value) {
                throw ValidationException::withMessages(['assigned_agent_id' => 'Closed requests can\'t be assigned.']);
            }

            $previousAgentId = $locked->assigned_agent_id;

            // assigning the same agent again shouldn't count as a change
            if ($previousAgentId === $agent->id) {
                return;
            }

            $locked->assigned_agent_id = $agent->id;
            $locked->save();

            $locked->addActivity('assigned', $by, [
                'field' => 'assigned_agent_id',
                'old_value' => $previousAgentId,
                'new_value' => $agent->id,
            ]);

            //"new" requests that get an agent assigned to it becomes "in progress"
            if ($locked->state_id === RequestState::New->value) {
                $this->changeState($locked, RequestState::InProgress, $by);
            }
        });

        $request->refresh();
    }

    // $note is required for In Progress -> On Hold (hold reason), In Progress -> Resolved (resolution notes)
    // and Resolved -> In Progress (re-open reason)
    public static function changeState(Request $request, RequestState $newState, User $by, ?string $note = null): void
    {
        Gate::forUser($by)->authorize('changeState', $request);

        $currentState = RequestState::from($request->state_id);

        if ($by->isAgent()
            && $currentState === RequestState::New
            && $newState === RequestState::InProgress
            && $request->assigned_agent_id === null) {
            app(self::class)->assign($request, $by, $by);

            return;
        }

        $userCanChange = $by->isAgent()
            ? $currentState->agentCanChangeTo($newState)
            : $currentState->requesterCanChangeTo($newState);

        self::applyStateChange($request, $currentState, $newState, $userCanChange, $by, $note);
    }

    // for automatic changes such as auto-closing resolved requests after a week of inactivity
    public static function systemChangeState(Request $request, RequestState $newState): void
    {
        $currentState = RequestState::from($request->state_id);

        self::applyStateChange($request, $currentState, $newState, $currentState->agentCanChangeTo($newState), null, null);
    }

    private static function applyStateChange(Request $request, RequestState $currentState, RequestState $newState, bool $allowed, ?User $by, ?string $note): void
    {
        if ($currentState === $newState) {
            throw ValidationException::withMessages(['state_id' => "This request is already {$currentState->name}."]);
        }

        if (! $allowed) {
            throw ValidationException::withMessages(['state_id' => "You cannot change this request from {$currentState->name} to {$newState->name}."]);
        }

        if ($currentState === RequestState::InProgress && $newState === RequestState::OnHold && blank($note)) {
            throw ValidationException::withMessages(['note' => 'A reason is required to put a request on hold.']);
        }

        if ($currentState === RequestState::InProgress && $newState === RequestState::Resolved && blank($note)) {
            throw ValidationException::withMessages(['note' => 'Resolution notes are required to resolve a request.']);
        }

        if ($currentState === RequestState::Resolved && $newState === RequestState::InProgress && blank($note)) {
            throw ValidationException::withMessages(['note' => 'A reason is required to re-open a request.']);
        }

        DB::transaction(function () use ($request, $currentState, $newState, $by, $note): void {
            $request->state_id = $newState->value;
            $request->save();

            $request->addActivity('state_change', $by, [
                'field' => 'state_id',
                'old_value' => $currentState->value,
                'new_value' => $newState->value,
                'body' => $note,
            ]);
        });
    }
}
