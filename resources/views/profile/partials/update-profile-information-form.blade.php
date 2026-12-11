<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            Informasi Profil
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            Lengkapi data diri Anda. Data ini dipakai untuk membuat surat pengantar.
        </p>

        @if ($user->isWarga())
            <div class="mt-3">
                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full {{ $user->verification_status->badgeClasses() }}">
                    {{ $user->verification_status->label() }}
                </span>
                @if ($user->verification_rejected_reason)
                    <p class="mt-2 text-sm text-red-700">{{ $user->verification_rejected_reason }}</p>
                @endif
            </div>

            @if ($user->verification_status === \App\Enums\UserVerificationStatus::BelumLengkap)
                <div class="p-4 mt-4 text-base text-yellow-800 border border-yellow-200 rounded-md bg-yellow-50" role="alert">
                    Profil Anda belum lengkap. Lengkapi data diri agar dapat mengajukan surat.
                </div>
            @endif
        @endif
    </header>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="grid grid-cols-1 gap-6 mt-6 md:grid-cols-2">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" value="Nama Lengkap" />
            <x-text-input id="name" name="name" type="text" class="block w-full mt-1" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" name="email" type="email" class="block w-full mt-1" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />
        </div>

        <div>
            <x-input-label for="nik" value="NIK (16 angka)" />
            <x-text-input id="nik" name="nik" type="text" inputmode="numeric" maxlength="16" class="block w-full mt-1" :value="old('nik', $user->nik)" />
            <x-input-error class="mt-2" :messages="$errors->get('nik')" />
        </div>

        <div>
            <x-input-label for="no_hp" value="Nomor HP" />
            <x-text-input id="no_hp" name="no_hp" type="text" inputmode="tel" class="block w-full mt-1" :value="old('no_hp', $user->no_hp)" placeholder="081234567890" />
            <x-input-error class="mt-2" :messages="$errors->get('no_hp')" />
        </div>

        <div class="md:col-span-2">
            <x-input-label for="alamat" value="Alamat" />
            <textarea id="alamat" name="alamat" rows="3" class="block w-full mt-1 text-base border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500">{{ old('alamat', $user->alamat) }}</textarea>
            <x-input-error class="mt-2" :messages="$errors->get('alamat')" />
        </div>

        <div>
            <x-input-label for="rt" value="RT" />
            <x-text-input id="rt" name="rt" type="text" inputmode="numeric" maxlength="3" class="block w-full mt-1" :value="old('rt', $user->rt)" placeholder="003" />
            <x-input-error class="mt-2" :messages="$errors->get('rt')" />
        </div>

        <div>
            <x-input-label for="rw" value="RW" />
            <x-text-input id="rw" name="rw" type="text" inputmode="numeric" maxlength="3" class="block w-full mt-1" :value="old('rw', $user->rw)" placeholder="005" />
            <x-input-error class="mt-2" :messages="$errors->get('rw')" />
        </div>

        @if ($user->isWarga())
            <div class="md:col-span-2">
                <x-input-label for="ktp" value="Foto KTP (opsional)" />
                <input id="ktp" name="ktp" type="file" accept="image/jpeg,image/png,image/webp"
                       class="block w-full mt-1 text-base text-gray-600 border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500">
                <p class="mt-1 text-sm text-gray-500">JPG, PNG, atau WEBP. Maksimal 2 MB. Foto disimpan privat untuk pemeriksaan pengurus.</p>
                @if ($user->ktp_path)
                    <p class="mt-1 text-sm text-green-700">Foto KTP sudah tersimpan.</p>
                @endif
                <x-input-error class="mt-2" :messages="$errors->get('ktp')" />
            </div>
        @endif

        <fieldset class="md:col-span-2">
            <legend class="text-base font-medium text-gray-900">Preferensi Notifikasi</legend>
            <p class="mt-1 text-sm text-gray-600">Pilih cara menerima pembaruan pengajuan surat.</p>

            <div class="grid gap-4 mt-4 sm:grid-cols-2">
                <label class="flex items-start gap-3 p-4 border border-gray-200 rounded-md">
                    <input type="hidden" name="notification_email_enabled" value="0">
                    <input id="notification_email_enabled" name="notification_email_enabled" type="checkbox" value="1"
                           @checked((bool) old('notification_email_enabled', $user->notification_email_enabled))
                           class="mt-1 border-gray-300 rounded text-indigo-600 focus:ring-indigo-500">
                    <span>
                        <span class="block text-sm font-medium text-gray-900">Notifikasi email</span>
                        <span class="block mt-1 text-sm text-gray-500">Terima email saat status pengajuan berubah atau ada pengajuan baru.</span>
                    </span>
                </label>

                <label class="flex items-start gap-3 p-4 border border-gray-200 rounded-md">
                    <input type="hidden" name="notification_in_app_enabled" value="0">
                    <input id="notification_in_app_enabled" name="notification_in_app_enabled" type="checkbox" value="1"
                           @checked((bool) old('notification_in_app_enabled', $user->notification_in_app_enabled))
                           class="mt-1 border-gray-300 rounded text-indigo-600 focus:ring-indigo-500">
                    <span>
                        <span class="block text-sm font-medium text-gray-900">Notifikasi dalam aplikasi</span>
                        <span class="block mt-1 text-sm text-gray-500">Tampilkan notifikasi pada lonceng dan badge belum dibaca.</span>
                    </span>
                </label>
            </div>

            <x-input-error class="mt-2" :messages="$errors->get('notification_email_enabled')" />
            <x-input-error class="mt-2" :messages="$errors->get('notification_in_app_enabled')" />
        </fieldset>

        <div class="flex items-center gap-4 md:col-span-2">
            <x-primary-button>Simpan</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600"
                >Tersimpan.</p>
            @endif
        </div>
    </form>
</section>