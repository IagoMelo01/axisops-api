<?php

namespace App\Http\Requests;

use App\Support\ParsesBase64Photo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

class BulkChecklistAnswerRequest extends FormRequest
{
    use ParsesBase64Photo;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize()
    {
        // só o criador/admin daquela instância pode bulk
        return $this->user()->id === $this->route('checklist')->user_id
            || $this->user()->isAdmin();
    }

    protected function prepareForValidation()
    {
        $answers = $this->input('answers');

        if (! is_array($answers)) {
            return;
        }

        foreach ($answers as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            if (! array_key_exists('photo', $item)) {
                continue;
            }

            if ($file = $this->convertBase64PhotoToUploadedFile($item['photo'])) {
                $answers[$index]['photo'] = $file;
                $files = $this->files->all();
                Arr::set($files, "answers.$index.photo", $file);
                $this->files->replace($files);
            }
        }

        $this->merge(['answers' => $answers]);
    }

    public function rules()
    {
        return [
            'answers'               => 'required|array|min:1',
            'answers.*.question_id' => 'required|exists:checklist_questions,id',
            'answers.*.answer'      => 'required|in:OK,NOT_OK,DAMAGED,NA',
            'answers.*.comment'     => 'nullable|string',
            'answers.*.photo'       => 'nullable|file|mimes:jpg,jpeg,png,webp,heic,heif|max:5120',
            'entity_id'             => 'sometimes|integer|exists:entities,id',
        ];
    }
}
