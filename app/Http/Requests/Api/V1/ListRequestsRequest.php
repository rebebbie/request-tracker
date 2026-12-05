<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Request;
use Illuminate\Foundation\Http\FormRequest;

class ListRequestsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Request::class);
    }

    /**
     * Optional filters, each by id. They combine with AND.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'state' => ['nullable', 'integer', 'exists:state,state_id'],
            'priority' => ['nullable', 'integer', 'exists:priority,priority_id'],
            'category' => ['nullable', 'integer', 'exists:category,category_id'],
        ];
    }
}
