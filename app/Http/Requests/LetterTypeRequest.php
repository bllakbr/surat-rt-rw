<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LetterTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Akses sudah dijaga middleware role:admin di route.
        return true;
    }

    protected function prepareForValidation(): void
    {
        $additionalFields = $this->input('additional_fields');

        if (is_array($additionalFields)) {
            $additionalFields = array_map(function (mixed $field): mixed {
                if (! is_array($field)) {
                    return $field;
                }

                $field['key'] = Str::slug((string) ($field['label'] ?? ''), '_');

                return $field;
            }, $additionalFields);
        }

        $requiredAttachments = $this->input('required_attachments');

        if (is_array($requiredAttachments)) {
            $requiredAttachments = array_map(function (mixed $attachment): mixed {
                if (! is_array($attachment)) {
                    return $attachment;
                }

                $attachment['key'] = Str::slug((string) ($attachment['label'] ?? ''), '_');

                return $attachment;
            }, $requiredAttachments);
        }

        $this->merge([
            'slug' => Str::slug(str_replace('/', ' ', (string) $this->input('name', ''))),
            'additional_fields' => $additionalFields,
            'required_attachments' => $requiredAttachments,
        ]);
    }

    public function rules(): array
    {
        $letterType = $this->route('letter_type');

        return [
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('letter_types', 'name')->ignore($letterType?->id),
            ],
            'slug' => [
                'required', 'string', 'max:255',
                Rule::unique('letter_types', 'slug')->ignore($letterType?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
            'template_body' => ['nullable', 'string', 'max:20000'],
            'additional_fields' => ['nullable', 'array', 'max:20'],
            'additional_fields.*.key' => ['required', 'alpha_dash:ascii', 'max:100', 'distinct'],
            'additional_fields.*.label' => ['required', 'string', 'max:100'],
            'additional_fields.*.type' => [
                'required',
                Rule::in(['text', 'textarea', 'number', 'date', 'email', 'tel']),
            ],
            'additional_fields.*.required' => ['required', 'boolean'],
            'required_attachments' => ['nullable', 'array', 'max:10'],
            'required_attachments.*.key' => ['required', 'alpha_dash:ascii', 'max:100', 'distinct'],
            'required_attachments.*.label' => ['required', 'string', 'max:150'],
            'validity_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama jenis surat wajib diisi.',
            'name.max' => 'Nama jenis surat maksimal 255 karakter.',
            'name.unique' => 'Nama jenis surat ini sudah ada.',
            'slug.unique' => 'Slug jenis surat ini sudah digunakan.',
            'description.max' => 'Deskripsi maksimal 1000 karakter.',
            'additional_fields.*.key.distinct' => 'Nama field tambahan harus unik.',
            'required_attachments.*.key.distinct' => 'Nama lampiran wajib harus unik.',
            'validity_days.integer' => 'Masa berlaku harus berupa angka.',
            'validity_days.min' => 'Masa berlaku minimal 1 hari.',
            'validity_days.max' => 'Masa berlaku maksimal 3650 hari.',
        ];
    }
}
