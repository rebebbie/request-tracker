<?php

namespace App\Http\Resources\V1;

use App\Models\RequestActivity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One entry in a request's timeline (created, comment, field_change, state_change, assigned).
 *
 * @mixin RequestActivity
 */
class ActivityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isAgent = $request->user()->isAgent();

        $body = match ($this->type) {
            'created' => $this->body ?? $this->request?->description,
            'comment' => $this->body,
            'state_change' => $this->body, 
            default => null,
        };

        return [
            'id' => $this->request_activity_id,
            'type' => $this->type,
            // null means a system action
            'user' => $this->user ? ['id' => $this->user->id, 'name' => $this->user->name] : null,
            'body' => $body === null ? null : html_entity_decode(strip_tags($body)),
            'change' => $this->field ? [
                'field' => $this->field,
                'label' => RequestActivity::FIELD_LABELS[$this->field] ?? $this->field,
                'old' => $this->changeValue($this->old_value, $isAgent),
                'new' => $this->changeValue($this->new_value, $isAgent),
            ] : null,
            'is_internal_comment' => $this->when($isAgent, $this->is_internal_comment),
            'created_at' => $this->created_at,
        ];
    }

    private function changeValue(?string $value, bool $isAgent): ?string
    {
        // requesters don't see which agent is assigned, matching the request list
        if ($this->field === 'assigned_agent_id' && ! $isAgent) {
            return null;
        }

        if ($this->field === 'description') {
            return $value === null ? null : html_entity_decode(strip_tags($value));
        }

        return RequestActivity::displayValue($this->field, $value);
    }
}
