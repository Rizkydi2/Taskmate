<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isUser();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'status' => $this->input('status') ?: 'Belum Dikerjakan',
            'prioritas' => $this->input('prioritas') ?: 'Medium',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:100'],
            'matkul' => ['required', 'string', 'max:100'],
            'deadline' => ['required', 'date'],
            'status' => ['required', Rule::in(Task::STATUSES)],
            'prioritas' => ['required', Rule::in(Task::PRIORITIES)],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'tag' => ['nullable', 'array', 'max:5'],
            'tag.*' => ['string', 'max:30'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required' => 'Judul wajib diisi.',
            'judul.max' => 'Judul maksimal 100 karakter. Persingkat judul.',
            'matkul.required' => 'Mata kuliah wajib diisi.',
            'matkul.max' => 'Mata kuliah maksimal 100 karakter.',
            'deadline.required' => 'Deadline wajib diisi.',
            'deadline.date' => 'Format deadline tidak valid.',
            'status.in' => 'Status tidak valid.',
            'prioritas.in' => 'Prioritas tidak valid.',
            'deskripsi.max' => 'Deskripsi maksimal 500 karakter.',
            'tag.max' => 'Tag maksimal 5 buah. Hapus satu tag terlebih dulu.',
            'tag.*.max' => 'Tag maksimal 30 karakter. Persingkat tag.',
        ];
    }
}
