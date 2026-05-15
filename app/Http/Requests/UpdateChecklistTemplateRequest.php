<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateChecklistTemplateRequest extends FormRequest
{
    public function authorize()
    {
        // Apenas ADMIN pode atualizar templates
        return $this->user()->isAdmin();
    }

    public function rules()
    {
        $templateId = $this->route('checklistTemplate')->id;

        return [
            'name'        => [
                'sometimes', 'required', 'string', 'max:255',
                Rule::unique('checklist_templates','name')->ignore($templateId)
            ],
            'description' => 'nullable|string',
            'entity_id'   => 'sometimes|integer|exists:entities,id',
        ];
    }
}
