<x-app-layout>
    <x-slot name="title">Pengajuan Surat</x-slot>

    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            Semua Pengajuan Surat
        </h2>
    </x-slot>

    <div class="py-8">
        <x-page-container class="space-y-4">
            {{-- Form pencarian dan penyaringan --}}
            <div class="p-4 bg-white shadow-sm sm:rounded-lg">
                <form method="GET"
                      action="{{ route('admin.letter-requests.index') }}"
                      x-data="{ search: @js(request('search', '')) }"
                      class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                    {{-- Input Pencarian --}}
                    <div class="sm:col-span-5">
                        <x-input-label for="search" value="Pencarian" class="sr-only" />
                        <div class="relative">
                            <input type="text"
                                   id="search"
                                   name="search"
                                   value="{{ request('search') }}"
                                   placeholder="Cari nama pemohon, NIK, no surat, keperluan..."
                                   x-model="search"
                                   x-on:input.debounce.500ms="$el.form.requestSubmit()"
                                   class="w-full text-base border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500" />
                        </div>
                    </div>

                    {{-- Penyaringan status --}}
                    <div class="sm:col-span-3">
                        <select name="status"
                                x-on:change="$el.form.requestSubmit()"
                                class="w-full text-base border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500">
                            <option value="">Semua Status</option>
                            @foreach (\App\Enums\LetterRequestStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                                    {{ $status->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if (request('action') === 'needs_action')
                        <input type="hidden" name="action" value="needs_action">
                    @endif

                    {{-- Penyaringan jenis surat --}}
                    <div class="sm:col-span-2">
                        <select name="letter_type_id"
                                x-on:change="$el.form.requestSubmit()"
                                class="w-full text-base border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500">
                            <option value="">Semua Jenis</option>
                            @foreach ($letterTypes as $type)
                                <option value="{{ $type->id }}" @selected(request('letter_type_id') == $type->id)>
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Tombol Aksi --}}
                    <div class="flex items-center gap-2 sm:col-span-3">
                        <x-primary-button class="flex-1">Filter</x-primary-button>
                        <x-secondary-button href="{{ route('admin.letter-requests.index') }}">
                            Reset
                        </x-secondary-button>
                    </div>
                </form>
            </div>

            @if (request('action') === 'needs_action')
                <div class="flex items-center justify-between gap-4 p-4 text-sm text-indigo-800 border border-indigo-200 rounded-lg bg-indigo-50">
                    <span>Menampilkan pengajuan yang perlu ditindaklanjuti.</span>
                    <a href="{{ route('admin.letter-requests.index') }}"
                       class="font-semibold hover:underline">
                        Tampilkan semua
                    </a>
                </div>
            @endif

            {{-- Tabel Daftar Pengajuan --}}
            <x-table class="bg-white shadow-sm sm:rounded-lg">
                    <thead>
                        <tr>
                            <x-table-heading
                                label="Tanggal"
                                :href="request()->fullUrlWithQuery(['sort' => 'date', 'direction' => request('direction') === 'asc' ? 'desc' : 'asc'])"
                                :sort-direction="request('sort') === 'date' ? request('direction', 'desc') : null"
                            />
                            <x-table-heading label="Nomor Surat" />
                            <x-table-heading label="Pemohon" />
                            <x-table-heading label="Jenis Surat" />
                            <x-table-heading label="Status" />
                            <x-table-heading label="Aksi" class="text-right" />
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($letterRequests as $item)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $item->created_at->locale('id')->translatedFormat('j M Y, H:i') }}</td>
                                <td class="px-4 py-3 font-mono whitespace-nowrap">{{ $item->letter_number ?: '-' }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900">{{ $item->user->name }}</div>
                                    <div class="text-xs text-gray-500">RT {{ $item->user->rt }} / RW {{ $item->user->rw }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900">{{ $item->letterType->name }}</div>
                                </td>
                                <td class="px-4 py-3"><x-status-badge :status="$item->status" /></td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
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
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                    @if (request()->hasAny(['search', 'status', 'letter_type_id', 'action']))
                                        Tidak ada pengajuan yang sesuai dengan kriteria pencarian.
                                        <div class="mt-2">
                                            <a href="{{ route('admin.letter-requests.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">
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
            </x-table>

            <div class="mt-4">
                {{ $letterRequests->links() }}
            </div>
        </x-page-container>
    </div>
</x-app-layout>
