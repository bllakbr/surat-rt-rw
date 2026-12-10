<x-app-layout>
    <x-slot name="title">Jenis Surat</x-slot>

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Jenis Surat
            </h2>
            <a href="{{ route('admin.letter-types.create') }}"
               class="inline-flex items-center px-4 py-2 text-xs font-semibold tracking-widest text-white uppercase transition bg-gray-800 border border-transparent rounded-md hover:bg-gray-700">
                + Tambah
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 font-semibold text-left text-gray-600">Nama</th>
                                <th class="px-6 py-3 font-semibold text-left text-gray-600">Deskripsi</th>
                                <th class="px-6 py-3 font-semibold text-center text-gray-600">Status</th>
                                <th class="px-6 py-3 font-semibold text-center text-gray-600">Jumlah Pengajuan</th>
                                <th class="px-6 py-3 font-semibold text-right text-gray-600">Aksi</th>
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
                                           class="font-medium text-indigo-600 hover:text-indigo-900">Ubah</a>

                                        <form method="POST" action="{{ route('admin.letter-types.status', $letterType) }}" class="inline ms-4">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="font-medium text-gray-600 hover:text-gray-900">
                                                {{ $letterType->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>

                                        @if (! $letterType->letter_requests_count)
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
                    </table>
                </div>

                @if ($letterTypes->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200">
                        {{ $letterTypes->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>