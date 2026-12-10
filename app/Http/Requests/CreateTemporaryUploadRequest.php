<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateTemporaryUploadRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'letter_type_id' => ['required', 'integer', 'exists:letter_types,id'],
            'letter_request_id' => ['nullable', 'integer', 'exists:letter_requests,id'],
            'attachment_key' => ['required', 'alpha_dash:ascii', 'max:100'],
            'mime_type' => ['required', Rule::in([
                'image/jpeg',
                'image/png',
                'application/pdf',
            ])],
            'byte_size' => ['required', 'integer', 'min:1', 'max:2097152'],
        ];
    }
}
