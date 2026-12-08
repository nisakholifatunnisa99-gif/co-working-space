<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ResetStaffPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function messages(): array
    {
        return [
            'password.required' => 'Password baru staf wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru staf tidak cocok.',
            'password.min' => 'Password baru minimal terdiri dari 8 karakter.',
        ];
    }
}
