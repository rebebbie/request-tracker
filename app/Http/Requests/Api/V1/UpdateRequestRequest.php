<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRequestRequest extends FormRequest
{
    // permission depends on the request and the target state, so RequestWorkflow::changeState()
    // checks it after the controller's 404 lookup
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Only state changes for now. Any field edits added later must use the agent-only
     * 'update' policy, not 'changeState'.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'state_id' => ['required', 'integer', 'exists:state,state_id'],
            // RequestWorkflow requires it when moving In Progress -> On Hold
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
