<x-guest-layout>
    <x-slot name="title">Lupa Kata Sandi</x-slot>

    <div class="mb-6">
        <h2 class="text-xl font-semibold text-gray-900">Lupa Kata Sandi?</h2>
        <p class="text-xs text-gray-500 mt-1">
            Masukkan alamat email yang terdaftar, dan kami akan mengirimkan tautan untuk mengatur ulang kata sandi Anda.
        </p>
    </div>

    <!-- Status sesi -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <!-- Alamat email -->
        <div>
            <x-input-label for="email" value="Alamat Email" />
            <x-text-input id="email"
                          class="block w-full mt-1 text-sm border-gray-300 rounded-lg shadow-xs focus:border-indigo-500 focus:ring-indigo-500"
                          type="email"
                          name="email"
                          :value="old('email')"
                          placeholder="nama@email.com"
                          required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="pt-2">
            <button type="submit"
                    class="w-full inline-flex justify-center items-center py-2.5 px-4 border border-transparent rounded-lg shadow-sm text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-500 transition">
                Kirim Tautan Reset Kata Sandi &rarr;
            </button>
        </div>
    </form>

    <div class="mt-6 text-center text-xs text-gray-600">
        <a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:underline">
            &larr; Kembali ke halaman Masuk
        </a>
    </div>
</x-guest-layout>
