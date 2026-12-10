<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Mendukung form registrasi frontend baru (email, phone, password)
     * maupun format nama + konfirmasi password (kompatibel SRS FR-01 AC1).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:filter', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'required_without:nama', 'regex:/^\+?[0-9\s-]{8,15}$/'],
            'password' => ['required', 'string', 'min:8'],
            'password_confirmation' => ['nullable', 'same:password'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.max' => 'Nama lengkap maksimal 255 karakter.',
            'email.required' => 'Masukkan alamat email yang valid',
            'email.email' => 'Masukkan alamat email yang valid',
            'email.unique' => 'Email sudah terdaftar.',
            'phone.required_without' => 'Masukkan nomor HP yang valid',
            'phone.regex' => 'Masukkan nomor HP yang valid',
            'password.required' => 'Minimal 8 karakter',
            'password.min' => 'Minimal 8 karakter',
            'password_confirmation.same' => 'Konfirmasi password tidak sama.',
        ];
    }
}
