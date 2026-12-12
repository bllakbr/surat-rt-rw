<?php

namespace App\Http\Requests;

use App\Models\RtRwSetting;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->user()?->isWarga()) {
            return;
        }

        $this->merge([
            'no_hp' => User::normalizePhoneNumber($this->input('no_hp')),
            'rt' => User::normalizeRtRw($this->input('rt')),
            'rw' => User::normalizeRtRw($this->input('rw')),
        ]);
    }

    public function rules(): array
    {
        $user = $this->user();

        // Warga wajib melengkapi data diri; admin boleh mengosongkannya.
        $wajib = $user->isWarga() ? 'required' : 'nullable';
        $rtRules = [$wajib, 'digits_between:1,3'];
        $rwRules = [$wajib, 'digits_between:1,3'];
        $settings = RtRwSetting::current();
        $rtName = User::normalizeRtRw($settings->rt_name);
        $rwName = User::normalizeRtRw($settings->rw_name);

        if ($user->isWarga() && filled($rtName)) {
            $rtRules[] = Rule::in([$rtName]);
        }

        if ($user->isWarga() && filled($rwName)) {
            $rwRules[] = Rule::in([$rwName]);
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'lowercase', 'email', 'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],
            'nik' => [
                $wajib,
                'regex:'.User::NIK_PATTERN,
                function (string $attribute, mixed $value, \Closure $fail) use ($user): void {
                    if (! is_string($value) || User::query()
                        ->where('nik_hash', User::hashNik($value))
                        ->where('id', '!=', $user->id)
                        ->doesntExist()) {
                        return;
                    }

                    $fail('NIK ini sudah terdaftar pada akun lain.');
                },
            ],
            'no_hp' => [
                $wajib,
                'string',
                'regex:/^62[0-9]{9,13}$/',
                'max:20',
                function (string $attribute, mixed $value, \Closure $fail) use ($user): void {
                    if (! is_string($value) || User::query()
                        ->where('no_hp', $value)
                        ->where('id', '!=', $user->id)
                        ->doesntExist()) {
                        return;
                    }

                    $fail('Nomor HP ini sudah terdaftar pada akun lain.');
                },
            ],
            'alamat' => [$wajib, 'string', 'max:500'],
            'rt' => $rtRules,
            'rw' => $rwRules,
            'ktp' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'notification_email_enabled' => ['sometimes', 'boolean'],
            'notification_in_app_enabled' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nik.required' => 'NIK wajib diisi.',
            'nik.regex' => 'NIK harus terdiri dari tepat 16 angka.',
            'nik.unique' => 'NIK ini sudah terdaftar pada akun lain.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.string' => 'Nama lengkap harus berupa teks.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.string' => 'Email harus berupa teks.',
            'email.lowercase' => 'Email harus menggunakan huruf kecil.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'no_hp.string' => 'Nomor HP harus berupa teks.',
            'no_hp.regex' => 'Nomor HP tidak valid. Gunakan format 08... atau 628....',
            'no_hp.max' => 'Nomor HP maksimal 20 karakter.',
            'alamat.required' => 'Alamat wajib diisi.',
            'alamat.string' => 'Alamat harus berupa teks.',
            'alamat.max' => 'Alamat maksimal 500 karakter.',
            'rt.required' => 'RT wajib diisi.',
            'rt.digits_between' => 'RT harus berupa angka 1 sampai 3 digit.',
            'rt.in' => 'RT harus sesuai dengan wilayah pada pengaturan aplikasi.',
            'rw.required' => 'RW wajib diisi.',
            'rw.digits_between' => 'RW harus berupa angka 1 sampai 3 digit.',
            'rw.in' => 'RW harus sesuai dengan wilayah pada pengaturan aplikasi.',
            'ktp.file' => 'Foto KTP harus berupa berkas.',
            'ktp.image' => 'Foto KTP harus berupa gambar.',
            'ktp.mimes' => 'Foto KTP harus berformat JPG, PNG, atau WEBP.',
            'ktp.max' => 'Ukuran foto KTP maksimal 2 MB.',
            'notification_email_enabled.boolean' => 'Preferensi notifikasi email tidak valid.',
            'notification_in_app_enabled.boolean' => 'Preferensi notifikasi dalam aplikasi tidak valid.',
        ];
    }
}
