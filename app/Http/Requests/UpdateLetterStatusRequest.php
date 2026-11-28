<?php

namespace App\Http\Requests;

use App\Models\LetterRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLetterStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Hak akses dicek di controller lewat Policy
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([
                LetterRequest::STATUS_DIVERIFIKASI,
                LetterRequest::STATUS_DISETUJUI,
                LetterRequest::STATUS_DITOLAK,
            ])],
            'admin_note' => [
                'nullable',
                'required_if:status,' . LetterRequest::STATUS_DITOLAK,
                'string',
                'max:500',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'status'     => 'status',
            'admin_note' => 'catatan',
        ];
    }

    public function messages(): array
    {
        return [
            'status.required'        => 'Status pengajuan wajib dipilih.',
            'status.in'              => 'Status yang dipilih tidak valid.',
            'admin_note.required_if' => 'Catatan admin wajib diisi ketika menolak pengajuan untuk memberikan alasan kepada warga.',
            'admin_note.max'         => 'Catatan admin maksimal 500 karakter.',
        ];
    }
}