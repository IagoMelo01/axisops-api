<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCityRequest extends FormRequest
{
    public function authorize()
    {
        return $this->user()->isAdmin();
    }

    public function rules()
    {
        $id = $this->route('city')->id;
        return [
            'name'    => ['sometimes','required','string','max:255', Rule::unique('cities','name')->ignore($id)],
            'state'   => 'sometimes','required','string','max:2',
            'country' => 'sometimes','required','string','max:255',
        ];
    }
}
