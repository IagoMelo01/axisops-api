<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CancelActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $activity = $this->route('activity');

        return $activity && ($this->user()?->can('update', $activity) ?? false);
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::in(['cancelled'])],
            'completed_at' => 'nullable|date',
            'completion_data' => 'sometimes|nullable|array',
        ];
    }
}
