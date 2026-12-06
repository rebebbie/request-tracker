<?php

namespace Tests\Feature\Filament;

use App\Enums\RequestState;
use App\Filament\Resources\Requests\Pages\ViewRequest;
use App\Filament\Resources\Requests\RequestResource;
use App\Models\Request;
use App\Models\User;
use App\Services\RequestWorkflow;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * uses requesters because ViewRequest::mount() sends agents to the edit page
 */
class ViewRequestPageTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_requester_can_close_their_resolved_request(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);
        RequestWorkflow::changeState($request, RequestState::Resolved, $agent, 'Fixed');

        $this->openViewPage($request, $requester)
            ->callAction('state_Closed')
            ->assertHasNoFormErrors()
            ->assertRedirect($this->viewPageUrl($request));

        $this->assertSame(RequestState::Closed->value, $request->fresh()->state_id);
    }

    public function test_requester_cannot_close_their_in_progress_request(): void
    {
        $agent = $this->createAgent();
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        RequestWorkflow::changeState($request, RequestState::InProgress, $agent);

        $this->openViewPage($request, $requester)
            ->assertActionDoesNotExist('state_Closed');
    }

    public function test_requester_can_view_their_own_request(): void
    {
        $requester = $this->createRequester();
        $request = $this->submitRequest($requester);

        $response = $this->actingAs($requester)->get($this->viewPageUrl($request));

        $response->assertOk();
        $response->assertSee($request->getRequestCode());
    }

    public function test_requester_cannot_view_another_requesters_request(): void
    {
        $owner = $this->createRequester();
        $otherRequester = $this->createRequester();
        $request = $this->submitRequest($owner);

        $response = $this->actingAs($otherRequester)->get($this->viewPageUrl($request));

        $response->assertNotFound();
    }

    private function openViewPage(Request $request, User $requester): Testable
    {
        Filament::setCurrentPanel('requester');
        $this->actingAs($requester);

        return Livewire::test(ViewRequest::class, ['record' => $request->request_id]);
    }

    private function viewPageUrl(Request $request): string
    {
        return RequestResource::getUrl('view', ['record' => $request], panel: 'requester');
    }
}
