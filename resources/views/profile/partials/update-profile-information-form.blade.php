<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            Informasi Profil
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            Lengkapi data diri Anda. Data ini dipakai untuk membuat surat pengantar.
        </p>
    </header>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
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

        <div>
            <x-input-label for="alamat" value="Alamat" />
            <textarea id="alamat" name="alamat" rows="3" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('alamat', $user->alamat) }}</textarea>
            <x-input-error class="mt-2" :messages="$errors->get('alamat')" />
        </div>

        <div class="grid grid-cols-2 gap-4">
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
        </div>

        <div class="flex items-center gap-4">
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