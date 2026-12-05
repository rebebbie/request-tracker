<?php

namespace App\Services;

use App\Enums\RequestState;
use App\Models\Request;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * The only place a request's state or assigned agent is changed.
 * Every change is permission-checked, validated, and recorded in ActivitiesRelationManager
 */
class RequestWorkflow
{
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

    public static function changeState(Request $request, RequestState $newState, User $by): void
    {
        Gate::forUser($by)->authorize('changeState', $request);

        $currentState = RequestState::from($request->state_id);

        $userCanChange = $by->isAgent()
            ? $currentState->agentCanChangeTo($newState)
            : $currentState->requesterCanChangeTo($newState);

        self::applyStateChange($request, $currentState, $newState, $userCanChange, $by);
    }

    // for automatic changes such as auto-closing resolved requests after a week of inactivity
    public static function systemChangeState(Request $request, RequestState $newState): void
    {
        $currentState = RequestState::from($request->state_id);

        self::applyStateChange($request, $currentState, $newState, $currentState->agentCanChangeTo($newState), null);
    }

    private static function applyStateChange(Request $request, RequestState $currentState, RequestState $newState, bool $allowed, ?User $by): void
    {
        if ($currentState === $newState) {
            throw ValidationException::withMessages(['state_id' => "This request is already {$currentState->name}."]);
        }

        if (! $allowed) {
            throw ValidationException::withMessages(['state_id' => "You cannot change this request from {$currentState->name} to {$newState->name}."]);
        }

        DB::transaction(function () use ($request, $currentState, $newState, $by): void {
            $request->state_id = $newState->value;
            $request->save();

            $request->addActivity('state_change', $by, [
                'field' => 'state_id',
                'old_value' => $currentState->value,
                'new_value' => $newState->value,
            ]);
        });
    }
}
