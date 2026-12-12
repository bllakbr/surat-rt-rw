@if ($user->isWarga())
    <section id="zona-berbahaya" class="scroll-mt-24 rounded-[var(--radius-card)] border border-red-200 bg-white p-4 shadow-[var(--shadow-card)] sm:p-6">
        <header>
            <h2 class="text-lg font-semibold text-red-800">Zona Berbahaya</h2>
            <p class="mt-2 text-sm leading-6 text-[#66736f]">
                Akun Anda akan dianonimkan: nama, email, NIK, nomor HP, alamat, RT/RW, foto KTP, dan data identitas lainnya akan dihapus dari profil. Pengajuan surat dan arsip surat yang sudah terbit tetap disimpan tanpa identitas pribadi Anda.
            </p>
        </header>

        <button id="open-delete-dialog"
                type="button"
                class="mt-4 inline-flex min-h-11 items-center justify-center rounded-xl border border-red-600 bg-white px-4 text-sm font-semibold text-red-700 hover:bg-red-50">
            Anonimkan Akun
        </button>

        <dialog id="confirm-user-deletion-dialog"
                class="w-[min(560px,calc(100vw-32px))] max-w-lg rounded-[var(--radius-card)] border border-red-200 bg-white p-0 text-ink shadow-[var(--shadow-lg)] backdrop:bg-[rgba(23,33,31,.55)] backdrop:backdrop-blur-sm">
            <form method="post" action="{{ route('profile.destroy') }}" class="p-5 sm:p-6">
                @csrf
                @method('delete')

                <h2 class="text-lg font-semibold text-red-800">Apakah Anda yakin ingin menganonimkan akun Anda?</h2>
                <p class="mt-2 text-sm leading-6 text-[#66736f]">
                    Akun akan dianonimkan dan tidak dapat digunakan lagi. Pengajuan serta arsip surat yang sudah terbit tetap disimpan tanpa identitas pribadi Anda. Masukkan kata sandi untuk mengonfirmasi.
                </p>

                <div class="mt-5">
                    <x-input-label for="password" value="Kata Sandi" class="text-[14px] font-semibold" />
                    <x-password-input
                        id="password"
                        name="password"
                        class="mt-1 block w-full"
                        placeholder="Kata Sandi"
                        autocomplete="current-password"
                    />
                    <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
                </div>

                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button id="close-delete-dialog"
                            type="button"
                            class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#bdcac5] px-4 text-sm font-semibold text-[#66736f] hover:bg-brand-50">
                        Batal
                    </button>
                    <button type="submit"
                            class="inline-flex min-h-11 items-center justify-center rounded-xl bg-red-600 px-4 text-sm font-semibold text-white hover:bg-red-700">
                        Anonimkan Akun
                    </button>
                </div>
            </form>
        </dialog>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const trigger = document.getElementById('open-delete-dialog');
                const dialog = document.getElementById('confirm-user-deletion-dialog');
                const closeButton = document.getElementById('close-delete-dialog');

                trigger?.addEventListener('click', () => {
                    if (dialog instanceof HTMLDialogElement) {
                        dialog.showModal();
                    }
                });
                closeButton?.addEventListener('click', () => {
                    if (dialog instanceof HTMLDialogElement) {
                        dialog.close();
                    }
                });
                dialog?.addEventListener('close', () => {
                    trigger?.focus();
                });
                dialog?.addEventListener('click', (event) => {
                    if (event.target === dialog) {
                        dialog.close();
                    }
                });
                @if ($errors->userDeletion->isNotEmpty())
                    if (dialog instanceof HTMLDialogElement) {
                        dialog.showModal();
                    }
                @endif
            });
        </script>
    </section>
@else
    <section class="space-y-6">
        <header>
            <h2 class="text-lg font-medium text-gray-900">Anonimkan Akun</h2>
            <p class="mt-1 text-sm text-gray-600">Akun Anda akan dianonimkan: nama, email, NIK, nomor HP, alamat, RT/RW, foto KTP, dan data identitas lainnya akan dihapus dari profil.</p>
        </header>
        <x-danger-button
            x-data=""
            x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
        >Anonimkan Akun</x-danger-button>
        <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
            <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
                @csrf
                @method('delete')
                <h2 class="text-lg font-medium text-gray-900">Apakah Anda yakin ingin menganonimkan akun Anda?</h2>
                <p class="mt-1 text-sm text-gray-600">Masukkan kata sandi untuk mengonfirmasi.</p>
                <div class="mt-6">
                    <x-input-label for="password" value="Kata Sandi" class="sr-only" />
                    <x-password-input id="password" name="password" class="mt-1 block w-3/4" placeholder="Kata Sandi" autocomplete="current-password" />
                    <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
                </div>
                <div class="mt-6 flex justify-end">
                    <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                    <x-danger-button class="ms-3">Anonimkan Akun</x-danger-button>
                </div>
            </form>
        </x-modal>
    </section>
@endif
