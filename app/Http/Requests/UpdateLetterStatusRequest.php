<?php

namespace App\Http\Requests;

use App\Enums\LetterRequestStatus;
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
            'status' => [
                'required',
                Rule::enum(LetterRequestStatus::class)->only([
                    LetterRequestStatus::SedangDitinjau,
                    LetterRequestStatus::PerluPerbaikan,
                    LetterRequestStatus::Disetujui,
                    LetterRequestStatus::Selesai,
                    LetterRequestStatus::Ditolak,
                ]),
            ],
            'admin_note' => [
                'nullable',
                'required_if:status,'.LetterRequestStatus::PerluPerbaikan->value.','.
                    LetterRequestStatus::Ditolak->value,
                'string',
                'max:500',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'status' => 'status',
            'admin_note' => 'catatan',
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status pengajuan wajib dipilih.',
            'status.enum' => 'Status yang dipilih tidak valid.',
            'admin_note.required_if' => 'Catatan admin wajib diisi ketika meminta perbaikan atau menolak pengajuan.',
            'admin_note.max' => 'Catatan admin maksimal 500 karakter.',
        ];
    }
}
