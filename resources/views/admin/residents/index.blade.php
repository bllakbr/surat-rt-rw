<x-app-layout>
    <x-slot name="title">Warga</x-slot>

    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-semibold leading-tight text-ink">Warga</h2>
            <p class="mt-1 text-sm text-gray-500">RT {{ $settings->rt_name }} / RW {{ $settings->rw_name }}</p>
        </div>
    </x-slot>

    <div class="py-8">
        <x-page-container class="min-w-0">
            @php
                $searchFilters = array_filter(['search' => $search], fn ($value) => $value !== '');
                $pendingFilters = [
                    ...$searchFilters,
                    'status' => \App\Enums\UserVerificationStatus::MenungguVerifikasi->value,
                ];
            @endphp

            <div class="mb-4 min-w-0 rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-4 shadow-[var(--shadow-card)]">
                <form method="GET" action="{{ route('admin.warga.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                    <div class="sm:col-span-7">
                        <x-input-label for="search" value="Pencarian" class="sr-only" />
                        <input id="search" name="search" value="{{ $search }}" type="search"
                               placeholder="Cari nama, email, atau NIK..."
                               class="w-full rounded-[var(--radius-input)] border-gray-300 text-base shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500">
                    </div>
                    <div class="sm:col-span-3">
                        <select name="status" aria-label="Status verifikasi"
                                class="w-full rounded-[var(--radius-input)] border-gray-300 text-base shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500">
                            <option value="">Semua Status</option>
                            @foreach (\App\Enums\UserVerificationStatus::cases() as $verificationStatus)
                                <option value="{{ $verificationStatus->value }}" @selected($status === $verificationStatus->value)>
                                    {{ $verificationStatus->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-wrap gap-2 sm:col-span-2 sm:flex-nowrap">
                        <button type="submit"
                            class="inline-flex min-h-11 flex-1 items-center justify-center rounded-[var(--radius-btn)] bg-brand-700 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                            Filter
                        </button>
                        <x-secondary-button href="{{ route('admin.warga.index') }}" class="min-h-11">Reset</x-secondary-button>
                    </div>
                </form>
            </div>

            <nav aria-label="Filter cepat status warga" class="mb-4 flex flex-wrap gap-2">
                <a href="{{ route('admin.warga.index', $searchFilters) }}"
                    @if ($status === null) aria-current="page" @endif
                    class="inline-flex min-h-11 items-center rounded-full border px-4 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 {{ $status === null ? 'border-brand-700 bg-brand-700 text-white' : 'border-[#dbe5e1] bg-white text-brand-700 hover:bg-brand-50' }}">
                    Semua
                </a>
                <a href="{{ route('admin.warga.index', $pendingFilters) }}"
                    @if ($status === \App\Enums\UserVerificationStatus::MenungguVerifikasi->value) aria-current="page" @endif
                    class="inline-flex min-h-11 items-center rounded-full border px-4 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 {{ $status === \App\Enums\UserVerificationStatus::MenungguVerifikasi->value ? 'border-amber-400 bg-amber-100 text-amber-950' : 'border-amber-300 bg-amber-50 text-amber-900 hover:bg-amber-100' }}">
                    Menunggu verifikasi ({{ $pendingResidentsCount }})
                </a>
            </nav>

            <x-table class="min-w-0 bg-white shadow-sm sm:rounded-lg">
                <thead>
                    <tr>
                        <x-table-heading label="Warga" />
                        <x-table-heading label="NIK" />
                        <x-table-heading label="RT / RW" />
                        <x-table-heading label="Status Akun" />
                        <x-table-heading label="Aksi" class="w-36 min-w-[9rem] text-right" />
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($residents as $resident)
                        <tr>
                            <td class="max-w-[18rem] px-4 py-4 sm:px-6">
                                <div class="break-words font-medium text-gray-900">{{ $resident->name }}</div>
                                <div class="break-all text-xs text-gray-500">{{ $resident->email }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 font-mono text-gray-600 sm:px-6">{{ $resident->maskedNik() ?: '-' }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-gray-600 sm:px-6">RT {{ $resident->rt ?: '-' }} / RW {{ $resident->rw ?: '-' }}</td>
                            <td class="whitespace-nowrap px-4 py-4 sm:px-6">
                                <span class="inline-flex min-h-7 items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $resident->verification_status === \App\Enums\UserVerificationStatus::MenungguVerifikasi ? 'bg-amber-100 text-amber-900 ring-1 ring-amber-300' : $resident->verification_status->badgeClasses() }}">
                                    {{ $resident->verification_status->label() }}
                                </span>
                            </td>
                            <td class="w-36 min-w-[9rem] whitespace-nowrap px-4 py-4 text-right sm:px-6">
                                @if ($resident->verification_status === \App\Enums\UserVerificationStatus::MenungguVerifikasi)
                                    <a href="{{ route('admin.warga.show', $resident) }}"
                                        class="inline-flex min-h-11 items-center justify-center rounded-[var(--radius-btn)] bg-brand-700 px-4 text-sm font-semibold text-white transition hover:bg-brand-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                                        Verifikasi
                                    </a>
                                @else
                                    <a href="{{ route('admin.warga.show', $resident) }}"
                                        class="inline-flex min-h-11 items-center justify-center rounded-[var(--radius-btn)] border border-[#dbe5e1] px-4 text-sm font-semibold text-brand-700 transition hover:bg-brand-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                                        Detail
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                Tidak ada warga yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </x-table>

            @if ($residents->hasPages())
                <div class="mt-4 min-w-0 rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white px-4 py-4 sm:px-6">
                    {{ $residents->links() }}
                </div>
            @endif
        </x-page-container>
    </div>
</x-app-layout>
