<x-warga-layout>
    <x-slot name="title">Pengajuan Saya</x-slot>

    <x-slot name="header">
        <div class="flex w-full items-center justify-between gap-3">
            <h2 class="min-w-0 text-ink">
                Pengajuan Saya
            </h2>
            @can('create', \App\Models\LetterRequest::class)
                <a href="{{ route('warga.letter-requests.create') }}"
                   class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-xl bg-brand-500 px-4 py-2 text-sm font-semibold text-white shadow-[var(--shadow-sm)] hover:bg-brand-600">
                    Ajukan Surat
                </a>
            @else
                <div class="shrink-0 space-y-1 text-right">
                    <span aria-disabled="true"
                          tabindex="-1"
                          class="inline-flex min-h-11 cursor-not-allowed items-center gap-1.5 rounded-xl border border-gray-200 bg-gray-100 px-3 py-2 text-sm font-semibold text-gray-500">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6-6V9a6 6 0 1112 0v2m-11 0h10a1 1 0 011 1v7H6v-7a1 1 0 011-1z"/>
                        </svg>
                        Ajukan Surat
                    </span>
                    <p class="text-xs text-[#66736f]">Verifikasi profil diperlukan</p>
                </div>
            @endcan
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <x-page-container class="space-y-5">
            {{-- Form pencarian dan penyaringan warga --}}
            <div class="rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-4 shadow-[var(--shadow-card)]">
                <form method="GET"
                      action="{{ route('warga.letter-requests.index') }}"
                      x-data="{ search: @js(request('search', '')) }"
                      class="grid grid-cols-2 gap-3 lg:grid-cols-[minmax(220px,1fr)_180px_190px_auto]">
                    {{-- Input Pencarian --}}
                    <div class="relative col-span-2 min-w-0 lg:col-span-1">
                        <x-input-label for="search" value="Pencarian" class="sr-only" />
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-[#66736f]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m1.35-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text"
                               id="search"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="Cari nomor surat atau keperluan..."
                               x-model="search"
                               x-on:input.debounce.500ms="$el.form.requestSubmit()"
                               class="block h-11 w-full min-w-0 rounded-xl border-[#bdcac5] pl-10 pr-3 text-base text-ink shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500" />
                    </div>

                    {{-- Penyaringan status --}}
                    <div class="min-w-0">
                        <select name="status"
                                x-on:change="$el.form.requestSubmit()"
                                aria-label="Status pengajuan"
                                class="h-11 w-full min-w-0 rounded-xl border-[#bdcac5] text-sm text-ink shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500">
                            <option value="">Semua Status</option>
                            @foreach (\App\Enums\LetterRequestStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                                    {{ $status->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Penyaringan jenis surat --}}
                    <div class="min-w-0">
                        <select name="letter_type_id"
                                x-on:change="$el.form.requestSubmit()"
                                aria-label="Jenis surat"
                                class="h-11 w-full min-w-0 rounded-xl border-[#bdcac5] text-sm text-ink shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500">
                            <option value="">Semua Jenis</option>
                            @foreach ($letterTypes as $type)
                                <option value="{{ $type->id }}" @selected(request('letter_type_id') == $type->id)>
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Tombol Aksi --}}
                    <div class="col-span-2 flex items-center gap-2 lg:col-span-1">
                        <button type="submit"
                                class="inline-flex h-11 items-center justify-center rounded-xl bg-brand-500 px-4 text-sm font-semibold text-white shadow-[var(--shadow-sm)] hover:bg-brand-600">
                            Filter
                        </button>
                        @if (request()->hasAny(['search', 'status', 'letter_type_id']) || request('sort') === 'date')
                            <a href="{{ route('warga.letter-requests.index') }}"
                               class="inline-flex h-11 items-center justify-center rounded-xl px-3 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            {{-- Tabel Daftar Pengajuan Warga (desktop) --}}
            @if ($letterRequests->isNotEmpty())
            <div class="hidden overflow-hidden rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white shadow-[var(--shadow-card)] md:block">
                <x-table>
                    <thead>
                        <tr>
                            <x-table-heading
                                label="Tanggal"
                                :href="request()->fullUrlWithQuery(['sort' => 'date', 'direction' => request('direction') === 'asc' ? 'desc' : 'asc'])"
                                :sort-direction="request('sort') === 'date' ? request('direction', 'desc') : null"
                            />
                            <x-table-heading label="Nomor Surat" />
                            <x-table-heading label="Jenis Surat" />
                            <x-table-heading label="Keperluan" />
                            <x-table-heading label="Status" />
                            <x-table-heading label="Aksi" class="text-right" />
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($letterRequests as $item)
                            <tr class="transition-colors hover:bg-[#f7faf8]">
                                <td class="px-4 py-4 whitespace-nowrap text-sm text-[#66736f]">{{ $item->created_at->locale('id')->translatedFormat('j M Y, H:i') }}</td>
                                <td class="px-4 py-4 font-mono text-xs text-ink whitespace-nowrap">{{ $item->letter_number ?: '-' }}</td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-ink">{{ $item->letterType->name }}</div>
                                </td>
                                <td class="px-4 py-4 text-sm text-[#66736f]">{{ \Illuminate\Support\Str::limit($item->purpose, 50) }}</td>
                                <td class="px-4 py-4"><x-status-badge :status="$item->status" /></td>
                                <td class="px-4 py-4 text-right whitespace-nowrap space-x-2">
                                    <a href="{{ route('warga.letter-requests.show', $item) }}"
                                       class="inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-semibold text-brand-700 hover:bg-brand-50">Lihat</a>
                                    @can('print', $item)
                                        <a href="{{ route('warga.letter-requests.pdf.preview', $item) }}"
                                           target="_blank"
                                           rel="noopener"
                                           class="inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-semibold text-[#66736f] hover:bg-brand-50">Pratinjau</a>
                                        <a href="{{ route('warga.letter-requests.pdf', $item) }}"
                                           download
                                           class="inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-semibold text-brand-700 hover:bg-brand-50">Unduh PDF</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </div>
            @endif

            {{-- Kartu Daftar Pengajuan Warga (mobile) --}}
            <div class="grid gap-3 md:hidden">
                @forelse ($letterRequests as $item)
                    <article class="rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-4 shadow-[var(--shadow-card)]">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-ink">{{ $item->letterType->name }}</p>
                                <p class="mt-1 break-all font-mono text-xs text-[#66736f]">{{ $item->letter_number ?: '-' }}</p>
                            </div>
                            <x-status-badge :status="$item->status" />
                        </div>
                        <p class="mt-3 text-sm leading-5 text-[#66736f]">{{ \Illuminate\Support\Str::limit($item->purpose, 80) }}</p>
                        <div class="mt-3 flex items-center justify-between gap-3 border-t border-[#e4ebe8] pt-3">
                            <time class="text-xs text-[#66736f]">{{ $item->created_at->locale('id')->translatedFormat('j M Y, H:i') }}</time>
                            <div class="flex items-center gap-1">
                                <a href="{{ route('warga.letter-requests.show', $item) }}" class="inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                                    Lihat
                                </a>
                                @can('print', $item)
                                    <a href="{{ route('warga.letter-requests.pdf', $item) }}" download class="inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                                        Unduh
                                    </a>
                                @endcan
                            </div>
                        </div>
                    </article>
                @empty
                    @if (request()->hasAny(['search', 'status', 'letter_type_id']))
                        <div class="rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white px-4 py-10 text-center shadow-[var(--shadow-card)]">
                            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-700" aria-hidden="true">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m1.35-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </span>
                            <p class="mt-3 font-semibold text-ink">Tidak ada pengajuan yang cocok</p>
                            <p class="mt-1 text-sm text-[#66736f]">Coba ubah kata kunci atau filter pencarian.</p>
                            <a href="{{ route('warga.letter-requests.index') }}" class="mt-4 inline-flex min-h-11 items-center justify-center rounded-xl border border-[#bdcac5] bg-white px-4 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                                Reset Filter
                            </a>
                        </div>
                    @else
                        <div class="rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white px-4 py-10 text-center shadow-[var(--shadow-card)]">
                            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-700" aria-hidden="true">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </span>
                            <p class="mt-3 font-semibold text-ink">Belum ada pengajuan</p>
                            <p class="mt-1 text-sm text-[#66736f]">Ajukan surat pertama Anda setelah profil diverifikasi.</p>
                            @can('create', \App\Models\LetterRequest::class)
                                <a href="{{ route('warga.letter-requests.create') }}" class="mt-4 inline-flex min-h-11 items-center justify-center rounded-xl bg-brand-500 px-4 text-sm font-semibold text-white hover:bg-brand-600">
                                    Ajukan Surat
                                </a>
                            @else
                                <span aria-disabled="true" tabindex="-1" class="mt-4 inline-flex min-h-11 items-center justify-center rounded-xl bg-gray-100 px-4 text-sm font-semibold text-gray-500">
                                    Ajukan Surat
                                </span>
                            @endcan
                        </div>
                    @endif
                @endforelse
            </div>

            {{-- Empty state desktop --}}
            @if ($letterRequests->isEmpty())
                <div class="hidden rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white px-4 py-10 text-center shadow-[var(--shadow-card)] md:block">
                    @if (request()->hasAny(['search', 'status', 'letter_type_id']))
                        <p class="font-semibold text-ink">Tidak ada pengajuan yang cocok</p>
                        <p class="mt-1 text-sm text-[#66736f]">Coba ubah kata kunci atau filter pencarian.</p>
                        <a href="{{ route('warga.letter-requests.index') }}" class="mt-4 inline-flex min-h-11 items-center justify-center rounded-xl border border-[#bdcac5] px-4 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                            Reset Filter
                        </a>
                    @else
                        <p class="font-semibold text-ink">Belum ada pengajuan</p>
                        <p class="mt-1 text-sm text-[#66736f]">Ajukan surat pertama Anda setelah profil diverifikasi.</p>
                        @can('create', \App\Models\LetterRequest::class)
                            <a href="{{ route('warga.letter-requests.create') }}" class="mt-4 inline-flex min-h-11 items-center justify-center rounded-xl bg-brand-500 px-4 text-sm font-semibold text-white hover:bg-brand-600">
                                Ajukan Surat
                            </a>
                        @else
                            <span aria-disabled="true" tabindex="-1" class="mt-4 inline-flex min-h-11 items-center justify-center rounded-xl bg-gray-100 px-4 text-sm font-semibold text-gray-500">
                                Ajukan Surat
                            </span>
                        @endcan
                    @endif
                </div>
            @endif

            <div class="mt-4">
                {{ $letterRequests->links() }}
            </div>
        </x-page-container>
    </div>
</x-warga-layout>
