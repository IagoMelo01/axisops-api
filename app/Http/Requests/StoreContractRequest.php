<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContractRequest extends FormRequest
{
    public function authorize()
    {
        return $this->user()->isAdmin();
    }

    public function rules()
    {
        return [
            'name'           => 'required|string|max:255',
            'address'        => 'required|string',
            'city_id'        => 'required|exists:cities,id',
            'contractor_id'  => 'required|exists:companies,id',
            'contracted_id'  => 'required|exists:companies,id',
            'entity_id'      => [
                Rule::requiredIf(fn () => $this->user()->isSuperAdmin()),
                'nullable',
                'integer',
                'exists:entities,id',
            ],
            'route_additional_fields' => 'nullable|array',
            'route_additional_fields.*.key' => 'required_with:route_additional_fields|string|max:100|distinct',
            'route_additional_fields.*.label' => 'required_with:route_additional_fields|string|max:255',
            'route_additional_fields.*.type' => [
                'required_with:route_additional_fields',
                'string',
                Rule::in(['text', 'number', 'date', 'select']),
            ],
            'route_additional_fields.*.stage' => [
                'required_with:route_additional_fields',
                'string',
                Rule::in(['opening', 'closing', 'both']),
            ],
            'route_additional_fields.*.options' => 'nullable|array',
            'route_additional_fields.*.options.*' => 'string|max:255',
            'route_additional_fields.*.is_required' => 'nullable|boolean',
        ];
    }
}
