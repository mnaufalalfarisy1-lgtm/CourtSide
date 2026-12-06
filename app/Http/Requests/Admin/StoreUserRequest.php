<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** [NAUFAL] Akses sudah dijaga middleware role:admin di route. */
class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'phone'    => ['nullable', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'password' => ['required', 'string', 'min:8'],
            'role_id'  => ['required', 'integer', Rule::exists('roles', 'id')],
            'status'   => ['required', Rule::in(User::STATUSES)],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'     => 'Nama wajib diisi.',
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'email.unique'      => 'Email ini sudah terdaftar.',
            'phone.regex'       => 'No. HP hanya boleh berisi angka, spasi, + atau -, panjang 8–20 karakter.',
            'password.required' => 'Password wajib diisi.',
            'password.min'      => 'Password minimal 8 karakter.',
            'role_id.required'  => 'Pilih role pengguna.',
            'role_id.exists'    => 'Role tidak ditemukan.',
            'status.in'         => 'Status tidak valid.',
        ];
    }
}
