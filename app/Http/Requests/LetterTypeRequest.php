<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LetterTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Akses sudah dijaga middleware role:admin di route.
        return true;
    }

    public function rules(): array
    {
        // Saat tambah: null. Saat ubah: model jenis surat yang sedang diedit.
        $letterType = $this->route('letter_type');

        return [
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('letter_types', 'name')->ignore($letterType?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama jenis surat wajib diisi.',
            'name.max' => 'Nama jenis surat maksimal 255 karakter.',
            'name.unique' => 'Nama jenis surat ini sudah ada.',
            'description.max' => 'Deskripsi maksimal 1000 karakter.',
        ];
    }
}
