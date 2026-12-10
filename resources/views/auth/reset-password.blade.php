<x-guest-layout>
    <x-slot name="title">Atur Ulang Kata Sandi</x-slot>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf

        <!-- Token pengaturan ulang kata sandi -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <!-- Alamat email -->
        <div>
            <x-input-label for="email" value="Alamat Email" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Kata sandi -->
        <div class="mt-4">
            <x-input-label for="password" value="Kata Sandi Baru" />
            <x-password-input id="password" class="mt-1" name="password" required autocomplete="new-password" />
            <p class="mt-1 text-xs text-gray-500">Minimal 8 karakter.</p>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Konfirmasi kata sandi -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" value="Konfirmasi Kata Sandi" />

            <x-password-input id="password_confirmation" class="mt-1"
                              name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button>
                Atur Ulang Kata Sandi
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
