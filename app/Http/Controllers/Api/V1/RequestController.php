<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RequestState;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListRequestsRequest;
use App\Http\Requests\Api\V1\StoreRequestRequest;
use App\Http\Requests\Api\V1\UpdateRequestRequest;
use App\Http\Resources\V1\RequestResource;
use App\Models\Request;
use App\Services\RequestWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RequestController extends Controller
{
    /**
     * List every request the token's user can see: agents see all, requesters see their own.
     */
    public function index(ListRequestsRequest $request): AnonymousResourceCollection
    {
        $requests = Request::query()
            ->accessibleToCurrentUser()
            ->with(['state', 'priority', 'category', 'last_updated_by'])
            ->when($request->user()->isAgent(), fn ($query) => $query->with(['requester', 'assigned_agent']))
            ->when($request->validated('state'), fn ($query, $id) => $query->where('state_id', $id))
            ->when($request->validated('priority'), fn ($query, $id) => $query->where('priority_id', $id))
            ->when($request->validated('category'), fn ($query, $id) => $query->where('category_id', $id))
            ->orderByDesc('updated_at')
            ->get();

        return RequestResource::collection($requests);
    }

    /**
     * One request with its activity timeline. Requests the user can't see return 404.
     */
    public function show(int $id): RequestResource
    {
        return new RequestResource($this->findVisible($id) ?? abort(404, 'Request not found.'));
    }

    /**
     * Submit a new request as the token's user. Returns it in the same shape as show().
     */
    public function store(StoreRequestRequest $httpRequest): JsonResponse
    {
        $data = $httpRequest->validated();

        $data['priority_id'] ??= 1;

        $request = app(RequestWorkflow::class)->submit($data, $httpRequest->user());

        return (new RequestResource($this->findVisible($request->request_id)))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Change a request's state. RequestWorkflow::changeState() checks the policy (403)
     * and the allowed transitions (422).
     */
    public function update(UpdateRequestRequest $httpRequest, int $id): RequestResource
    {
        $request = $this->findVisible($id) ?? abort(404, 'Request not found.');

        RequestWorkflow::changeState(
            $request,
            RequestState::from($httpRequest->validated('state_id')),
            $httpRequest->user(),
            $httpRequest->validated('reason'),
        );

        // look it up again so the response has the new state and state_change activity
        return new RequestResource($this->findVisible($id));
    }

    private function findVisible(int $id): ?Request
    {
        return Request::query()
            ->accessibleToCurrentUser()
            ->with(['state', 'priority', 'category', 'last_updated_by'])
            ->with(['activities' => fn ($query) => $query->visibleToCurrentUser()->with('user')])
            ->when(auth()->user()->isAgent(), fn ($query) => $query->with(['requester', 'assigned_agent']))
            ->find($id);
    }
}
