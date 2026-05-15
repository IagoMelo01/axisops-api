<?php

namespace App\Http\Requests;

use App\Models\Activity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $activity = $this->route('activity');

        return $activity && ($this->user()?->can('update', $activity) ?? false);
    }

    public function rules(): array
    {
        return [
            'activity_type_id' => 'sometimes|required|integer|exists:activity_types,id',
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'status' => ['sometimes', Rule::in(Activity::statuses())],
            'priority' => ['sometimes', Rule::in(Activity::priorities())],
            'assigned_user_id' => 'sometimes|nullable|integer|exists:users,id',
            'vehicle_id' => 'sometimes|nullable|integer|exists:vehicles,id',
            'contract_id' => 'sometimes|nullable|integer|exists:contracts,id',
            'checklist_id' => 'sometimes|nullable|integer|exists:checklists,id',
            'start_at' => 'sometimes|nullable|date',
            'completed_at' => 'sometimes|nullable|date',
            'due_at' => 'sometimes|nullable|date',
            'location_start' => 'sometimes|nullable|string|max:255',
            'location_end' => 'sometimes|nullable|string|max:255',
            'mileage_start' => 'sometimes|nullable|integer|min:0',
            'mileage_end' => 'sometimes|nullable|integer|min:0',
            'custom_data' => 'sometimes|nullable|array',
            'completion_data' => 'sometimes|nullable|array',
        ];
    }
}
