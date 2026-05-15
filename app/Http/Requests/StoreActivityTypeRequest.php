<?php

namespace App\Http\Requests;

use App\Models\ActivityType;
use Illuminate\Foundation\Http\FormRequest;

class StoreActivityTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', ActivityType::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'requires_vehicle' => 'sometimes|boolean',
            'requires_start_mileage' => 'sometimes|boolean',
            'requires_end_mileage' => 'sometimes|boolean',
            'requires_checklist' => 'sometimes|boolean',
            'checklist_template_id' => 'nullable|integer|exists:checklist_templates,id',
            'start_fields' => 'nullable|array',
            'completion_fields' => 'nullable|array',
            'active' => 'sometimes|boolean',
            'entity_id' => 'sometimes|integer|exists:entities,id',
        ];
    }
}
