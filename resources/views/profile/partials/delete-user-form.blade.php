<section class="space-y-6">
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            Anonimkan Akun
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            Akun Anda akan dianonimkan: nama, email, NIK, nomor HP, alamat, RT/RW, foto KTP, dan data identitas lainnya akan dihapus dari profil. Pengajuan surat dan arsip surat yang sudah terbit tetap disimpan tanpa identitas pribadi Anda.
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >Anonimkan Akun</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-medium text-gray-900">
                Apakah Anda yakin ingin menganonimkan akun Anda?
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                Akun akan dianonimkan dan tidak dapat digunakan lagi. Pengajuan serta arsip surat yang sudah terbit tetap disimpan tanpa identitas pribadi Anda. Masukkan kata sandi untuk mengonfirmasi.
            </p>

            <div class="mt-6">
                <x-input-label for="password" value="Kata Sandi" class="sr-only" />

                <x-password-input
                    id="password"
                    name="password"
                    class="mt-1 block w-3/4"
                    placeholder="Kata Sandi"
                    autocomplete="current-password"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    Batal
                </x-secondary-button>

                <x-danger-button class="ms-3">
                    Anonimkan Akun
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
