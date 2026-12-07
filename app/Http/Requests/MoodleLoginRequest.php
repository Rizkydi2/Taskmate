<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MoodleLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.required' => 'Username Moodle wajib diisi.',
            'password.required' => 'Password Moodle wajib diisi.',
        ];
    }
}
