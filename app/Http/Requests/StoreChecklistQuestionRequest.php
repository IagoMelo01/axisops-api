<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreChecklistQuestionRequest extends FormRequest
{
    public function authorize()
    {
        return $this->user()->isAdmin();
    }

    public function rules()
    {
        return [
            'checklist_template_id' => 'required|exists:checklist_templates,id',
            'text'                  => 'required|string',
            'order'                 => 'nullable|integer',
            'require_photo_ok'      => 'sometimes|boolean',
            'require_photo_not_ok'  => 'sometimes|boolean',
        ];
    }
}
