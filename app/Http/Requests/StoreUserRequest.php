<?php

// app/Http/Requests/StoreUserRequest.php
namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize()
    {
        // Só ADMIN pode criar usuários
        return $this->user()->isAdmin();
    }

    public function rules()
    {
        return [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'role'     => ['required', Rule::in(UserRole::values())],
            'entity_id' => [
                Rule::requiredIf(fn () => $this->user()->isSuperAdmin()),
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
