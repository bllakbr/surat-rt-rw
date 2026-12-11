<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class RevokeLetterRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('revoke', $this->route('letterRequest'));
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan pencabutan wajib diisi.',
            'reason.min' => 'Alasan pencabutan minimal 3 karakter.',
            'reason.max' => 'Alasan pencabutan maksimal 1000 karakter.',
        ];
    }
}
