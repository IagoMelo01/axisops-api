<?php

namespace App\Http\Requests;

use App\Models\Checklist;
use App\Support\ParsesBase64Photo;
use Illuminate\Foundation\Http\FormRequest;


class StoreChecklistAnswerRequest extends FormRequest
{
    use ParsesBase64Photo;

    public function authorize(): bool
    {
        $checklist = $this->route('checklist')
            ?? Checklist::find($this->input('checklist_id'));

        if (! $checklist) {
            // deixa a validação tratar checklist inexistente
            return true;
        }

        // só quem criou OU ADMIN pode responder
        return $this->user()->isAdmin()
            || $this->user()->id === $checklist->user_id;
    }


    protected function prepareForValidation(): void
    {
        if (! $this->filled('uuid') && is_string($this->input('client_uuid'))) {
            $this->merge(['uuid' => $this->input('client_uuid')]);
        }

        if ($file = $this->convertBase64PhotoToUploadedFile($this->input('photo'))) {
            $this->merge(['photo' => $file]);
            $this->files->set('photo', $file);
        }
    }


    public function rules(): array
    {
        return [
            'uuid'           => 'required|uuid',
            'checklist_id'   => 'required|exists:checklists,id',
            'question_id'    => 'required|exists:checklist_questions,id',
            'answer'         => 'required|in:OK,NOT_OK,DAMAGED,NA',
            'comment'        => 'nullable|string',
            'photo'     => 'nullable|file|mimes:jpg,jpeg,png,webp,heic,heif|max:5120', // 5MB
            'entity_id'      => 'sometimes|integer|exists:entities,id',
        ];
    }
}
