<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCompanyRequest extends FormRequest
{
    public function authorize()
    {
        // Apenas admin pode criar empresas:
        return $this->user()->isAdmin();
    }

    public function rules()
    {
        return [
            'name'   => 'required|string|max:255',
            'tax_id' => 'required|string|unique:companies,tax_id',
            'address'=> 'nullable|string|max:500',
            'entity_id' => [
                Rule::requiredIf(fn () => $this->user()->isSuperAdmin()),
                'nullable',
                'exists:entities,id',
            ],
        ];
    }
}
