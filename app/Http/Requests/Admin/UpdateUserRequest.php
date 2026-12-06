<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** [NAUFAL] Mendukung PUT (lengkap) dan PATCH (sebagian). Password kosong = tidak diubah. */
class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => ['sometimes', 'required', 'string', 'max:100'],
            'email'    => ['sometimes', 'required', 'email', 'max:150',
                           Rule::unique('users', 'email')->ignore($this->route('user'))],
            'phone'    => ['nullable', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'password' => ['nullable', 'string', 'min:8'],
            'role_id'  => ['sometimes', 'required', 'integer', Rule::exists('roles', 'id')],
            'status'   => ['sometimes', 'required', Rule::in(User::STATUSES)],
        ];
    }

    public function messages(): array
    {
        return (new StoreUserRequest())->messages();
    }
}
