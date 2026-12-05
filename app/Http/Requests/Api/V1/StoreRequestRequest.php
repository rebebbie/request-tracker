<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Request;
use Illuminate\Foundation\Http\FormRequest;

class StoreRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Request::class);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:240'],
            'description' => ['required', 'string'],
            'category_id' => ['required', 'integer', 'exists:category,category_id'],
            'priority_id' => ['sometimes', 'integer', 'exists:priority,priority_id'],
        ];
    }
}
