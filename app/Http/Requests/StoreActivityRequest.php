<?php

namespace App\Http\Requests;

use App\Models\Activity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreActivityRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->filled('uuid') && is_string($this->input('client_uuid'))) {
            $this->merge(['uuid' => $this->input('client_uuid')]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->can('create', Activity::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'uuid' => 'required|uuid',
            'activity_type_id' => 'required|integer|exists:activity_types,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => ['sometimes', Rule::in(Activity::statuses())],
            'priority' => ['sometimes', Rule::in(Activity::priorities())],
            'assigned_user_id' => 'nullable|integer|exists:users,id',
            'vehicle_id' => 'nullable|integer|exists:vehicles,id',
            'contract_id' => 'nullable|integer|exists:contracts,id',
            'checklist_id' => 'nullable|integer|exists:checklists,id',
            'start_at' => 'nullable|date',
            'completed_at' => 'nullable|date',
            'due_at' => 'nullable|date',
            'location_start' => 'nullable|string|max:255',
            'location_end' => 'nullable|string|max:255',
            'mileage_start' => 'nullable|integer|min:0',
            'mileage_end' => 'nullable|integer|min:0',
            'custom_data' => 'nullable|array',
            'completion_data' => 'nullable|array',
            'entity_id' => 'sometimes|integer|exists:entities,id',
        ];
    }
}
