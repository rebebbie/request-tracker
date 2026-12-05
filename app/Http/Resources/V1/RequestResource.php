<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Request
 */
class RequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isAgent = $request->user()->isAgent();

        return [
            'id' => $this->request_id,
            'code' => $this->getRequestCode(),
            'title' => $this->title,
            'description' => html_entity_decode(strip_tags($this->description)),
            'state' => $this->state ? ['id' => $this->state->state_id, 'name' => $this->state->state_name] : null,
            'priority' => $this->priority ? ['id' => $this->priority->priority_id, 'name' => $this->priority->priority_name] : null,
            'category' => $this->category ? ['id' => $this->category->category_id, 'name' => $this->category->category_name] : null,
            // hidden from requesters, matching RequestsTable logic
            'requester' => $this->when($isAgent, fn () => $this->requester
                ? ['id' => $this->requester->id, 'name' => $this->requester->name]
                : null),
            'assigned_agent' => $this->when($isAgent, fn () => $this->assigned_agent
                ? ['id' => $this->assigned_agent->id, 'name' => $this->assigned_agent->name]
                : null),
            'last_updated_by' => $this->last_updated_by?->name,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            // only present on the single-request endpoint, which loads them
            'activities' => ActivityResource::collection($this->whenLoaded('activities')),
        ];
    }
}
