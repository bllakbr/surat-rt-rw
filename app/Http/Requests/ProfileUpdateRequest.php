<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function rules(): array
    {
        $user = $this->user();

        // Warga wajib melengkapi data diri; admin boleh mengosongkannya.
        $wajib = $user->isWarga() ? 'required' : 'nullable';

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'lowercase', 'email', 'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],
            'nik' => [
                $wajib, 'digits:16',
                Rule::unique(User::class)->ignore($user->id),
            ],
            'no_hp' => [$wajib, 'regex:/^(\+62|62|0)[0-9]{8,13}$/'],
            'alamat' => [$wajib, 'string', 'max:500'],
            'rt' => [$wajib, 'digits_between:1,3'],
            'rw' => [$wajib, 'digits_between:1,3'],
        ];
    }

    public function messages(): array
    {
        return [
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus berisi tepat 16 angka.',
            'nik.unique' => 'NIK ini sudah terdaftar pada akun lain.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'no_hp.regex' => 'Nomor HP tidak valid. Contoh: 081234567890.',
            'alamat.required' => 'Alamat wajib diisi.',
            'alamat.max' => 'Alamat maksimal 500 karakter.',
            'rt.required' => 'RT wajib diisi.',
            'rt.digits_between' => 'RT harus berupa angka 1 sampai 3 digit.',
            'rw.required' => 'RW wajib diisi.',
            'rw.digits_between' => 'RW harus berupa angka 1 sampai 3 digit.',
        ];
    }
}
