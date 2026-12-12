@if ($user->isWarga())
    <section id="data-diri" class="scroll-mt-24 rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-4 shadow-[var(--shadow-card)] sm:p-6">
        <header>
            <h2 class="text-lg font-semibold text-ink">Data Diri</h2>
            <p class="mt-1 text-sm leading-6 text-[#66736f]">Lengkapi data diri Anda. Data ini dipakai untuk membuat surat pengantar.</p>
        </header>

        @if (session('status') === 'profile-updated')
            <div class="mt-4 flex items-center gap-2 rounded-xl border border-green-200 bg-green-50 p-3 text-sm font-semibold text-green-800" role="status">
                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                </svg>
                Profil berhasil diperbarui.
            </div>
        @elseif (session('status'))
            <div class="mt-4 rounded-xl border border-green-200 bg-green-50 p-3 text-sm font-semibold text-green-800" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if ($user->verification_status === \App\Enums\UserVerificationStatus::BelumLengkap)
            <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm font-semibold text-red-800" role="alert">
                Profil belum terverifikasi. Lengkapi data profil agar dapat mengajukan surat.
            </div>
        @endif

        <form method="post"
              action="{{ route('profile.update') }}"
              enctype="multipart/form-data"
              data-loading-feedback
              class="mt-5 space-y-6">
            @csrf
            @method('patch')

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="name" value="Nama Lengkap" class="text-[14px] font-semibold" />
                    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
                    <p class="mt-1 text-xs text-[#66736f]">Gunakan nama sesuai identitas.</p>
                    <x-input-error class="mt-2" :messages="$errors->get('name')" />
                </div>

                <div>
                    <x-input-label for="email" value="Email" class="text-[14px] font-semibold" />
                    <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
                    <p class="mt-1 text-xs text-[#66736f]">Gunakan email aktif yang dapat dihubungi.</p>
                    <x-input-error class="mt-2" :messages="$errors->get('email')" />
                </div>

                <div>
                    <x-input-label for="nik" value="NIK (16 angka)" class="text-[14px] font-semibold" />
                    <x-text-input id="nik" name="nik" type="text" inputmode="numeric" maxlength="16" class="mt-1 block w-full" :value="old('nik', $user->nik)" />
                    <p class="mt-1 text-xs text-[#66736f]">Isi tepat 16 digit tanpa spasi.</p>
                    <x-input-error class="mt-2" :messages="$errors->get('nik')" />
                </div>

                <div>
                    <x-input-label for="no_hp" value="Nomor HP" class="text-[14px] font-semibold" />
                    <x-text-input id="no_hp" name="no_hp" type="text" inputmode="tel" class="mt-1 block w-full" :value="old('no_hp', $user->no_hp)" placeholder="081234567890" />
                    <p class="mt-1 text-xs text-[#66736f]">Format 08... atau 628....</p>
                    <x-input-error class="mt-2" :messages="$errors->get('no_hp')" />
                </div>

                <div>
                    <x-input-label for="rt" value="RT" class="text-[14px] font-semibold" />
                    <x-text-input id="rt" name="rt" type="text" inputmode="numeric" maxlength="3" class="mt-1 block w-full" :value="old('rt', $user->rt)" placeholder="003" />
                    <p class="mt-1 text-xs text-[#66736f]">1-3 digit.</p>
                    <x-input-error class="mt-2" :messages="$errors->get('rt')" />
                </div>

                <div>
                    <x-input-label for="rw" value="RW" class="text-[14px] font-semibold" />
                    <x-text-input id="rw" name="rw" type="text" inputmode="numeric" maxlength="3" class="mt-1 block w-full" :value="old('rw', $user->rw)" placeholder="005" />
                    <p class="mt-1 text-xs text-[#66736f]">1-3 digit.</p>
                    <x-input-error class="mt-2" :messages="$errors->get('rw')" />
                </div>

                <div class="sm:col-span-2">
                    <x-input-label for="alamat" value="Alamat" class="text-[14px] font-semibold" />
                    <textarea id="alamat"
                              name="alamat"
                              rows="3"
                              class="mt-1 block w-full rounded-xl border-[#bdcac5] text-base text-ink shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500">{{ old('alamat', $user->alamat) }}</textarea>
                    <p class="mt-1 text-xs text-[#66736f]">Tuliskan alamat lengkap sesuai domisili.</p>
                    <x-input-error class="mt-2" :messages="$errors->get('alamat')" />
                </div>
            </div>

            <div id="dokumen" class="scroll-mt-24 border-t border-[#e4ebe8] pt-5">
                <h3 class="text-base font-semibold text-ink">Dokumen</h3>
                <div class="mt-3">
                    <x-input-label for="ktp" value="Foto KTP (opsional)" class="text-[14px] font-semibold" />
                    <label id="ktp-dropzone"
                           for="ktp"
                           class="mt-2 flex min-h-36 cursor-pointer flex-col items-center justify-center rounded-[var(--radius-card)] border-2 border-dashed border-[#bdcac5] bg-[#f7faf8] px-4 py-5 text-center transition hover:border-brand-500 hover:bg-brand-50">
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-brand-50 text-brand-700" aria-hidden="true">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M12 12v9m0-9l-3 3m3-3l3 3"/>
                            </svg>
                        </span>
                        <span class="mt-2 text-sm font-semibold text-ink">Tarik foto ke sini atau pilih file</span>
                        <span class="mt-1 text-xs text-[#66736f]">JPG, PNG, atau WEBP · Maksimal 2 MB</span>
                        <img id="ktp-preview" alt="Pratinjau Foto KTP" class="mt-3 hidden max-h-48 max-w-full rounded-xl border border-[#dbe5e1] object-contain">
                        <span id="ktp-file-info" class="mt-2 hidden break-all text-xs font-semibold text-brand-700"></span>
                        <span id="ktp-remove"
                              role="button"
                              tabindex="0"
                              class="mt-2 hidden min-h-11 items-center justify-center rounded-xl px-3 text-sm font-semibold text-red-700 hover:bg-red-50">
                            Hapus foto
                        </span>
                    </label>
                    <input id="ktp" name="ktp" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only">
                    <p id="ktp-error" class="mt-2 hidden text-sm font-semibold text-red-700" role="alert"></p>
                    <p class="mt-2 text-xs text-[#66736f]">Foto disimpan privat untuk pemeriksaan pengurus.</p>
                    @if ($user->ktp_path)
                        <p class="mt-2 text-sm font-semibold text-green-700">Foto KTP sudah tersimpan.</p>
                    @endif
                    <x-input-error class="mt-2" :messages="$errors->get('ktp')" />
                </div>
            </div>

            <fieldset id="notifikasi" class="scroll-mt-24 border-t border-[#e4ebe8] pt-5">
                <legend class="text-base font-semibold text-ink">Preferensi Notifikasi</legend>
                <p class="mt-1 text-sm text-[#66736f]">Pilih cara menerima pembaruan pengajuan surat.</p>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <label class="flex min-h-24 cursor-pointer items-start gap-3 rounded-xl border border-[#dbe5e1] p-4 hover:border-brand-500 hover:bg-brand-50">
                        <input type="hidden" name="notification_email_enabled" value="0">
                        <input id="notification_email_enabled"
                               name="notification_email_enabled"
                               type="checkbox"
                               value="1"
                               @checked((bool) old('notification_email_enabled', $user->notification_email_enabled))
                               class="peer sr-only">
                        <span class="mt-0.5 flex h-6 w-11 shrink-0 items-center rounded-full bg-gray-300 p-0.5 transition peer-checked:bg-brand-500 peer-checked:[&>span]:translate-x-5">
                            <span class="h-5 w-5 rounded-full bg-white shadow-sm transition peer-checked:translate-x-5"></span>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-ink">Notifikasi email</span>
                            <span class="mt-1 block text-sm leading-5 text-[#66736f]">Terima email saat status pengajuan berubah.</span>
                        </span>
                    </label>

                    <label class="flex min-h-24 cursor-pointer items-start gap-3 rounded-xl border border-[#dbe5e1] p-4 hover:border-brand-500 hover:bg-brand-50">
                        <input type="hidden" name="notification_in_app_enabled" value="0">
                        <input id="notification_in_app_enabled"
                               name="notification_in_app_enabled"
                               type="checkbox"
                               value="1"
                               @checked((bool) old('notification_in_app_enabled', $user->notification_in_app_enabled))
                               class="peer sr-only">
                        <span class="mt-0.5 flex h-6 w-11 shrink-0 items-center rounded-full bg-gray-300 p-0.5 transition peer-checked:bg-brand-500 peer-checked:[&>span]:translate-x-5">
                            <span class="h-5 w-5 rounded-full bg-white shadow-sm transition peer-checked:translate-x-5"></span>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-ink">Notifikasi dalam aplikasi</span>
                            <span class="mt-1 block text-sm leading-5 text-[#66736f]">Tampilkan notifikasi pada lonceng.</span>
                        </span>
                    </label>
                </div>

                <x-input-error class="mt-2" :messages="$errors->get('notification_email_enabled')" />
                <x-input-error class="mt-2" :messages="$errors->get('notification_in_app_enabled')" />
            </fieldset>

            <div class="flex flex-col-reverse items-stretch gap-3 border-t border-[#e4ebe8] pt-5 sm:flex-row sm:items-center sm:justify-end">
                <button type="submit"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-brand-500 px-5 text-sm font-semibold text-white shadow-[var(--shadow-sm)] hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60">
                    <svg data-loading-spinner class="hidden h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span data-loading-label>Simpan</span>
                </button>
            </div>
        </form>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const input = document.getElementById('ktp');
                const dropzone = document.getElementById('ktp-dropzone');
                const preview = document.getElementById('ktp-preview');
                const fileInfo = document.getElementById('ktp-file-info');
                const removeButton = document.getElementById('ktp-remove');
                const error = document.getElementById('ktp-error');
                let previewUrl = null;

                const clearFile = () => {
                    if (input instanceof HTMLInputElement) {
                        input.value = '';
                    }
                    if (previewUrl) {
                        URL.revokeObjectURL(previewUrl);
                        previewUrl = null;
                    }
                    preview?.classList.add('hidden');
                    fileInfo?.classList.add('hidden');
                    removeButton?.classList.add('hidden');
                    removeButton?.classList.remove('flex');
                    if (fileInfo) {
                        fileInfo.textContent = '';
                    }
                    if (error) {
                        error.textContent = '';
                        error.classList.add('hidden');
                    }
                    dropzone?.classList.remove('border-red-500', 'bg-red-50');
                };

                const showFile = (file) => {
                    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
                    const allowedExtensions = /\.(jpg|jpeg|png|webp)$/i;
                    let message = '';

                    if (!allowedTypes.includes(file.type) || !allowedExtensions.test(file.name)) {
                        message = 'Foto KTP harus berformat JPG, PNG, atau WEBP.';
                    } else if (file.size > 2 * 1024 * 1024) {
                        message = 'Ukuran foto KTP maksimal 2 MB.';
                    }

                    if (message) {
                        clearFile();
                        if (error) {
                            error.textContent = message;
                            error.classList.remove('hidden');
                        }
                        dropzone?.classList.add('border-red-500', 'bg-red-50');
                        return;
                    }

                    if (previewUrl) {
                        URL.revokeObjectURL(previewUrl);
                    }
                    previewUrl = URL.createObjectURL(file);
                    preview.src = previewUrl;
                    preview.classList.remove('hidden');
                    fileInfo.textContent = `${file.name} · ${(file.size / (1024 * 1024)).toFixed(2)} MB`;
                    fileInfo.classList.remove('hidden');
                    removeButton.classList.remove('hidden');
                    removeButton.classList.add('flex');
                    if (error) {
                        error.textContent = '';
                        error.classList.add('hidden');
                    }
                    dropzone?.classList.remove('border-red-500', 'bg-red-50');
                };

                input?.addEventListener('change', () => {
                    const file = input.files?.[0];
                    if (file) {
                        showFile(file);
                    } else {
                        clearFile();
                    }
                });
                removeButton?.addEventListener('click', (event) => {
                    event.preventDefault();
                    event.stopPropagation();
                    clearFile();
                });
                removeButton?.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        clearFile();
                    }
                });
                if (dropzone instanceof HTMLElement) {
                    ['dragenter', 'dragover'].forEach((eventName) => {
                        dropzone.addEventListener(eventName, (event) => {
                            event.preventDefault();
                            dropzone.classList.add('border-brand-500', 'bg-brand-50');
                        });
                    });
                    ['dragleave', 'drop'].forEach((eventName) => {
                        dropzone.addEventListener(eventName, (event) => {
                            event.preventDefault();
                            dropzone.classList.remove('border-brand-500');
                        });
                    });
                    dropzone.addEventListener('drop', (event) => {
                        const file = event.dataTransfer?.files?.[0];
                        if (!file || !(input instanceof HTMLInputElement)) {
                            return;
                        }
                        const transfer = new DataTransfer();
                        transfer.items.add(file);
                        input.files = transfer.files;
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                }
            });
        </script>
    </section>
@else
    <section>
        <header>
            <h2 class="text-lg font-medium text-gray-900">Informasi Profil</h2>
        </header>
        <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">
            @csrf
            @method('patch')
            <div>
                <x-input-label for="name" value="Nama Lengkap" />
                <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required />
                <x-input-error class="mt-2" :messages="$errors->get('name')" />
            </div>
            <div>
                <x-input-label for="email" value="Email" />
                <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required />
                <x-input-error class="mt-2" :messages="$errors->get('email')" />
            </div>
            <div class="md:col-span-2">
                <x-primary-button>Simpan</x-primary-button>
            </div>
        </form>
    </section>
@endif
