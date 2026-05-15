<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCityRequest extends FormRequest
{
    public function authorize()
    {
        // Apenas ADMIN pode criar cidades
        return $this->user()->isAdmin();
    }

    public function rules()
    {
        return [
            'name'    => 'required|string|max:255|unique:cities,name',
            'state'   => 'required|string|max:2',
            'country' => 'required|string|max:255',
            'entity_id' => [
                Rule::requiredIf(fn () => $this->user()->isSuperAdmin()),
                'nullable',
                'exists:entities,id',
            ],
        ];
    }
}
