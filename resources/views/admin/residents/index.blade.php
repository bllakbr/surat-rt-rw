<x-app-layout>
    <x-slot name="title">Warga</x-slot>

    <x-slot name="header">
        <div>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Warga</h2>
            <p class="mt-1 text-sm text-gray-500">RT {{ $settings->rt_name }} / RW {{ $settings->rw_name }}</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            <div class="p-4 mb-4 bg-white shadow-sm sm:rounded-lg">
                <form method="GET" action="{{ route('admin.warga.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                    <div class="sm:col-span-7">
                        <x-input-label for="search" value="Pencarian" class="sr-only" />
                        <input id="search" name="search" value="{{ $search }}" type="search"
                               placeholder="Cari nama, email, atau NIK..."
                               class="w-full text-sm border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div class="sm:col-span-3">
                        <select name="status" aria-label="Status verifikasi"
                                class="w-full text-sm border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Semua Status</option>
                            @foreach (\App\Enums\UserVerificationStatus::cases() as $verificationStatus)
                                <option value="{{ $verificationStatus->value }}" @selected($status === $verificationStatus->value)>
                                    {{ $verificationStatus->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex gap-2 sm:col-span-2">
                        <button type="submit"
                                class="flex-1 px-4 py-2 text-xs font-semibold tracking-widest text-white uppercase bg-indigo-600 border border-transparent rounded-md hover:bg-indigo-500">
                            Terapkan
                        </button>
                        @if ($search !== '' || $status !== null)
                            <a href="{{ route('admin.warga.index') }}"
                               class="inline-flex items-center px-3 py-2 text-xs font-semibold tracking-widest text-gray-700 uppercase bg-gray-100 border border-gray-300 rounded-md hover:bg-gray-200">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto bg-white shadow-sm sm:rounded-lg">
                <table class="min-w-full text-sm divide-y divide-gray-200">
                    <thead class="text-xs font-semibold text-left text-gray-500 uppercase bg-gray-50">
                        <tr>
                            <th class="px-6 py-3">Warga</th>
                            <th class="px-6 py-3">NIK</th>
                            <th class="px-6 py-3">RT / RW</th>
                            <th class="px-6 py-3">Status Akun</th>
                            <th class="px-6 py-3 text-right">Aksi</th>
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
                                    <a href="{{ route('admin.warga.show', $resident) }}" class="font-medium text-indigo-600 hover:underline">Detail</a>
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
                </table>

                @if ($residents->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200">
                        {{ $residents->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
