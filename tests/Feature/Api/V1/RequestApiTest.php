<?php

namespace Tests\Feature\Api\V1;

use App\Enums\RequestState;
use App\Models\Request;
use App\Services\RequestWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * state rules and the activity log are covered in RequestWorkflowTest
 * this only checks the HTTP wiring, auth and response shape
 */
class RequestApiTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_requester_can_reopen_their_resolved_request(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);
        RequestWorkflow::changeState($request, RequestState::Resolved, $agent, 'Fixed');

        Sanctum::actingAs($requester);

        $response = $this->patchJson($this->requestUrl($request), [
            'state_id' => RequestState::InProgress->value,
            'note' => 'Still broken',
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.state.id', RequestState::InProgress->value);
    }

    public function test_requester_cannot_resolve_their_in_progress_request(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);

        Sanctum::actingAs($requester);

        $response = $this->patchJson($this->requestUrl($request), [
            'state_id' => RequestState::Resolved->value,
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['state_id']);
    }

    public function test_requester_can_view_their_own_request(): void
    {
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        Sanctum::actingAs($requester);

        $response = $this->getJson($this->requestUrl($request));

        $response->assertOk();
        $response->assertJsonPath('data.id', $request->request_id);
    }

    public function test_requester_cannot_view_another_requesters_request(): void
    {
        $owner = $this->createRequester();
        $otherRequester = $this->createRequester();
        $request = $this->submitRequest($owner);

        Sanctum::actingAs($otherRequester);

        $response = $this->getJson($this->requestUrl($request));

        $response->assertNotFound();
    }

    private function requestUrl(Request $request): string
    {
        return '/api/v1/requests/' . $request->request_id;
    }
}
