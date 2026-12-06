<?php

namespace Tests\Feature;

use App\Enums\RequestState;
use App\Models\Request;
use App\Models\User;
use App\Services\RequestWorkflow;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RequestWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    // valid agent transitions
    public function test_agent_can_change_state_from_new_to_in_progress(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);

        $this->assertRequestHasState($request, RequestState::InProgress, $agent);
        $this->assertStateChangeRecorded($request, RequestState::New, RequestState::InProgress, $agent);
    }

    public function test_agent_can_change_state_from_in_progress_to_on_hold(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);
        RequestWorkflow::changeState($request, RequestState::OnHold, $agent, 'Waiting on vendor');

        $this->assertRequestHasState($request, RequestState::OnHold, $agent);
        $this->assertStateChangeRecorded($request, RequestState::InProgress, RequestState::OnHold, $agent);
    }

    public function test_agent_can_change_state_from_in_progress_to_resolved(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);
        RequestWorkflow::changeState($request, RequestState::Resolved, $agent, 'Fixed');

        $this->assertRequestHasState($request, RequestState::Resolved, $agent);
        $this->assertStateChangeRecorded($request, RequestState::InProgress, RequestState::Resolved, $agent);
    }

    public function test_agent_can_change_state_from_on_hold_to_in_progress(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);
        RequestWorkflow::changeState($request, RequestState::OnHold, $agent, 'Waiting on vendor');
        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);

        $this->assertRequestHasState($request, RequestState::InProgress, $agent);
        $this->assertStateChangeRecorded($request, RequestState::OnHold, RequestState::InProgress, $agent);
    }

    public function test_agent_can_change_state_from_resolved_to_closed(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);
        RequestWorkflow::changeState($request, RequestState::Resolved, $agent, 'Fixed');
        RequestWorkflow::changeState($request, RequestState::Closed, $agent);

        $this->assertRequestHasState($request, RequestState::Closed, $agent);
        $this->assertStateChangeRecorded($request, RequestState::Resolved, RequestState::Closed, $agent);
    }

    // invalid agent transitions
    public function test_agent_cannot_change_state_from_new_to_on_hold(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        $this->assertThrows(
            fn () => RequestWorkflow::changeState($request, RequestState::OnHold, $agent),
            ValidationException::class,
        );

        // submitRequest() leaves the requester as the last updater
        $this->assertRequestHasState($request, RequestState::New, $requester);
        $this->assertStateChangeNotRecorded($request, RequestState::New, RequestState::OnHold);
    }

    public function test_agent_cannot_change_state_from_new_to_resolved(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        $this->assertThrows(
            fn () => RequestWorkflow::changeState($request, RequestState::Resolved, $agent),
            ValidationException::class,
        );

        // submitRequest() leaves the requester as the last updater
        $this->assertRequestHasState($request, RequestState::New, $requester);
        $this->assertStateChangeNotRecorded($request, RequestState::New, RequestState::Resolved);
    }

    public function test_agent_cannot_change_state_from_new_to_closed(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        $this->assertThrows(
            fn () => RequestWorkflow::changeState($request, RequestState::Closed, $agent),
            ValidationException::class,
        );

        // submitRequest() leaves the requester as the last updater
        $this->assertRequestHasState($request, RequestState::New, $requester);
        $this->assertStateChangeNotRecorded($request, RequestState::New, RequestState::Closed);
    }

    public function test_agent_cannot_change_state_from_in_progress_to_new(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);

        $this->assertThrows(
            fn () => RequestWorkflow::changeState($request, RequestState::New, $agent),
            ValidationException::class,
        );

        $this->assertRequestHasState($request, RequestState::InProgress, $agent);
        $this->assertStateChangeNotRecorded($request, RequestState::InProgress, RequestState::New);
    }

    public function test_agent_cannot_change_state_from_in_progress_to_closed(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);

        $this->assertThrows(
            fn () => RequestWorkflow::changeState($request, RequestState::Closed, $agent),
            ValidationException::class,
        );

        $this->assertRequestHasState($request, RequestState::InProgress, $agent);
        $this->assertStateChangeNotRecorded($request, RequestState::InProgress, RequestState::Closed);
    }

    public function test_agent_cannot_change_state_from_on_hold_to_new(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);
        RequestWorkflow::changeState($request, RequestState::OnHold, $agent, 'Waiting on vendor');

        $this->assertThrows(
            fn () => RequestWorkflow::changeState($request, RequestState::New, $agent),
            ValidationException::class,
        );

        $this->assertRequestHasState($request, RequestState::OnHold, $agent);
        $this->assertStateChangeNotRecorded($request, RequestState::OnHold, RequestState::New);
    }

    public function test_agent_cannot_change_state_from_on_hold_to_resolved(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);
        RequestWorkflow::changeState($request, RequestState::OnHold, $agent, 'Waiting on vendor');

        $this->assertThrows(
            fn () => RequestWorkflow::changeState($request, RequestState::Resolved, $agent),
            ValidationException::class,
        );

        $this->assertRequestHasState($request, RequestState::OnHold, $agent);
        $this->assertStateChangeNotRecorded($request, RequestState::OnHold, RequestState::Resolved);
    }

    public function test_agent_cannot_change_state_from_on_hold_to_closed(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);
        RequestWorkflow::changeState($request, RequestState::OnHold, $agent, 'Waiting on vendor');

        $this->assertThrows(
            fn () => RequestWorkflow::changeState($request, RequestState::Closed, $agent),
            ValidationException::class,
        );

        $this->assertRequestHasState($request, RequestState::OnHold, $agent);
        $this->assertStateChangeNotRecorded($request, RequestState::OnHold, RequestState::Closed);
    }

    public function test_agent_cannot_change_state_from_resolved_to_new(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);
        RequestWorkflow::changeState($request, RequestState::Resolved, $agent, 'Fixed');

        $this->assertThrows(
            fn () => RequestWorkflow::changeState($request, RequestState::New, $agent),
            ValidationException::class,
        );

        $this->assertRequestHasState($request, RequestState::Resolved, $agent);
        $this->assertStateChangeNotRecorded($request, RequestState::Resolved, RequestState::New);
    }

    public function test_agent_cannot_change_state_from_resolved_to_in_progress(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);
        RequestWorkflow::changeState($request, RequestState::Resolved, $agent, 'Fixed');

        $this->assertThrows(
            fn () => RequestWorkflow::changeState($request, RequestState::InProgress, $agent),
            ValidationException::class,
        );

        $this->assertRequestHasState($request, RequestState::Resolved, $agent);
        $this->assertStateChangeNotRecorded($request, RequestState::Resolved, RequestState::InProgress);
    }

    public function test_agent_cannot_change_state_from_resolved_to_on_hold(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);
        RequestWorkflow::changeState($request, RequestState::Resolved, $agent, 'Fixed');

        $this->assertThrows(
            fn () => RequestWorkflow::changeState($request, RequestState::OnHold, $agent),
            ValidationException::class,
        );

        $this->assertRequestHasState($request, RequestState::Resolved, $agent);
        $this->assertStateChangeNotRecorded($request, RequestState::Resolved, RequestState::OnHold);
    }

    public function test_agent_cannot_change_state_from_closed_to_new(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);
        RequestWorkflow::changeState($request, RequestState::Resolved, $agent, 'Fixed');
        RequestWorkflow::changeState($request, RequestState::Closed, $agent);

        $this->assertThrows(
            fn () => RequestWorkflow::changeState($request, RequestState::New, $agent),
            AuthorizationException::class,
        );

        $this->assertRequestHasState($request, RequestState::Closed, $agent);
        $this->assertStateChangeNotRecorded($request, RequestState::Closed, RequestState::New);
    }

    public function test_agent_cannot_change_state_from_closed_to_in_progress(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);
        RequestWorkflow::changeState($request, RequestState::Resolved, $agent, 'Fixed');
        RequestWorkflow::changeState($request, RequestState::Closed, $agent);

        $this->assertThrows(
            fn () => RequestWorkflow::changeState($request, RequestState::InProgress, $agent),
            AuthorizationException::class,
        );

        $this->assertRequestHasState($request, RequestState::Closed, $agent);
        $this->assertStateChangeNotRecorded($request, RequestState::Closed, RequestState::InProgress);
    }

    public function test_agent_cannot_change_state_from_closed_to_on_hold(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);
        RequestWorkflow::changeState($request, RequestState::Resolved, $agent, 'Fixed');
        RequestWorkflow::changeState($request, RequestState::Closed, $agent);

        $this->assertThrows(
            fn () => RequestWorkflow::changeState($request, RequestState::OnHold, $agent),
            AuthorizationException::class,
        );

        $this->assertRequestHasState($request, RequestState::Closed, $agent);
        $this->assertStateChangeNotRecorded($request, RequestState::Closed, RequestState::OnHold);
    }

    public function test_agent_cannot_change_state_from_closed_to_resolved(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);
        RequestWorkflow::changeState($request, RequestState::Resolved, $agent, 'Fixed');
        RequestWorkflow::changeState($request, RequestState::Closed, $agent);

        $this->assertThrows(
            fn () => RequestWorkflow::changeState($request, RequestState::Resolved, $agent),
            AuthorizationException::class,
        );

        $this->assertRequestHasState($request, RequestState::Closed, $agent);
        $this->assertStateChangeNotRecorded($request, RequestState::Closed, RequestState::Resolved);
    }

    // helper functions to assert state value in database
    private function assertRequestHasState(Request $request, RequestState $state, User $by): void
    {
        $this->assertDatabaseHas('request', [
            'request_id' => $request->request_id,
            'state_id' => $state->value,
            'last_updated_by_id' => $by->id,
        ]);
    }
    private function assertStateChangeRecorded(Request $request, RequestState $from, RequestState $to, User $by): void
    {
        $this->assertDatabaseHas('request_activity', [
            'request_id' => $request->request_id,
            'type' => 'state_change',
            'field' => 'state_id',
            'old_value' => $from->value,
            'new_value' => $to->value,
            'user_id' => $by->id,
        ]);
    }

    // no user is given, so this fails if anyone made the change
    private function assertStateChangeNotRecorded(Request $request, RequestState $from, RequestState $to): void
    {
        $this->assertDatabaseMissing('request_activity', [
            'request_id' => $request->request_id,
            'type' => 'state_change',
            'field' => 'state_id',
            'old_value' => $from->value,
            'new_value' => $to->value,
        ]);
    }
}
