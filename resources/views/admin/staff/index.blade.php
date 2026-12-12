<x-app-layout>
    <x-slot name="title">Pengurus</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-2xl font-semibold leading-tight text-ink">Pengurus</h2>
            @if (auth()->user()->isSuperAdmin())
                <x-primary-button href="{{ route('admin.staff.create') }}">
                    + Tambah Pengurus
                </x-primary-button>
            @endif
        </div>
    </x-slot>

    <div class="py-12">
        <x-page-container>
            @if ($errors->any())
                <div class="p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-md" role="alert">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <x-table class="bg-white shadow-sm sm:rounded-lg">
                    <thead>
                        <tr>
                            <x-table-heading label="Nama / Email" />
                            <x-table-heading label="Jabatan" />
                            <x-table-heading label="Status" />
                            <x-table-heading label="Terakhir Login" />
                            <x-table-heading label="Aksi" class="text-right" />
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($staff as $member)
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="font-medium text-gray-900">{{ $member->name }}</div>
                                    <div class="text-gray-500">{{ $member->email }}</div>
                                    @if ($member->isSuperAdmin())
                                        <span class="inline-flex mt-1 rounded-full bg-brand-100 px-2 py-0.5 text-xs font-semibold text-brand-700">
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
                                                   class="w-40 rounded-[var(--radius-input)] border-gray-300 text-base shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500">
                                            <button type="submit" class="inline-flex min-h-11 items-center rounded-[var(--radius-btn)] border border-brand-500 px-3 text-sm font-semibold text-brand-700 hover:bg-brand-50">Simpan</button>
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
                                                <button type="submit" class="inline-flex min-h-11 items-center rounded-[var(--radius-btn)] border border-[#dbe5e1] px-3 text-sm font-semibold text-brand-700 hover:bg-brand-50">Kirim Ulang Undangan</button>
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
                @if ($staff->hasPages())
                    <div class="px-6 py-4 border-t border-gray-200">
                        {{ $staff->links() }}
                    </div>
                @endif
            </x-table>
        </x-page-container>
    </div>
</x-app-layout>
