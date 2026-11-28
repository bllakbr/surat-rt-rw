<x-guest-layout>
    <div class="mb-6">
        <h2 class="text-xl font-bold text-gray-900">Masuk ke Akun</h2>
        <p class="text-xs text-gray-500 mt-1">Gunakan akun pengurus atau warga Anda untuk melanjutkan.</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" value="Alamat Email" />
            <x-text-input id="email"
                          class="block w-full mt-1 text-sm border-gray-300 rounded-lg shadow-xs focus:border-indigo-500 focus:ring-indigo-500"
                          type="email"
                          name="email"
                          :value="old('email')"
                          placeholder="nama@email.com"
                          required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="password" value="Kata Sandi" />
                @if (Route::has('password.request'))
                    <a class="text-xs font-medium text-indigo-600 hover:text-indigo-500 hover:underline" href="{{ route('password.request') }}">
                        Lupa kata sandi?
                    </a>
                @endif
            </div>

            <x-text-input id="password"
                          class="block w-full mt-1 text-sm border-gray-300 rounded-lg shadow-xs focus:border-indigo-500 focus:ring-indigo-500"
                          type="password"
                          name="password"
                          placeholder="••••••••"
                          required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="flex items-center">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="text-indigo-600 border-gray-300 rounded shadow-xs focus:ring-indigo-500" name="remember">
                <span class="text-xs text-gray-600 ms-2">Ingat saya di perangkat ini</span>
            </label>
        </div>

        <div class="pt-2">
            <button type="submit"
                    class="w-full inline-flex justify-center items-center py-2.5 px-4 border border-transparent rounded-lg shadow-sm text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-500 focus:outline-hidden focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition">
                Masuk Sekarang &rarr;
            </button>
        </div>
    </form>

    <div class="mt-6 text-center text-xs text-gray-600">
        Belum memiliki akun warga?
        <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:text-indigo-500 hover:underline">
            Daftar Akun Baru
        </a>
    </div>

    {{-- Kotak Bantuan Akun Demo --}}
    <div class="pt-6 mt-6 border-t border-gray-100">
        <div class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider mb-2">Akun Uji Coba (Demo):</div>
        <div class="grid grid-cols-2 gap-2 text-[11px]">
            <div class="p-2.5 rounded-lg bg-indigo-50/70 border border-indigo-100">
                <span class="block font-bold text-indigo-900">Admin (Pengurus):</span>
                <span class="text-gray-600">admin@suratrt.test</span><br>
                <span class="text-gray-500">pass:</span> <span class="font-mono font-semibold text-gray-800">admin12345</span>
            </div>
            <div class="p-2.5 rounded-lg bg-green-50/70 border border-green-100">
                <span class="block font-bold text-green-900">Warga (Pemohon):</span>
                <span class="text-gray-600">tes@contoh.com</span><br>
                <span class="text-gray-500">pass:</span> <span class="font-mono font-semibold text-gray-800">password123</span>
            </div>
        </div>
    </div>
</x-guest-layout>
