<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreChecklistTemplateRequest extends FormRequest
{
    public function authorize()
    {
        // Apenas ADMIN pode criar templates
        return $this->user()->isAdmin();
    }

    public function rules()
    {
        return [
            'name'        => 'required|string|max:255|unique:checklist_templates,name',
            'description' => 'nullable|string',
            'entity_id'   => 'sometimes|integer|exists:entities,id',
        ];
    }
}
