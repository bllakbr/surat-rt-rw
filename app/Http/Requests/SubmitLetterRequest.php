<?php

namespace App\Http\Requests;

use App\Models\LetterRequest;
use App\Models\LetterType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SubmitLetterRequest extends FormRequest
{
    private bool $letterTypeResolved = false;

    private ?LetterType $resolvedLetterType = null;

    public function authorize(): bool
    {
        // Pembatasan akses sudah ditangani middleware & policy
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'letter_type_id' => ['required', 'exists:letter_types,id'],
            'purpose' => ['required', 'string', 'min:10', 'max:500'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'additional_data' => ['nullable', 'array'],
            'attachments' => ['nullable', 'array'],
            'uploaded_attachment' => [
                'nullable',
                'uuid',
                Rule::exists('temporary_uploads', 'token')
                    ->where('user_id', $this->user()?->id)
                    ->where('attachment_key', 'attachment')
                    ->whereNull('claimed_at'),
            ],
            'uploaded_attachments' => ['nullable', 'array'],
        ];

        $letterType = $this->selectedLetterType();

        if ($letterType === null) {
            return $rules;
        }

        $additionalFields = $letterType->additional_fields ?? [];
        $fieldKeys = array_column($additionalFields, 'key');
        $rules['additional_data'] = $fieldKeys === []
            ? ['nullable', 'array', 'max:0']
            : ['nullable', 'array:'.implode(',', $fieldKeys)];

        foreach ($additionalFields as $field) {
            $key = $field['key'];
            $type = $field['type'] ?? 'text';
            $required = (bool) ($field['required'] ?? false);

            $rules['additional_data.'.$key] = [
                $required ? 'required' : 'nullable',
                match ($type) {
                    'number' => 'numeric',
                    'date' => 'date',
                    'email' => 'email',
                    default => 'string',
                },
                'max:1000',
            ];
        }

        $requiredAttachments = $letterType->required_attachments ?? [];
        $attachmentKeys = array_column($requiredAttachments, 'key');
        $rules['attachments'] = $attachmentKeys === []
            ? ['nullable', 'array', 'max:0']
            : ['nullable', 'array:'.implode(',', $attachmentKeys)];
        $rules['uploaded_attachments'] = $attachmentKeys === []
            ? ['nullable', 'array', 'max:0']
            : ['nullable', 'array:'.implode(',', $attachmentKeys)];

        $existingRequest = $this->route('letterRequest');

        foreach ($requiredAttachments as $requiredAttachment) {
            $key = $requiredAttachment['key'];
            $alreadyUploaded = $existingRequest instanceof LetterRequest
                && $existingRequest->letter_type_id === $letterType->id
                && filled($existingRequest->attachments[$key] ?? null);

            $rules['attachments.'.$key] = [
                $alreadyUploaded ? 'nullable' : 'required_without:uploaded_attachments.'.$key,
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:2048',
            ];
            $rules['uploaded_attachments.'.$key] = [
                $alreadyUploaded ? 'nullable' : 'required_without:attachments.'.$key,
                'uuid',
                Rule::exists('temporary_uploads', 'token')
                    ->where('user_id', $this->user()?->id)
                    ->where('attachment_key', $key)
                    ->whereNull('claimed_at'),
            ];
        }

        return $rules;
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->hasFile('attachment') && $this->filled('uploaded_attachment')) {
                    $validator->errors()->add(
                        'attachment',
                        'Pilih file langsung atau unggah melalui browser, jangan keduanya.',
                    );
                }

                foreach ($this->file('attachments', []) as $key => $file) {
                    if ($file !== null && $this->filled('uploaded_attachments.'.$key)) {
                        $validator->errors()->add(
                            'attachments.'.$key,
                            'Pilih file langsung atau unggah melalui browser, jangan keduanya.',
                        );
                    }
                }

                if ($validator->errors()->has('letter_type_id')) {
                    return;
                }

                $letterType = $this->selectedLetterType();
                $existingRequest = $this->route('letterRequest');

                if (
                    $letterType !== null
                    && ! $letterType->is_active
                    && (! $existingRequest instanceof LetterRequest
                        || $existingRequest->letter_type_id !== $letterType->id)
                ) {
                    $validator->errors()->add(
                        'letter_type_id',
                        'Jenis surat tersebut sedang tidak aktif.',
                    );
                }
            },
        ];
    }

    public function attributes(): array
    {
        $attributes = [
            'letter_type_id' => 'jenis surat',
            'purpose' => 'keperluan',
            'attachment' => 'lampiran',
        ];

        $letterType = $this->selectedLetterType();

        foreach ($letterType?->additional_fields ?? [] as $field) {
            $attributes['additional_data.'.$field['key']] = $field['label'];
        }

        foreach ($letterType?->required_attachments ?? [] as $requiredAttachment) {
            $attributes['attachments.'.$requiredAttachment['key']] = $requiredAttachment['label'];
        }

        return $attributes;
    }

    public function messages(): array
    {
        $messages = [
            'letter_type_id.required' => 'Pilih jenis surat yang ingin diajukan.',
            'letter_type_id.exists' => 'Jenis surat yang dipilih tidak valid.',
            'additional_data.*.required' => 'Field ini wajib diisi.',
            'purpose.required' => 'Keperluan pengajuan surat wajib diisi.',
            'purpose.min' => 'Keperluan minimal 10 karakter agar maksud permohonan jelas.',
            'purpose.max' => 'Keperluan maksimal 500 karakter.',
            'attachment.file' => 'Lampiran harus berupa berkas yang valid.',
            'attachment.mimes' => 'Lampiran harus berformat JPG, JPEG, PNG, atau PDF.',
            'attachment.max' => 'Ukuran lampiran maksimal 2MB (2048 KB).',
        ];

        foreach ($this->selectedLetterType()?->required_attachments ?? [] as $requiredAttachment) {
            $messages['attachments.'.$requiredAttachment['key'].'.required'] =
                'Lampiran '.$requiredAttachment['label'].' wajib diunggah.';
        }

        return $messages;
    }

    private function selectedLetterType(): ?LetterType
    {
        if ($this->letterTypeResolved) {
            return $this->resolvedLetterType;
        }

        $this->letterTypeResolved = true;
        $letterTypeId = $this->input('letter_type_id');

        if (! is_numeric($letterTypeId)) {
            return null;
        }

        $this->resolvedLetterType = LetterType::find((int) $letterTypeId);

        return $this->resolvedLetterType;
    }
}
