<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateActivityTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $activityType = $this->route('activity_type');

        return $activityType && ($this->user()?->can('update', $activityType) ?? false);
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'requires_vehicle' => 'sometimes|boolean',
            'requires_start_mileage' => 'sometimes|boolean',
            'requires_end_mileage' => 'sometimes|boolean',
            'requires_checklist' => 'sometimes|boolean',
            'checklist_template_id' => 'sometimes|nullable|integer|exists:checklist_templates,id',
            'start_fields' => 'sometimes|nullable|array',
            'completion_fields' => 'sometimes|nullable|array',
            'active' => 'sometimes|boolean',
        ];
    }
}
