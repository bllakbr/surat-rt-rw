<x-app-layout>
    <x-slot name="title">Tambah Pengurus</x-slot>

    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Tambah Pengurus</h2>
    </x-slot>

    <div class="py-12">
        <x-page-container class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="p-6 space-y-5 bg-white shadow-sm sm:rounded-lg">
                <div>
                    <h3 class="text-lg font-medium text-gray-900">Promosikan warga terdaftar</h3>
                    <p class="mt-1 text-sm text-gray-600">Cari warga menggunakan nama, email, atau NIK.</p>
                </div>

                <form method="GET" action="{{ route('admin.staff.create') }}" class="flex gap-2">
                    <x-text-input name="search" value="{{ $search }}" placeholder="Nama, email, atau NIK"
                                  class="block w-full" aria-label="Cari warga" />
                    <x-primary-button>Cari</x-primary-button>
                </form>

                @if ($errors->has('identifier'))
                    <x-input-error :messages="$errors->get('identifier')" />
                    <x-input-error :messages="$errors->get('position')" />
                @endif

                @if ($search !== '')
                    <div class="space-y-3">
                        @forelse ($residents as $resident)
                            <div class="flex flex-wrap items-center justify-between gap-3 p-3 border rounded-md">
                                <div>
                                    <div class="font-medium text-gray-900">{{ $resident->name }}</div>
                                    <div class="text-sm text-gray-500">{{ $resident->email }} · NIK: {{ $resident->maskedNik() ?: '-' }}</div>
                                </div>
                                <form method="POST" action="{{ route('admin.staff.promote') }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <input type="hidden" name="identifier" value="{{ $resident->email }}">
                                    <input name="position" required maxlength="100" placeholder="Jabatan"
                                           aria-label="Jabatan untuk {{ $resident->name }}"
                                           class="w-36 rounded-[var(--radius-input)] border-gray-300 text-base shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500">
                                    <x-primary-button>Promosikan</x-primary-button>
                                </form>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">Warga tidak ditemukan.</p>
                        @endforelse
                    </div>
                @endif
            </section>

            <section class="p-6 space-y-5 bg-white shadow-sm sm:rounded-lg">
                <div>
                    <h3 class="text-lg font-medium text-gray-900">Buat akun pengurus baru</h3>
                    <p class="mt-1 text-sm text-gray-600">Pengurus akan menerima tautan untuk mengatur kata sandi. Tautan berlaku 48 jam.</p>
                </div>

                <form method="POST" action="{{ route('admin.staff.invite') }}" class="space-y-4">
                    @csrf
                    <div>
                        <x-input-label for="name" value="Nama" />
                        <x-text-input id="name" name="name" value="{{ old('name') }}" required maxlength="255" class="block w-full mt-1" />
                        <x-input-error class="mt-2" :messages="$errors->get('name')" />
                    </div>
                    <div>
                        <x-input-label for="email" value="Email" />
                        <x-text-input id="email" name="email" type="email" value="{{ old('email') }}" required class="block w-full mt-1" />
                        <x-input-error class="mt-2" :messages="$errors->get('email')" />
                    </div>
                    <div>
                        <x-input-label for="position" value="Jabatan" />
                        <x-text-input id="position" name="position" value="{{ old('position') }}" placeholder="Contoh: Sekretaris" required maxlength="100" class="block w-full mt-1" />
                        <x-input-error class="mt-2" :messages="$errors->get('position')" />
                    </div>
                    <x-input-error :messages="$errors->get('staff')" />
                    <div class="flex items-center gap-4">
                        <x-primary-button>Kirim Undangan</x-primary-button>
                        <a href="{{ route('admin.staff.index') }}" class="text-sm text-gray-600 underline hover:text-gray-900">Batal</a>
                    </div>
                </form>
            </section>
        </x-page-container>
    </div>
</x-app-layout>
