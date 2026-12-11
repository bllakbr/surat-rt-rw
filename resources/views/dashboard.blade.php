<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>

    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            Dashboard
        </h2>
    </x-slot>

    <div class="py-8">
        <x-page-container class="space-y-6">
            {{-- Status verifikasi akun warga --}}
            @if (auth()->user()->isWarga())
                <div class="p-4 text-sm text-yellow-800 border border-yellow-200 rounded-lg bg-yellow-50">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-yellow-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                        </svg>
                        @if (! auth()->user()->isProfileComplete())
                            <span>
                                Profil Anda belum lengkap. Silakan lengkapi NIK, nomor HP, alamat, RT, dan RW di
                                <a href="{{ route('profile.edit') }}" class="font-semibold underline hover:text-yellow-900">Profil Saya</a>
                                sebelum mengajukan surat.
                            </span>
                        @elseif (auth()->user()->isVerificationPending())
                            <span>Profil Anda sudah lengkap dan sedang menunggu verifikasi pengurus.</span>
                        @elseif (auth()->user()->verification_status === \App\Enums\UserVerificationStatus::Ditolak)
                            <span>
                                Akun Anda ditolak. {{ auth()->user()->verification_rejected_reason }}
                                Perbaiki data di <a href="{{ route('profile.edit') }}" class="font-semibold underline hover:text-yellow-900">Profil Saya</a>.
                            </span>
                        @else
                            <span>Akun Anda telah terverifikasi dan dapat mengajukan surat.</span>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Kartu Sambutan & Ringkasan Peran --}}
            <div class="p-6 bg-white shadow-sm sm:rounded-lg">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">
                            Selamat Datang, {{ auth()->user()->name }}!
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            @if (auth()->user()->isAdmin())
                                Pengurus — Pantau dan proses permohonan surat warga secara cepat dan tertib.
                            @else
                                Layanan Pengajuan Surat Mandiri — Ajukan dan pantau status surat pengantar Anda di sini.
                            @endif
                        </p>
                    </div>
                    <div>
                        @if (auth()->user()->isAdmin())
                            <x-primary-button href="{{ route('admin.letter-requests.index') }}">
                                Kelola Pengajuan
                            </x-primary-button>
                        @elseif (auth()->user()->can('create', \App\Models\LetterRequest::class))
                            <x-primary-button href="{{ route('warga.letter-requests.create') }}">
                                + Ajukan Surat Baru
                            </x-primary-button>
                        @else
                            <div class="max-w-sm space-y-2 text-right">
                                <span aria-disabled="true"
                                      class="inline-flex items-center px-4 py-2 text-base font-semibold text-gray-500 bg-gray-100 border border-gray-200 rounded-md">
                                    Ajukan Surat Baru
                                </span>
                                <p class="text-xs text-gray-500">
                                    @if (! auth()->user()->isProfileComplete())
                                        Lengkapi profil agar dapat mengajukan surat.
                                    @elseif (auth()->user()->isVerificationPending())
                                        Profil sedang menunggu verifikasi pengurus.
                                    @else
                                        Perbaiki profil Anda agar dapat mengajukan surat.
                                    @endif
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            @if (auth()->user()->isAdmin() || $stats['total'] > 0)
                {{-- Kartu Statistik Status Surat --}}
                <div class="grid grid-cols-2 gap-4 md:grid-cols-4 xl:grid-cols-8">
                    {{-- Total Pengajuan --}}
                    <div class="p-5 bg-white border-l-4 border-indigo-600 shadow-sm sm:rounded-lg">
                        <div class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Total Pengajuan</div>
                        <div class="mt-2 text-3xl font-extrabold text-gray-900">{{ $stats['total'] }}</div>
                        <div class="mt-1 text-xs text-gray-500">Semua riwayat surat</div>
                    </div>

                    {{-- Diajukan --}}
                    <div class="p-5 bg-white border-l-4 border-yellow-500 shadow-sm sm:rounded-lg">
                        <div class="text-xs font-semibold tracking-wide text-yellow-700 uppercase">Diajukan</div>
                        <div class="mt-2 text-3xl font-extrabold text-yellow-600">{{ $stats['diajukan'] }}</div>
                        <div class="mt-1 text-xs text-gray-500">Perlu ditinjau</div>
                    </div>

                    {{-- Sedang Ditinjau --}}
                    <div class="p-5 bg-white border-l-4 border-blue-500 shadow-sm sm:rounded-lg">
                        <div class="text-xs font-semibold tracking-wide text-blue-700 uppercase">Sedang Ditinjau</div>
                        <div class="mt-2 text-3xl font-extrabold text-blue-600">{{ $stats['sedang_ditinjau'] }}</div>
                        <div class="mt-1 text-xs text-gray-500">Dalam proses pengurus</div>
                    </div>

                    {{-- Perlu Perbaikan --}}
                    <div class="p-5 bg-white border-l-4 border-orange-500 shadow-sm sm:rounded-lg">
                        <div class="text-xs font-semibold tracking-wide text-orange-700 uppercase">Perlu Perbaikan</div>
                        <div class="mt-2 text-3xl font-extrabold text-orange-600">{{ $stats['perlu_perbaikan'] }}</div>
                        <div class="mt-1 text-xs text-gray-500">Menunggu perbaikan warga</div>
                    </div>

                    {{-- Disetujui --}}
                    <div class="p-5 bg-white border-l-4 border-green-500 shadow-sm sm:rounded-lg">
                        <div class="text-xs font-semibold tracking-wide text-green-700 uppercase">Disetujui</div>
                        <div class="mt-2 text-3xl font-extrabold text-green-600">{{ $stats['disetujui'] }}</div>
                        <div class="mt-1 text-xs text-gray-500">Siap dicetak</div>
                    </div>

                    {{-- Selesai --}}
                    <div class="p-5 bg-white border-l-4 border-emerald-500 shadow-sm sm:rounded-lg">
                        <div class="text-xs font-semibold tracking-wide text-emerald-700 uppercase">Selesai</div>
                        <div class="mt-2 text-3xl font-extrabold text-emerald-600">{{ $stats['selesai'] }}</div>
                        <div class="mt-1 text-xs text-gray-500">Proses selesai</div>
                    </div>

                    {{-- Ditolak --}}
                    <div class="p-5 bg-white border-l-4 border-red-500 shadow-sm sm:rounded-lg">
                        <div class="text-xs font-semibold tracking-wide text-red-700 uppercase">Ditolak</div>
                        <div class="mt-2 text-3xl font-extrabold text-red-600">{{ $stats['ditolak'] }}</div>
                        <div class="mt-1 text-xs text-gray-500">Tidak dapat diproses</div>
                    </div>

                    {{-- Dibatalkan --}}
                    <div class="p-5 bg-white border-l-4 border-gray-500 shadow-sm sm:rounded-lg">
                        <div class="text-xs font-semibold tracking-wide text-gray-700 uppercase">Dibatalkan</div>
                        <div class="mt-2 text-3xl font-extrabold text-gray-600">{{ $stats['dibatalkan'] }}</div>
                        <div class="mt-1 text-xs text-gray-500">Dibatalkan warga</div>
                    </div>
                </div>
            @else
                <div class="p-6 bg-white shadow-sm sm:rounded-lg">
                    <h3 class="text-base font-semibold text-gray-900">Mulai ajukan surat dalam 3 langkah</h3>
                    <div class="grid gap-4 mt-4 md:grid-cols-3">
                        <div class="flex gap-3 p-4 border border-gray-200 rounded-lg">
                            <div class="flex items-center justify-center w-8 h-8 text-sm font-bold text-white bg-indigo-600 rounded-full shrink-0">
                                1
                            </div>
                            <div>
                                <div class="font-semibold text-gray-900">Lengkapi profil</div>
                                <p class="mt-1 text-sm text-gray-500">Isi NIK, nomor HP, alamat, RT, dan RW.</p>
                            </div>
                        </div>
                        <div class="flex gap-3 p-4 border border-gray-200 rounded-lg">
                            <div class="flex items-center justify-center w-8 h-8 text-sm font-bold text-gray-600 bg-gray-100 rounded-full shrink-0">
                                2
                            </div>
                            <div>
                                <div class="font-semibold text-gray-900">Menunggu verifikasi</div>
                                <p class="mt-1 text-sm text-gray-500">Pengurus memeriksa data profil Anda.</p>
                            </div>
                        </div>
                        <div class="flex gap-3 p-4 border border-gray-200 rounded-lg">
                            <div class="flex items-center justify-center w-8 h-8 text-sm font-bold text-gray-600 bg-gray-100 rounded-full shrink-0">
                                3
                            </div>
                            <div>
                                <div class="font-semibold text-gray-900">Ajukan surat</div>
                                <p class="mt-1 text-sm text-gray-500">Pilih jenis surat dan lengkapi persyaratan.</p>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Antrian pengajuan yang perlu ditindaklanjuti pengurus --}}
            @if (auth()->user()->isAdmin())
                <div class="grid gap-4 lg:grid-cols-3">
                    <a href="{{ route('admin.letter-requests.index', ['action' => 'needs_action']) }}"
                       class="flex items-center justify-between p-5 bg-white border-l-4 border-red-500 shadow-sm sm:rounded-lg hover:bg-red-50">
                        <div>
                            <div class="text-xs font-semibold text-red-700 uppercase">Perlu Tindakan</div>
                            <div class="mt-1 text-2xl font-bold text-gray-900">{{ $stats['perlu_tindakan'] }} Pengajuan</div>
                            <div class="mt-1 text-xs text-gray-500">Urut dari yang paling lama menunggu</div>
                        </div>
                        <div class="p-3 text-red-600 bg-red-50 rounded-full">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </a>

                    <div class="overflow-hidden bg-white shadow-sm lg:col-span-2 sm:rounded-lg">
                        <div class="p-4 border-b border-gray-100">
                            <h3 class="font-semibold text-gray-900">Antrian Pengajuan</h3>
                        </div>
                        @forelse ($actionQueue as $item)
                            <div class="flex items-center justify-between gap-4 px-4 py-3 border-b border-gray-100 last:border-b-0">
                                <div>
                                    <div class="font-medium text-gray-900">{{ $item->user->name }}</div>
                                    <div class="text-xs text-gray-500">
                                        {{ $item->letterType->name }} ·
                                        {{ $item->created_at->locale('id')->diffForHumans() }}
                                    </div>
                                </div>
                                <div class="flex items-center gap-3">
                                    @if ($item->created_at->lt(now()->subDays(2)))
                                        <span class="px-2 py-1 text-xs font-semibold text-red-700 bg-red-100 rounded-full">
                                            Menunggu lebih dari 2 hari
                                        </span>
                                    @endif
                                    <a href="{{ route('admin.letter-requests.show', $item) }}"
                                       class="text-sm font-medium text-indigo-600 hover:underline">
                                        Tinjau
                                    </a>
                                </div>
                            </div>
                        @empty
                            <div class="p-4 text-sm text-gray-500">Tidak ada pengajuan yang perlu ditindaklanjuti.</div>
                        @endforelse
                    </div>
                </div>
            @endif

            {{-- Kartu info tambahan untuk pengurus (total warga dan jenis surat) --}}
            @if (auth()->user()->isAdmin())
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <a href="{{ route('admin.warga.index') }}"
                       class="flex items-center justify-between p-5 bg-white shadow-sm sm:rounded-lg hover:bg-gray-50">
                        <div>
                            <div class="text-xs font-semibold text-gray-500 uppercase">Warga Terdaftar</div>
                            <div class="mt-1 text-2xl font-bold text-gray-900">{{ $stats['total_warga'] }} Orang</div>
                        </div>
                        <div class="p-3 text-indigo-600 bg-indigo-50 rounded-full">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        </div>
                    </a>
                    <a href="{{ route('admin.letter-types.index') }}"
                       class="flex items-center justify-between p-5 bg-white shadow-sm sm:rounded-lg hover:bg-gray-50">
                        <div>
                            <div class="text-xs font-semibold text-gray-500 uppercase">Jenis Surat Aktif</div>
                            <div class="mt-1 text-2xl font-bold text-gray-900">{{ $stats['total_jenis'] }} Jenis</div>
                        </div>
                        <div class="p-3 text-green-600 bg-green-50 rounded-full">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                    </a>
                </div>

                @if ($stats['total_jenis'] === 0)
                    <div class="flex flex-col items-start justify-between gap-3 p-4 text-sm text-yellow-800 border border-yellow-200 rounded-lg bg-yellow-50 sm:flex-row sm:items-center">
                        <span>Belum ada jenis surat, warga belum bisa mengajukan.</span>
                        <x-primary-button href="{{ route('admin.letter-types.create') }}">
                            Tambah Jenis Surat
                        </x-primary-button>
                    </div>
                @endif
            @endif

            {{-- Tabel Pengajuan Terbaru --}}
            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="flex items-center justify-between p-6 border-b border-gray-100">
                    <h3 class="text-base font-semibold text-gray-900">
                        {{ auth()->user()->isAdmin() ? 'Pengajuan Surat Masuk Terbaru' : 'Pengajuan Surat Terakhir Saya' }}
                    </h3>
                    <a href="{{ auth()->user()->isAdmin() ? route('admin.letter-requests.index') : route('warga.letter-requests.index') }}"
                       class="text-sm font-medium text-indigo-600 hover:text-indigo-500 hover:underline">
                        Lihat Semua &rarr;
                    </a>
                </div>

                <x-table>
                        <thead>
                            <tr>
                                <x-table-heading label="Tanggal" />
                                @if (auth()->user()->isAdmin())
                                    <x-table-heading label="Pemohon" />
                                @endif
                                <x-table-heading label="Jenis Surat" />
                                @if (auth()->user()->isWarga())
                                    <x-table-heading label="Keperluan" />
                                @endif
                                <x-table-heading label="Status" />
                                <x-table-heading label="Aksi" class="text-right" />
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($recentRequests as $item)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-gray-600">
                                        {{ $item->created_at->locale('id')->translatedFormat('j M Y, H:i') }}
                                    </td>
                                    @if (auth()->user()->isAdmin())
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="font-medium text-gray-900">{{ $item->user->name }}</div>
                                            <div class="text-xs text-gray-500">RT {{ $item->user->rt }} / RW {{ $item->user->rw }}</div>
                                        </td>
                                    @endif
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-gray-900">{{ $item->letterType->name }}</div>
                                        @if ($item->letter_number)
                                            <div class="text-xs font-mono text-gray-500">{{ $item->letter_number }}</div>
                                        @endif
                                    </td>
                                    @if (auth()->user()->isWarga())
                                        <td class="px-6 py-4 text-gray-600">
                                            {{ \Illuminate\Support\Str::limit($item->purpose, 45) }}
                                        </td>
                                    @endif
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <x-status-badge :status="$item->status" />
                                    </td>
                                    <td class="px-6 py-4 text-right whitespace-nowrap space-x-2">
                                        @if (auth()->user()->isAdmin())
                                            <a href="{{ route('admin.letter-requests.show', $item) }}"
                                               class="text-indigo-600 hover:underline">Detail</a>
                                            @can('print', $item)
                                                <a href="{{ route('admin.letter-requests.pdf.preview', $item) }}"
                                                   target="_blank"
                                                   rel="noopener"
                                                   class="font-medium text-gray-600 hover:underline">Pratinjau</a>
                                                <a href="{{ route('admin.letter-requests.pdf', $item) }}"
                                                   download
                                                   class="font-medium text-green-600 hover:underline">Unduh PDF</a>
                                            @endcan
                                        @else
                                            <a href="{{ route('warga.letter-requests.show', $item) }}"
                                               class="text-indigo-600 hover:underline">Detail</a>
                                            @can('print', $item)
                                                <a href="{{ route('warga.letter-requests.pdf.preview', $item) }}"
                                                   target="_blank"
                                                   rel="noopener"
                                                   class="font-medium text-gray-600 hover:underline">Pratinjau</a>
                                                <a href="{{ route('warga.letter-requests.pdf', $item) }}"
                                                   download
                                                   class="font-medium text-green-600 hover:underline">Unduh PDF</a>
                                            @endcan
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ auth()->user()->isAdmin() ? 5 : 5 }}" class="px-6 py-8 text-center text-gray-500">
                                        @if (auth()->user()->isAdmin())
                                            Belum ada permohonan surat dari warga.
                                        @else
                                            Anda belum pernah mengajukan surat.
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                </x-table>
            </div>
        </x-page-container>
    </div>
</x-app-layout>
