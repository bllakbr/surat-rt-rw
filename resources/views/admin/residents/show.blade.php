<x-app-layout>
    <x-slot name="title">Detail Warga</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Detail Warga</h2>
                <p class="mt-1 text-sm text-gray-500">{{ $user->name }}</p>
            </div>
            <a href="{{ route('admin.warga.index') }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-brand-700 hover:underline">&larr; Kembali ke daftar warga</a>
        </div>
    </x-slot>

    <div class="py-8">
        <x-page-container class="space-y-6">
            @if (session('success'))
                <div class="p-4 text-sm text-green-700 bg-green-100 rounded-md" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 text-sm text-red-700 bg-red-100 rounded-md" role="alert">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="p-6 bg-white shadow-sm lg:col-span-2 sm:rounded-lg">
                    <div class="flex items-center justify-between gap-4">
                        <h3 class="text-lg font-semibold text-gray-900">Data Diri</h3>
                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full {{ $user->verification_status->badgeClasses() }}">
                            {{ $user->verification_status->label() }}
                        </span>
                    </div>

                    <dl class="grid grid-cols-1 mt-6 gap-x-6 gap-y-5 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Nama Lengkap</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $user->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Email</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $user->email }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold tracking-wide text-gray-500 uppercase">NIK</dt>
                            <dd class="mt-1 font-mono text-sm text-gray-900">{{ $user->nik ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Nomor HP</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $user->no_hp ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold tracking-wide text-gray-500 uppercase">RT / RW</dt>
                            <dd class="mt-1 text-sm text-gray-900">RT {{ $user->rt ?: '-' }} / RW {{ $user->rw ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Verifikasi Email</dt>
                            <dd class="mt-1 text-sm {{ $user->hasVerifiedEmail() ? 'text-green-700' : 'text-red-700' }}">
                                {{ $user->hasVerifiedEmail() ? 'Sudah diverifikasi' : 'Belum diverifikasi' }}
                            </dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Alamat</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $user->alamat ?: '-' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Foto KTP</dt>
                            <dd class="mt-1 text-sm">
                                @if ($ktpUrl)
                                    <a href="{{ $ktpUrl }}" target="_blank" rel="noopener"
                                       class="font-semibold text-brand-700 hover:underline">Buka foto KTP (tautan berlaku 10 menit)</a>
                                @else
                                    <span class="text-gray-500">Belum diunggah</span>
                                @endif
                            </dd>
                        </div>
                    </dl>

                    @if ($user->verification_rejected_reason)
                        <div class="p-4 mt-6 text-sm text-red-800 border border-red-200 rounded-md bg-red-50">
                            <div class="font-semibold">Alasan terakhir:</div>
                            <div class="mt-1">{{ $user->verification_rejected_reason }}</div>
                        </div>
                    @endif
                </div>

                <div class="p-6 bg-white shadow-sm sm:rounded-lg">
                    <h3 class="text-lg font-semibold text-gray-900">Tindakan Verifikasi</h3>

                    @if ($user->isVerificationPending())
                        <div class="mt-5 space-y-4">
                            <form method="POST" action="{{ route('admin.warga.verify', $user) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="w-full px-4 py-2 text-sm font-semibold text-white bg-green-600 border border-transparent rounded-md hover:bg-green-500">
                                    Verifikasi Akun
                                </button>
                            </form>

                            <form method="POST" action="{{ route('admin.warga.reject', $user) }}" class="space-y-2">
                                @csrf
                                @method('PATCH')
                                <label for="reject_reason" class="text-sm font-medium text-gray-700">Alasan penolakan</label>
                                <textarea id="reject_reason" name="reason" rows="3" required minlength="10" maxlength="500"
                                          class="w-full text-sm border-gray-300 rounded-md shadow-sm focus:border-red-500 focus:ring-red-500">{{ old('reason') }}</textarea>
                                <button type="submit"
                                        class="w-full px-4 py-2 text-sm font-semibold text-white bg-red-600 border border-transparent rounded-md hover:bg-red-500">
                                    Tolak Akun
                                </button>
                            </form>

                            <form method="POST" action="{{ route('admin.warga.request-correction', $user) }}" class="space-y-2">
                                @csrf
                                @method('PATCH')
                                <label for="correction_reason" class="text-sm font-medium text-gray-700">Catatan perbaikan</label>
                                <textarea id="correction_reason" name="reason" rows="3" required minlength="10" maxlength="500"
                                          class="w-full text-sm border-gray-300 rounded-md shadow-sm focus:border-amber-500 focus:ring-amber-500">{{ old('reason') }}</textarea>
                                <button type="submit"
                                        class="w-full px-4 py-2 text-sm font-semibold text-amber-900 bg-amber-100 border border-amber-300 rounded-md hover:bg-amber-200">
                                    Minta Perbaikan
                                </button>
                            </form>
                        </div>
                    @else
                        <p class="mt-4 text-sm text-gray-500">
                            Tindakan verifikasi tersedia ketika status akun adalah Menunggu Verifikasi.
                        </p>
                    @endif

                    @if ($user->verification_reviewed_at)
                        <div class="pt-4 mt-6 text-xs text-gray-500 border-t border-gray-200">
                            Terakhir ditinjau {{ $user->verification_reviewed_at->locale('id')->translatedFormat('j M Y, H:i') }}
                            @if ($user->verifiedBy)
                                oleh {{ $user->verifiedBy->name }}
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </x-page-container>
    </div>
</x-app-layout>
