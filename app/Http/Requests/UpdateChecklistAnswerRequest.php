<?php

namespace App\Http\Requests;

use App\Support\ParsesBase64Photo;
use Illuminate\Foundation\Http\FormRequest;

class UpdateChecklistAnswerRequest extends FormRequest
{
    use ParsesBase64Photo;

    public function authorize()
    {
        $answer = $this->route('answer');

        return $answer && $this->user() && $this->user()->can('update', $answer);
    }

    protected function prepareForValidation(): void
    {
        if ($this->hasFile('photo')) {
            return;
        }

        if ($file = $this->convertBase64PhotoToUploadedFile($this->input('photo'))) {
            $this->merge(['photo' => $file]);
            $this->files->set('photo', $file);
        }
    }

    public function rules()
    {
        return [
            'answer'      => 'sometimes|required|in:OK,NOT_OK,DAMAGED,NA',
            'comment'     => 'nullable|string',
            'photo'       => 'nullable|file|mimes:jpg,jpeg,png,webp,heic,heif|max:5120',
        ];
    }
}
