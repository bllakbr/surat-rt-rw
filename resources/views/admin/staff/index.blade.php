<x-app-layout>
    <x-slot name="title">Pengurus</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Pengurus</h2>
            @if (auth()->user()->isSuperAdmin())
                <a href="{{ route('admin.staff.create') }}"
                   class="inline-flex items-center px-4 py-2 text-xs font-semibold tracking-widest text-white uppercase transition bg-gray-800 border border-transparent rounded-md hover:bg-gray-700">
                    + Tambah Pengurus
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            @if ($errors->any())
                <div class="p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-md" role="alert">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div class="overflow-x-auto bg-white shadow-sm sm:rounded-lg">
                <table class="min-w-full text-sm divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 font-semibold text-left text-gray-600">Nama / Email</th>
                            <th class="px-6 py-3 font-semibold text-left text-gray-600">Jabatan</th>
                            <th class="px-6 py-3 font-semibold text-left text-gray-600">Status</th>
                            <th class="px-6 py-3 font-semibold text-left text-gray-600">Terakhir Login</th>
                            <th class="px-6 py-3 font-semibold text-right text-gray-600">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($staff as $member)
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="font-medium text-gray-900">{{ $member->name }}</div>
                                    <div class="text-gray-500">{{ $member->email }}</div>
                                    @if ($member->isSuperAdmin())
                                        <span class="inline-flex px-2 py-0.5 mt-1 text-xs font-semibold text-indigo-700 bg-indigo-100 rounded-full">
                                            Pengurus Utama
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @if (! $member->isSuperAdmin() || auth()->user()->isSuperAdmin())
                                        <form method="POST" action="{{ route('admin.staff.position', $member) }}" class="flex items-center gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <input name="position" value="{{ $member->position }}" required maxlength="100"
                                                   aria-label="Jabatan {{ $member->name }}"
                                                   class="w-40 text-sm border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                            <button type="submit" class="font-medium text-indigo-600 hover:text-indigo-900">Simpan</button>
                                        </form>
                                    @else
                                        {{ $member->position ?: '-' }}
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @if ($member->is_active)
                                        <span class="inline-flex px-2 py-1 text-xs font-semibold text-green-700 bg-green-100 rounded-full">Aktif</span>
                                    @else
                                        <span class="inline-flex px-2 py-1 text-xs font-semibold text-gray-700 bg-gray-100 rounded-full">Nonaktif</span>
                                        @if ($member->latestInvitation && ! $member->latestInvitation->used_at)
                                            <div class="mt-1 text-xs text-gray-500">
                                                {{ $member->latestInvitation->expires_at->isPast() ? 'Undangan kedaluwarsa' : 'Menunggu pengaturan kata sandi' }}
                                            </div>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-gray-600">
                                    {{ $member->last_login_at?->locale('id')->translatedFormat('j M Y, H:i') ?? 'Belum pernah masuk' }}
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    @if (auth()->user()->isSuperAdmin() && $member->id !== auth()->id())
                                        @if (! $member->is_active && $member->latestInvitation && ! $member->latestInvitation->used_at)
                                            <form method="POST" action="{{ route('admin.staff.resend-invitation', $member) }}"
                                                  class="inline"
                                                  onsubmit="return confirm('Kirim tautan undangan baru? Tautan sebelumnya tidak akan berlaku lagi.')">
                                                @csrf
                                                <button type="submit" class="font-medium text-indigo-600 hover:text-indigo-900">Kirim Ulang Undangan</button>
                                            </form>
                                        @else
                                            <form method="POST"
                                                  action="{{ route($member->is_active ? 'admin.staff.deactivate' : 'admin.staff.activate', $member) }}"
                                                  class="inline"
                                                  @if ($member->is_active) onsubmit="return confirm('Yakin ingin menonaktifkan akun pengurus ini?')" @endif>
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="font-medium {{ $member->is_active ? 'text-amber-700 hover:text-amber-900' : 'text-green-700 hover:text-green-900' }}">
                                                    {{ $member->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.staff.demote', $member) }}"
                                                  class="inline ms-3"
                                                  onsubmit="return confirm('Turunkan pengurus ini menjadi warga?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="font-medium text-red-600 hover:text-red-900">Jadikan Warga</button>
                                            </form>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-gray-500">Belum ada data pengurus.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                @if ($staff->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200">
                        {{ $staff->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
