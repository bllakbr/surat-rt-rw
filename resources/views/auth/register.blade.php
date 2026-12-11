<x-guest-layout>
    <x-slot name="title">Daftar</x-slot>

    <div class="mb-6">
        <h2 class="text-xl font-bold text-gray-900">Daftar Akun Warga</h2>
        <p class="text-xs text-gray-500 mt-1">Daftarkan akun untuk mengajukan permohonan surat secara mandiri.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <!-- Nama -->
        <div>
            <x-input-label for="name" value="Nama Lengkap" />
            <x-text-input id="name"
                          class="block w-full mt-1 text-sm border-gray-300 rounded-lg shadow-xs focus:border-indigo-500 focus:ring-indigo-500"
                          type="text"
                          name="name"
                          :value="old('name')"
                          placeholder="Contoh: Ahmad Fauzi"
                          required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Alamat email -->
        <div>
            <x-input-label for="email" value="Alamat Email" />
            <x-text-input id="email"
                          class="block w-full mt-1 text-sm border-gray-300 rounded-lg shadow-xs focus:border-indigo-500 focus:ring-indigo-500"
                          type="email"
                          name="email"
                          :value="old('email')"
                          placeholder="nama@email.com"
                          required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Kata sandi -->
        <div>
            <x-input-label for="password" value="Kata Sandi" />
            <x-password-input id="password"
                              class="mt-1 text-sm rounded-lg shadow-xs"
                              name="password"
                              required autocomplete="new-password" />
            <p class="mt-1 text-xs text-gray-500">Minimal 8 karakter.</p>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Konfirmasi kata sandi -->
        <div>
            <x-input-label for="password_confirmation" value="Ulangi Kata Sandi" />
            <x-password-input id="password_confirmation"
                              class="mt-1 text-sm rounded-lg shadow-xs"
                              name="password_confirmation"
                              placeholder="Konfirmasi kata sandi"
                              required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div>
            <label for="privacy_accepted" class="flex items-start gap-3 text-sm text-gray-600">
                <input id="privacy_accepted"
                       name="privacy_accepted"
                       type="checkbox"
                       value="1"
                       @checked(old('privacy_accepted'))
                       required
                       class="mt-0.5 rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                <span>
                    Saya menyetujui <a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="font-semibold text-indigo-600 hover:underline">Kebijakan Privasi</a>
                    dan <a href="{{ route('terms') }}" target="_blank" rel="noopener" class="font-semibold text-indigo-600 hover:underline">Syarat dan Ketentuan</a>.
                </span>
            </label>
            <x-input-error :messages="$errors->get('privacy_accepted')" class="mt-2" />
        </div>

        <div class="pt-2">
            <button type="submit"
                    class="w-full inline-flex justify-center items-center py-2.5 px-4 border border-transparent rounded-lg shadow-sm text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-500 focus:outline-hidden focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition">
                Daftar &rarr;
            </button>
        </div>
    </form>

    <div class="mt-6 text-center text-xs text-gray-600">
        Sudah memiliki akun?
        <a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:text-indigo-500 hover:underline">
            Masuk di sini
        </a>
    </div>

    <div class="p-3 mt-6 text-xs text-gray-500 border border-gray-100 rounded-lg bg-gray-50">
        <span class="font-semibold text-gray-700">Catatan:</span>
        Setelah mendaftar, silakan lengkapi NIK, nomor HP, alamat, dan nomor RT/RW di menu <strong>Profil Saya</strong> sebelum mengajukan permohonan surat.
    </div>
</x-guest-layout>
