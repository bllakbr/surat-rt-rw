<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitLetterRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Pembatasan akses sudah ditangani middleware & policy
        return true;
    }

    public function rules(): array
    {
        return [
            'letter_type_id' => ['required', 'exists:letter_types,id'],
            'purpose'        => ['required', 'string', 'min:10', 'max:500'],
            'attachment'     => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];
    }

    public function attributes(): array
    {
        return [
            'letter_type_id' => 'jenis surat',
            'purpose'        => 'keperluan',
            'attachment'     => 'lampiran',
        ];
    }

    public function messages(): array
    {
        return [
            'letter_type_id.required' => 'Pilih jenis surat yang ingin diajukan.',
            'letter_type_id.exists'   => 'Jenis surat yang dipilih tidak valid.',
            'purpose.required'        => 'Keperluan pengajuan surat wajib diisi.',
            'purpose.min'             => 'Keperluan minimal 10 karakter agar maksud permohonan jelas.',
            'purpose.max'             => 'Keperluan maksimal 500 karakter.',
            'attachment.file'         => 'Lampiran harus berupa berkas yang valid.',
            'attachment.mimes'        => 'Lampiran harus berformat JPG, JPEG, PNG, atau PDF.',
            'attachment.max'          => 'Ukuran lampiran maksimal 2MB (2048 KB).',
        ];
    }
}