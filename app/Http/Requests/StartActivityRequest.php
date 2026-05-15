<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StartActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $activity = $this->route('activity');

        return $activity && ($this->user()?->can('update', $activity) ?? false);
    }

    public function rules(): array
    {
        return [
            'start_at' => 'nullable|date',
            'assigned_user_id' => 'sometimes|nullable|integer|exists:users,id',
            'vehicle_id' => 'sometimes|nullable|integer|exists:vehicles,id',
            'mileage_start' => 'sometimes|nullable|integer|min:0',
            'location_start' => 'sometimes|nullable|string|max:255',
            'custom_data' => 'sometimes|nullable|array',
        ];
    }
}
