<?php

namespace App\Policies;

use App\Enums\RequestState;
use App\Models\Request;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class RequestPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Request $request): bool
    {
        return $request->requester_id === $user->id
            || $user->isAgent();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Request $request): bool
    {
        // requesters can view their requests (see view()) but never edit them;
        // nobody can change a Closed request
        return $user->isAgent()
            && (int) $request->state_id !== RequestState::Closed->value;
    }

    /**
     * Determine whether the user can change the request's state_id. 
     */
    public function changeState(User $user, Request $request): bool
    {
        return ($user->isAgent() || $request->requester_id === $user->id)
            && (int) $request->state_id !== RequestState::Closed->value;
    }

    /**
     * Determine whether the user can assign an agent to the request.
     */
    public function assign(User $user, Request $request): bool
    {
        return $this->update($user, $request); // same rule: agents only, and not Closed
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Request $request): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Request $request): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Request $request): bool
    {
        return false;
    }
}
