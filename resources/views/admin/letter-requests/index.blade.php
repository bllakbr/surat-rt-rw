<x-app-layout>
    <x-slot name="title">Pengajuan Surat</x-slot>

    <x-slot name="header">
        <h2 class="text-2xl font-semibold leading-tight text-ink">
            Semua Pengajuan Surat
        </h2>
    </x-slot>

    <div class="py-8">
        <x-page-container class="space-y-4">
            {{-- Form pencarian dan penyaringan --}}
            <div class="rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-4 shadow-[var(--shadow-card)]">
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
                                   class="w-full rounded-[var(--radius-input)] border-gray-300 text-base shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500" />
                        </div>
                    </div>

                    {{-- Penyaringan status --}}
                    <div class="sm:col-span-3">
                        <select name="status"
                                x-on:change="$el.form.requestSubmit()"
                                class="w-full rounded-[var(--radius-input)] border-gray-300 text-base shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500">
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
                                class="w-full rounded-[var(--radius-input)] border-gray-300 text-base shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500">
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
                        <button type="submit"
                                class="inline-flex min-h-11 flex-1 items-center justify-center rounded-[var(--radius-btn)] border border-transparent bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-[var(--shadow-sm)] transition hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                            Filter
                        </button>
                        <x-secondary-button href="{{ route('admin.letter-requests.index') }}">
                            Reset
                        </x-secondary-button>
                    </div>
                </form>
            </div>

            @php
                $allRequestFilters = request()->except(['action', 'page']);
                $needsActionFilters = request()->except(['action', 'page', 'status']);
                $needsActionFilters['action'] = 'needs_action';
                $isNeedsActionActive = request('action') === 'needs_action';
            @endphp
            <nav aria-label="Filter cepat status" class="flex flex-wrap gap-2">
                <a href="{{ route('admin.letter-requests.index', $needsActionFilters) }}"
                   @if ($isNeedsActionActive) aria-current="page" @endif
                   class="{{ $isNeedsActionActive ? 'border-brand-600 bg-brand-600 text-white' : 'border-brand-100 bg-white text-brand-700 hover:bg-brand-50' }} inline-flex min-h-10 items-center rounded-full border px-4 py-2 text-sm font-semibold transition">
                    Perlu diproses ({{ $needsActionCount }})
                </a>
                <a href="{{ route('admin.letter-requests.index', $allRequestFilters) }}"
                   @unless ($isNeedsActionActive) aria-current="page" @endunless
                   class="{{ ! $isNeedsActionActive ? 'border-brand-600 bg-brand-600 text-white' : 'border-brand-100 bg-white text-brand-700 hover:bg-brand-50' }} inline-flex min-h-10 items-center rounded-full border px-4 py-2 text-sm font-semibold transition">
                    Semua
                </a>
            </nav>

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
                            <x-table-heading label="Aksi" class="w-[12rem] min-w-[12rem] text-right" />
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
                                <td class="w-[12rem] min-w-[12rem] px-4 py-3 text-right">
                                    <div class="inline-flex items-center justify-end gap-1 whitespace-nowrap">
                                        @if (in_array($item->status, [
                                            \App\Enums\LetterRequestStatus::Diajukan,
                                            \App\Enums\LetterRequestStatus::SedangDitinjau,
                                        ], true))
                                            <a href="{{ route('admin.letter-requests.show', $item) }}"
                                               class="inline-flex min-h-11 items-center justify-center whitespace-nowrap rounded-[var(--radius-btn)] border border-transparent bg-brand-600 px-3 text-sm font-semibold text-white hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                                                Proses
                                            </a>
                                        @else
                                            <a href="{{ route('admin.letter-requests.show', $item) }}"
                                               class="inline-flex min-h-11 items-center justify-center whitespace-nowrap rounded-[var(--radius-btn)] border border-[#dbe5e1] px-3 text-sm font-semibold text-ink hover:bg-[#f8fbfa] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                                                Detail
                                            </a>
                                        @endif
                                        @if ($item->status->canBePrinted())
                                            <a href="{{ route('admin.letter-requests.pdf.preview', $item) }}"
                                               target="_blank"
                                               rel="noopener"
                                               aria-label="Pratinjau PDF"
                                               title="Pratinjau PDF"
                                               class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-[var(--radius-btn)] border border-[#dbe5e1] text-brand-700 hover:bg-brand-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M2.25 12s3.75-7.5 9.75-7.5 9.75 7.5 9.75 7.5-3.75 7.5-9.75 7.5S2.25 12 2.25 12Z" />
                                                    <circle cx="12" cy="12" r="3" stroke-width="1.75" />
                                                </svg>
                                            </a>
                                            <a href="{{ route('admin.letter-requests.pdf', $item) }}"
                                               download
                                               aria-label="Unduh PDF"
                                               title="Unduh PDF"
                                               class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-[var(--radius-btn)] border border-[#dbe5e1] text-brand-700 hover:bg-brand-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 3v12m0 0 4-4m-4 4-4-4M4 20h16" />
                                                </svg>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                    @if (request()->hasAny(['search', 'status', 'letter_type_id', 'action']))
                                        Tidak ada pengajuan yang sesuai dengan kriteria pencarian.
                                        <div class="mt-2">
                                            <a href="{{ route('admin.letter-requests.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">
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
