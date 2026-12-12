<x-app-layout>
    <x-slot name="title">Warga</x-slot>

    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-semibold leading-tight text-ink">Warga</h2>
            <p class="mt-1 text-sm text-gray-500">RT {{ $settings->rt_name }} / RW {{ $settings->rw_name }}</p>
        </div>
    </x-slot>

    <div class="py-8">
        <x-page-container>
            <div class="mb-4 rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-4 shadow-[var(--shadow-card)]">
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
                    <div class="flex gap-2 sm:col-span-2">
                        <x-primary-button class="flex-1">Filter</x-primary-button>
                        <x-secondary-button href="{{ route('admin.warga.index') }}">Reset</x-secondary-button>
                    </div>
                </form>
            </div>

            <x-table class="bg-white shadow-sm sm:rounded-lg">
                    <thead>
                        <tr>
                            <x-table-heading label="Warga" />
                            <x-table-heading label="NIK" />
                            <x-table-heading label="RT / RW" />
                            <x-table-heading label="Status Akun" />
                            <x-table-heading label="Aksi" class="text-right" />
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($residents as $resident)
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="font-medium text-gray-900">{{ $resident->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $resident->email }}</div>
                                </td>
                                <td class="px-6 py-4 font-mono text-gray-600">{{ $resident->maskedNik() ?: '-' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-gray-600">RT {{ $resident->rt ?: '-' }} / RW {{ $resident->rw ?: '-' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full {{ $resident->verification_status->badgeClasses() }}">
                                        {{ $resident->verification_status->label() }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('admin.warga.show', $resident) }}" class="inline-flex min-h-11 items-center rounded-[var(--radius-btn)] border border-[#dbe5e1] px-3 text-sm font-semibold text-brand-700 hover:bg-brand-50">Detail</a>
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
                @if ($residents->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200">
                        {{ $residents->links() }}
                    </div>
                @endif
            </x-table>
        </x-page-container>
    </div>
</x-app-layout>
