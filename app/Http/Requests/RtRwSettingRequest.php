<?php

namespace App\Http\Requests;

use App\Services\LetterNumberGenerator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class RtRwSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rt_name' => ['required', 'string', 'max:100'],
            'rw_name' => ['required', 'string', 'max:100'],
            'kelurahan' => ['required', 'string', 'max:150'],
            'kecamatan' => ['required', 'string', 'max:150'],
            'kota' => ['required', 'string', 'max:150'],
            'provinsi' => ['required', 'string', 'max:150'],
            'secretariat_address' => ['required', 'string', 'max:1000'],
            'postal_code' => ['required', 'string', 'max:10'],
            'whatsapp' => ['required', 'string', 'max:30'],
            'service_hours' => ['nullable', 'string', 'max:100'],
            'rt_signer_name' => ['required', 'string', 'max:150'],
            'rt_signer_position' => ['required', 'string', 'max:100'],
            'rw_signer_name' => ['nullable', 'required_with:rw_signer_position', 'string', 'max:150'],
            'rw_signer_position' => ['nullable', 'required_with:rw_signer_name', 'string', 'max:100'],
            'signature' => [
                'nullable',
                File::image()->types(['png'])->max(2048),
            ],
            'stamp' => [
                'nullable',
                File::image()->types(['png'])->max(2048),
            ],
            'logo' => [
                'nullable',
                File::image()->types(['png', 'jpg', 'jpeg', 'webp'])->max(2048),
            ],
            'letter_number_format' => [
                'required',
                'string',
                'max:80',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_string($value) || ! LetterNumberGenerator::isValidFormat($value)) {
                        $fail('Format penomoran tidak valid.');
                    }
                },
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'rt_name' => 'nama RT',
            'rw_name' => 'nama RW',
            'kelurahan' => 'kelurahan/desa',
            'kecamatan' => 'kecamatan',
            'kota' => 'kota/kabupaten',
            'provinsi' => 'provinsi',
            'secretariat_address' => 'alamat sekretariat',
            'postal_code' => 'kode pos',
            'whatsapp' => 'kontak WhatsApp',
            'service_hours' => 'jam layanan',
            'rt_signer_name' => 'nama penandatangan RT',
            'rt_signer_position' => 'jabatan penandatangan RT',
            'rw_signer_name' => 'nama penandatangan RW',
            'rw_signer_position' => 'jabatan penandatangan RW',
            'signature' => 'TTD',
            'stamp' => 'stempel',
            'logo' => 'logo',
            'letter_number_format' => 'format penomoran surat',
        ];
    }
}
