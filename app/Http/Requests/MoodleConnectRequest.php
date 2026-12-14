<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MoodleConnectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isUser();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'token' => ['nullable', 'string', 'min:16', 'max:255'],
            'username' => ['required_without:token', 'nullable', 'string', 'max:100'],
            'password' => ['required_without:token', 'nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'token.min' => 'Format token Moodle tidak valid.',
            'username.required_without' => 'Isi username Moodle atau token Moodle.',
            'password.required_without' => 'Isi password Moodle atau token Moodle.',
        ];
    }
}
