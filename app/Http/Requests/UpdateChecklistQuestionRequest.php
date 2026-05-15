<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateChecklistQuestionRequest extends FormRequest
{
    public function authorize()
    {
        return $this->user()->isAdmin();
    }

    public function rules()
    {
        return [
            'text'                  => 'sometimes|required|string',
            'order'                 => 'nullable|integer',
            'require_photo_ok'      => 'sometimes|boolean',
            'require_photo_not_ok'  => 'sometimes|boolean',
        ];
    }
}
