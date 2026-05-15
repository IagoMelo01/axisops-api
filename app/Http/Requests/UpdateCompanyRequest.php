<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanyRequest extends FormRequest
{
    public function authorize()
    {
        // Apenas admin da empresa pode atualizar:
        return $this->user()->isAdmin();
    }

    public function rules()
    {
        return [
            'name'   => 'sometimes|required|string|max:255',
            'tax_id' => [
                'sometimes','required','string',
                Rule::unique('companies','tax_id')->ignore($this->route('company')->id),
            ],
            'address'=> 'nullable|string|max:500',
        ];
    }
}
