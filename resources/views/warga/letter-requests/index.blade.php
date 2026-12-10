<x-app-layout>
    <x-slot name="title">Pengajuan Saya</x-slot>

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Pengajuan Saya
            </h2>
            <a href="{{ route('warga.letter-requests.create') }}"
               class="inline-flex items-center px-4 py-2 text-xs font-semibold tracking-widest text-white uppercase bg-gray-800 border border-transparent rounded-md hover:bg-gray-700">
                Ajukan Surat
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto space-y-4 sm:px-6 lg:px-8">
            {{-- Form pencarian dan penyaringan warga --}}
            <div class="p-4 bg-white shadow-sm sm:rounded-lg">
                <form method="GET" action="{{ route('warga.letter-requests.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                    {{-- Input Pencarian --}}
                    <div class="sm:col-span-5">
                        <x-input-label for="search" value="Pencarian" class="sr-only" />
                        <input type="text"
                               id="search"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="Cari nomor surat atau keperluan..."
                               class="w-full text-sm border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    </div>

                    {{-- Penyaringan status --}}
                    <div class="sm:col-span-3">
                        <select name="status" class="w-full text-sm border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Semua Status</option>
                            <option value="diajukan" @selected(request('status') === 'diajukan')>Diajukan</option>
                            <option value="diverifikasi" @selected(request('status') === 'diverifikasi')>Diverifikasi</option>
                            <option value="disetujui" @selected(request('status') === 'disetujui')>Disetujui</option>
                            <option value="ditolak" @selected(request('status') === 'ditolak')>Ditolak</option>
                        </select>
                    </div>

                    {{-- Penyaringan jenis surat --}}
                    <div class="sm:col-span-2">
                        <select name="letter_type_id" class="w-full text-sm border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Semua Jenis</option>
                            @foreach ($letterTypes as $type)
                                <option value="{{ $type->id }}" @selected(request('letter_type_id') == $type->id)>
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Tombol Aksi --}}
                    <div class="flex items-center gap-2 sm:col-span-2">
                        <button type="submit"
                                class="inline-flex items-center justify-center flex-1 px-4 py-2 text-xs font-semibold tracking-widest text-white uppercase bg-indigo-600 border border-transparent rounded-md hover:bg-indigo-500">
                            Terapkan
                        </button>
                        @if (request()->hasAny(['search', 'status', 'letter_type_id']))
                            <a href="{{ route('warga.letter-requests.index') }}"
                               class="inline-flex items-center justify-center px-3 py-2 text-xs font-semibold tracking-widest text-gray-700 uppercase bg-gray-100 border border-gray-300 rounded-md hover:bg-gray-200">
                                Bersihkan
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            {{-- Tabel Daftar Pengajuan Warga --}}
            <div class="overflow-x-auto bg-white shadow-sm sm:rounded-lg">
                <table class="min-w-full text-sm divide-y divide-gray-200">
                    <thead class="text-xs font-semibold text-left text-gray-500 uppercase bg-gray-50">
                        <tr>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Jenis Surat</th>
                            <th class="px-4 py-3">Keperluan</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($letterRequests as $item)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $item->created_at->locale('id')->translatedFormat('j M Y, H:i') }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900">{{ $item->letterType->name }}</div>
                                    @if ($item->letter_number)
                                        <div class="text-xs font-mono text-gray-500">{{ $item->letter_number }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">{{ \Illuminate\Support\Str::limit($item->purpose, 50) }}</td>
                                <td class="px-4 py-3"><x-status-badge :status="$item->status" /></td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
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
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                                    @if (request()->hasAny(['search', 'status', 'letter_type_id']))
                                        Tidak ada pengajuan yang sesuai dengan kriteria pencarian.
                                        <div class="mt-2">
                                            <a href="{{ route('warga.letter-requests.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">
                                                Bersihkan
                                            </a>
                                        </div>
                                    @else
                                        Belum ada pengajuan.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $letterRequests->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
