<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Ubah username / email sendiri (Laravel Breeze, disesuaikan: minimal salah satu harus diisi). */
class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $id = $this->user()->id;

        return [
            'username' => ['nullable', 'required_without:email', 'string', 'max:255', 'alpha_dash', Rule::unique(User::class)->ignore($id)],
            'email'    => ['nullable', 'required_without:username', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($id)],
        ];
    }

    public function messages(): array
    {
        return [
            'username.required_without' => 'Isi username atau email (minimal salah satu).',
            'email.required_without'    => 'Isi username atau email (minimal salah satu).',
            'username.alpha_dash'       => 'Username hanya boleh huruf, angka, strip, dan underscore.',
            'username.unique'           => 'Username sudah dipakai akun lain.',
            'email.unique'              => 'Email sudah dipakai akun lain.',
        ];
    }
}
