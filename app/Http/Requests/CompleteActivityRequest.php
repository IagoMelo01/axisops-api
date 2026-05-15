<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompleteActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $activity = $this->route('activity');

        return $activity && ($this->user()?->can('update', $activity) ?? false);
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::in(['completed'])],
            'completed_at' => 'nullable|date',
            'checklist_id' => 'sometimes|nullable|integer|exists:checklists,id',
            'mileage_end' => 'sometimes|nullable|integer|min:0',
            'location_end' => 'sometimes|nullable|string|max:255',
            'completion_data' => 'sometimes|nullable|array',
        ];
    }
}
