<x-app-layout>
    <x-slot name="title">Jenis Surat</x-slot>

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-2xl font-semibold leading-tight text-ink">
                Jenis Surat
            </h2>
            <x-primary-button href="{{ route('admin.letter-types.create') }}">
                + Tambah
            </x-primary-button>
        </div>
    </x-slot>

    <div class="py-12">
        <x-page-container>
            <div class="bg-white shadow-sm sm:rounded-lg">
                <x-table>
                        <thead>
                            <tr>
                                <x-table-heading label="Nama" />
                                <x-table-heading label="Deskripsi" />
                                <x-table-heading label="Status" class="text-center" />
                                <x-table-heading label="Jumlah Pengajuan" class="text-center" />
                                <x-table-heading label="Aksi" class="text-right" />
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($letterTypes as $letterType)
                                <tr>
                                    <td class="px-6 py-4 font-medium text-gray-900">{{ $letterType->name }}</td>
                                    <td class="px-6 py-4 text-gray-600">{{ $letterType->description ?: '-' }}</td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="px-2 py-1 text-xs rounded-full {{ $letterType->is_active ? 'text-green-700 bg-green-100' : 'text-gray-700 bg-gray-100' }}">
                                            {{ $letterType->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center text-gray-600">
                                        {{ $letterType->letter_requests_count }}x
                                    </td>
                                    <td class="px-6 py-4 text-right whitespace-nowrap">
                                        <a href="{{ route('admin.letter-types.edit', $letterType) }}"
                                           class="inline-flex min-h-11 items-center rounded-[var(--radius-btn)] border border-[#dbe5e1] px-3 text-sm font-semibold text-brand-700 hover:bg-brand-50">Ubah</a>

                                        <form method="POST" action="{{ route('admin.letter-types.status', $letterType) }}" class="inline ms-4">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="font-medium text-gray-600 hover:text-gray-900">
                                                {{ $letterType->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>

                                        @if ($letterType->canBeDeleted())
                                            <form method="POST" action="{{ route('admin.letter-types.destroy', $letterType) }}"
                                                  class="inline ms-4"
                                                  onsubmit="return confirm('Hapus jenis surat ini? Tindakan ini tidak dapat dibatalkan.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="font-medium text-red-600 hover:text-red-900">Hapus</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                                        Belum ada jenis surat. Klik "+ Tambah" untuk membuat yang pertama.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                </x-table>

                @if ($letterTypes->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200">
                        {{ $letterTypes->links() }}
                    </div>
                @endif
            </div>
        </x-page-container>
    </div>
</x-app-layout>