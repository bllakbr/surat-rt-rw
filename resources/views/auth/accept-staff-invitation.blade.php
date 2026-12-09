<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600">
        Halo {{ $invitation->user->name }}, silakan buat kata sandi untuk mengaktifkan akun pengurus Anda.
    </div>

    <form method="POST" action="{{ route('staff-invitations.store', ['token' => $token]) }}">
        @csrf

        <div>
            <x-input-label for="password" value="Kata Sandi" />
            <x-text-input id="password" name="password" type="password" required autofocus autocomplete="new-password" class="block w-full mt-1" />
            <x-input-error class="mt-2" :messages="$errors->get('password')" />
        </div>

        <div class="mt-4">
            <x-input-label for="password_confirmation" value="Konfirmasi Kata Sandi" />
            <x-text-input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="block w-full mt-1" />
            <x-input-error class="mt-2" :messages="$errors->get('password_confirmation')" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button>Atur Kata Sandi</x-primary-button>
        </div>
    </form>
</x-guest-layout>
