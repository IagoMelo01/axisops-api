<?php

// app/Http/Requests/UpdateUserRequest.php
namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize()
    {
        // Só ADMIN pode atualizar usuários
        return $this->user()->isAdmin();
    }

    public function rules()
    {
        $userId = $this->route('user')->id;

        return [
            'name'     => 'sometimes|required|string|max:255',
            'email'    => [
                'sometimes','required','email',
                Rule::unique('users','email')->ignore($userId),
            ],
            'password' => 'nullable|string|min:6|confirmed',
            'role'     => ['sometimes', 'required', Rule::in(UserRole::values())],
            'entity_id' => [
                Rule::requiredIf(fn () => $this->user()->isSuperAdmin() && $this->has('entity_id')),
                'nullable',
                'exists:entities,id',
            ],
            'company_id' => [
                'nullable',
                'exists:companies,id',
            ],
        ];
    }
}
