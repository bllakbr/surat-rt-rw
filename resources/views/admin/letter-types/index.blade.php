<x-app-layout>
    <x-slot name="title">Jenis Surat</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-2xl font-semibold leading-tight text-ink">
                Jenis Surat
            </h2>
            <a href="{{ route('admin.letter-types.create') }}"
               class="inline-flex min-h-11 items-center justify-center rounded-[var(--radius-btn)] bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-[var(--shadow-sm)] transition hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                + Tambah
            </a>
        </div>
    </x-slot>

    <div class="py-6 md:py-12">
        <x-page-container>
            <div class="rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white shadow-[var(--shadow-card)]">
                <table class="w-full table-fixed border-separate border-spacing-y-3 px-3 md:border-spacing-y-0 md:px-0">
                    <thead class="sr-only md:not-sr-only">
                        <tr>
                            <th scope="col" class="w-[21%] px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Nama</th>
                            <th scope="col" class="w-[29%] px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Deskripsi</th>
                            <th scope="col" class="w-[12%] px-3 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-600">Status</th>
                            <th scope="col" class="w-[14%] px-3 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-600">Jumlah Pengajuan</th>
                            <th scope="col" class="w-40 px-3 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-600">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($letterTypes as $letterType)
                            @php
                                $deleteModalName = 'delete-letter-type-'.$letterType->id;
                            @endphp
                            <tr class="{{ $letterType->is_active ? 'bg-white' : 'bg-gray-50' }} block rounded-[var(--radius-card)] border border-[#dbe5e1] p-3 md:table-row md:rounded-none md:border-0 md:p-0">
                                <th scope="row" class="flex items-start gap-3 border-b border-[#e7eeeb] px-2 py-3 text-left align-top font-normal md:table-cell md:border-0 md:px-4 md:py-4">
                                    <span class="w-20 shrink-0 pt-1 text-xs font-semibold text-gray-600 md:hidden">Nama</span>
                                    <span class="line-clamp-2 min-w-0 flex-1 break-words font-semibold text-ink">{{ $letterType->name }}</span>
                                </th>
                                <td class="flex items-start gap-3 border-b border-[#e7eeeb] px-2 py-3 text-gray-700 md:table-cell md:border-0 md:px-4 md:py-4">
                                    <span class="w-20 shrink-0 pt-1 text-xs font-semibold text-gray-600 md:hidden">Deskripsi</span>
                                    <span class="line-clamp-2 min-w-0 flex-1 break-words">{{ $letterType->description ?: '-' }}</span>
                                </td>
                                <td class="flex items-center justify-between gap-3 border-b border-[#e7eeeb] px-2 py-3 md:table-cell md:border-0 md:px-3 md:py-4 md:text-center">
                                    <span class="text-xs font-semibold text-gray-600 md:hidden">Status</span>
                                    <span class="inline-flex min-h-7 items-center rounded-full px-3 py-1 text-xs font-semibold {{ $letterType->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-800' }}">
                                        {{ $letterType->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="flex items-center justify-between gap-3 border-b border-[#e7eeeb] px-2 py-3 text-gray-700 md:table-cell md:border-0 md:px-3 md:py-4 md:text-center">
                                    <span class="text-xs font-semibold text-gray-600 md:hidden">Jumlah Pengajuan</span>
                                    @if ($letterType->letter_requests_count > 0)
                                        <a href="{{ route('admin.letter-requests.index', ['letter_type_id' => $letterType->id]) }}"
                                           class="inline-flex min-h-11 items-center font-semibold text-brand-700 underline decoration-transparent underline-offset-2 hover:decoration-current focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                                            {{ $letterType->letter_requests_count }} pengajuan
                                        </a>
                                    @else
                                        <span class="inline-flex min-h-11 items-center">Belum ada</span>
                                    @endif
                                </td>
                                <td class="flex items-center justify-between gap-3 px-2 py-3 md:table-cell md:w-40 md:min-w-[10rem] md:px-3 md:py-4 md:text-right">
                                    <span class="text-xs font-semibold text-gray-600 md:hidden">Aksi</span>
                                    <div class="inline-flex shrink-0 items-center justify-end gap-2">
                                        <a href="{{ route('admin.letter-types.edit', $letterType) }}"
                                           class="inline-flex min-h-11 items-center justify-center rounded-[var(--radius-btn)] border border-[#dbe5e1] px-3 text-sm font-semibold text-ink hover:bg-[#f8fbfa] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                                            Ubah
                                        </a>

                                        <x-dropdown align="right" width="w-56" contentClasses="border border-[#dbe5e1] bg-white py-1">
                                            <x-slot name="trigger">
                                                <button type="button"
                                                        aria-label="Aksi untuk {{ $letterType->name }}"
                                                        aria-haspopup="menu"
                                                        x-bind:aria-expanded="open.toString()"
                                                        x-on:keydown.escape="open = false"
                                                        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-[var(--radius-btn)] border border-[#dbe5e1] text-ink hover:bg-[#f8fbfa] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                        <circle cx="5" cy="12" r="1.75" />
                                                        <circle cx="12" cy="12" r="1.75" />
                                                        <circle cx="19" cy="12" r="1.75" />
                                                    </svg>
                                                </button>
                                            </x-slot>

                                            <x-slot name="content">
                                                <div role="menu" aria-label="Aksi untuk {{ $letterType->name }}">
                                                    <form method="POST"
                                                          action="{{ route('admin.letter-types.status', $letterType) }}"
                                                          @if ($letterType->is_active) onsubmit="return confirm('Warga tidak dapat mengajukan jenis surat ini lagi. Pengajuan yang sudah ada tidak terpengaruh.')" @endif>
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit"
                                                                role="menuitem"
                                                                class="flex min-h-11 w-full items-center px-4 py-2 text-left text-sm font-medium text-ink hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-500">
                                                            {{ $letterType->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                        </button>
                                                    </form>

                                                    @if ($letterType->canBeDeleted())
                                                        <button type="button"
                                                                role="menuitem"
                                                                x-on:keydown.escape="open = false"
                                                                x-on:click="$dispatch('open-modal', '{{ $deleteModalName }}')"
                                                                class="flex min-h-11 w-full items-center px-4 py-2 text-left text-sm font-semibold text-red-700 hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-red-600">
                                                            Hapus
                                                        </button>
                                                    @else
                                                        <button type="button"
                                                                role="menuitem"
                                                                disabled
                                                                aria-disabled="true"
                                                                class="flex min-h-11 w-full cursor-not-allowed flex-col items-start px-4 py-2 text-left text-sm text-gray-700">
                                                            <span class="font-semibold">Hapus</span>
                                                            <span class="whitespace-normal text-xs leading-5">Tidak bisa dihapus: dipakai {{ $letterType->letter_requests_count }} pengajuan. Nonaktifkan saja.</span>
                                                        </button>
                                                    @endif
                                                </div>
                                            </x-slot>
                                        </x-dropdown>
                                    </div>

                                    @if ($letterType->canBeDeleted())
                                        <x-modal name="{{ $deleteModalName }}" maxWidth="lg" focusable>
                                            <section role="dialog"
                                                     aria-modal="true"
                                                     aria-labelledby="{{ $deleteModalName }}-title"
                                                     class="p-6">
                                                <h3 id="{{ $deleteModalName }}-title" class="text-lg font-semibold text-ink">
                                                    Hapus jenis surat?
                                                </h3>
                                                <p class="mt-3 break-words text-sm leading-6 text-gray-700">
                                                    Jenis surat <span class="font-semibold">{{ $letterType->name }}</span> akan dihapus permanen dan tidak dapat dibatalkan.
                                                </p>
                                                <div class="mt-6 flex flex-col-reverse justify-end gap-3 sm:flex-row">
                                                    <button type="button"
                                                            x-on:click="$dispatch('close-modal', '{{ $deleteModalName }}')"
                                                            class="inline-flex min-h-11 items-center justify-center rounded-[var(--radius-btn)] border border-[#dbe5e1] px-4 text-sm font-semibold text-ink hover:bg-[#f8fbfa] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                                                        Batal
                                                    </button>
                                                    <form method="POST" action="{{ route('admin.letter-types.destroy', $letterType) }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit"
                                                                class="inline-flex min-h-11 w-full items-center justify-center rounded-[var(--radius-btn)] bg-red-700 px-4 text-sm font-semibold text-white hover:bg-red-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-700 focus-visible:ring-offset-2 sm:w-auto">
                                                            Hapus permanen
                                                        </button>
                                                    </form>
                                                </div>
                                            </section>
                                        </x-modal>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr class="block p-4 md:table-row md:p-0">
                                <td colspan="5" class="block px-4 py-8 text-center text-gray-600 md:table-cell">
                                    Belum ada jenis surat. Klik “+ Tambah” untuk membuat yang pertama.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                @if ($letterTypes->hasPages())
                    <div class="border-t border-gray-200 px-4 py-4 sm:px-6">
                        {{ $letterTypes->links() }}
                    </div>
                @endif
            </div>
        </x-page-container>
    </div>
</x-app-layout>
