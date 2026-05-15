<?php

namespace App\Http\Requests;

use App\Models\Entity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEntityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $entity = $this->route('entity');

        return $entity && ($this->user()?->can('update', $entity) ?? false);
    }

    public function rules(): array
    {
        $entity = $this->route('entity');

        return [
            'name'      => 'sometimes|required|string|max:255',
            'slug'      => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('entities', 'slug')->ignore($entity?->id),
            ],
            'is_active' => 'sometimes|boolean',
        ];
    }
}
