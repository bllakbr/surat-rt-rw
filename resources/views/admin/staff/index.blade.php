<x-app-layout>
    <x-slot name="title">Pengurus</x-slot>

    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="mb-1 text-sm font-medium text-brand-700">Manajemen akses dan jabatan</p>
                <h2 class="text-2xl font-semibold leading-tight text-ink">Pengurus</h2>
            </div>
            @if (auth()->user()->can('createAdministrator', \App\Models\User::class))
                <a href="{{ route('admin.staff.create') }}"
                   class="inline-flex min-h-11 items-center justify-center rounded-[var(--radius-btn)] bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                    Undang pengurus
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <x-page-container class="space-y-6">
            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            @php
                $pendingInvitations = $staff->getCollection()->filter(
                    fn ($member) => $member->latestInvitation !== null && $member->latestInvitation->used_at === null
                );
            @endphp

            @if ($pendingInvitations->isNotEmpty())
                <section class="overflow-hidden rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white shadow-sm"
                         aria-labelledby="pending-invitations-heading">
                    <div class="border-b border-[#dbe5e1] px-5 py-4 sm:px-6">
                        <h3 id="pending-invitations-heading" class="font-semibold text-ink">Undangan tertunda</h3>
                        <p class="mt-1 text-sm text-gray-600">Undangan belum diterima untuk pengurus pada halaman daftar ini.</p>
                    </div>
                    <ul class="divide-y divide-gray-100">
                        @foreach ($pendingInvitations as $member)
                            <li class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                                <div class="min-w-0">
                                    <p class="break-words font-medium text-gray-900">{{ $member->name }}</p>
                                    <p class="break-all text-sm text-gray-600">{{ $member->email }}</p>
                                    <p class="mt-1 text-xs text-gray-500">
                                        @if ($member->latestInvitation->expires_at->isPast())
                                            Kedaluwarsa {{ $member->latestInvitation->expires_at->locale('id')->translatedFormat('j M Y, H:i') }}
                                        @else
                                            Berlaku sampai {{ $member->latestInvitation->expires_at->locale('id')->translatedFormat('j M Y, H:i') }}
                                        @endif
                                    </p>
                                </div>
                                @if (auth()->user()->can('createAdministrator', \App\Models\User::class) && auth()->id() !== $member->id)
                                    <form method="POST" action="{{ route('admin.staff.resend-invitation', $member) }}"
                                          onsubmit="return window.confirm(this.dataset.confirm)"
                                          data-confirm="Kirim ulang undangan untuk {{ $member->name }}? Tautan sebelumnya tidak akan berlaku lagi."
                                          class="shrink-0">
                                        @csrf
                                        <button type="submit"
                                                class="inline-flex min-h-11 items-center justify-center rounded-[var(--radius-btn)] border border-brand-600 px-4 text-sm font-semibold text-brand-700 transition hover:bg-brand-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                                            Kirim ulang undangan
                                        </button>
                                    </form>
                                @else
                                    <span class="text-sm text-gray-500">Kirim ulang hanya dapat dilakukan super admin.</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <div class="overflow-x-auto rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2"
                 tabindex="0"
                 aria-label="Daftar pengurus. Geser tabel ke samping untuk melihat seluruh kolom.">
                <table class="w-full min-w-[980px] text-sm">
                    <thead class="bg-[#f7faf8] text-left text-xs font-semibold uppercase tracking-wide text-gray-600">
                        <tr>
                            <th scope="col" class="w-[28%] px-5 py-4">Nama / Email</th>
                            <th scope="col" class="w-[18%] px-5 py-4">Jabatan</th>
                            <th scope="col" class="w-[13%] px-5 py-4">Status</th>
                            <th scope="col" class="w-[18%] px-5 py-4">Terakhir Login</th>
                            <th scope="col" class="w-[23%] px-5 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($staff as $member)
                            @php
                                $actor = auth()->user();
                                $isSelf = $actor->is($member);
                                $isPendingInvitation = ! $member->is_active
                                    && $member->latestInvitation !== null
                                    && $member->latestInvitation->used_at === null;
                                $canUpdatePosition = $actor->can('updatePosition', $member);
                                $canChangeMembership = $actor->can('changeMembership', $member);
                                $canResendInvitation = $actor->can('createAdministrator', \App\Models\User::class)
                                    && ! $isSelf;
                            @endphp
                            <tr @class([
                                'transition-colors hover:bg-[#f8fbfa]',
                                'bg-gray-50 text-gray-600 opacity-70' => ! $member->is_active,
                            ])>
                                <td class="max-w-0 px-5 py-4 align-top">
                                    <p class="break-words font-semibold text-gray-900">{{ $member->name }}</p>
                                    <p class="break-all text-gray-600">{{ $member->email }}</p>
                                    @if ($member->isSuperAdmin())
                                        <span class="mt-2 inline-flex min-h-6 items-center rounded-full bg-brand-100 px-2.5 py-0.5 text-xs font-semibold text-brand-700">
                                            Pengurus Utama
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 align-top">
                                    <span class="break-words font-medium text-gray-800">{{ $member->position ?: '—' }}</span>
                                </td>
                                <td class="px-5 py-4 align-top">
                                    @if ($member->is_active)
                                        <span class="inline-flex min-h-7 items-center rounded-full bg-brand-100 px-3 py-1 text-xs font-semibold text-brand-700">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex min-h-7 items-center rounded-full bg-gray-200 px-3 py-1 text-xs font-semibold text-gray-700">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 align-top text-gray-600">
                                    {{ $member->last_login_at?->locale('id')->translatedFormat('j M Y, H:i') ?? 'Belum pernah login' }}
                                </td>
                                <td class="px-5 py-3 align-top">
                                    <div class="flex items-center justify-end gap-2"
                                         x-data="{
                                            open: false,
                                            menuStyle: '',
                                            menuId: 'staff-actions-{{ $member->id }}',
                                            toggleMenu(event) {
                                                this.open = ! this.open;
                                                if (! this.open) {
                                                    return;
                                                }
                                                const rect = event.currentTarget.getBoundingClientRect();
                                                const menuHeight = Math.min(300, window.innerHeight - 16);
                                                const top = Math.max(8, Math.min(rect.bottom + 8, window.innerHeight - menuHeight - 8));
                                                const right = Math.max(8, window.innerWidth - rect.right);
                                                this.menuStyle = `position: fixed; top: ${top}px; right: ${right}px;`;
                                                this.$nextTick(() => {
                                                    const firstItem = document.getElementById(this.menuId).querySelector('[role=menuitem]');
                                                    if (firstItem) {
                                                        firstItem.focus();
                                                    }
                                                });
                                            },
                                            moveMenuFocus(direction) {
                                                const items = Array.from(document.getElementById(this.menuId).querySelectorAll('[role=menuitem]'));
                                                const current = items.indexOf(document.activeElement);
                                                items[(current + direction + items.length) % items.length].focus();
                                            }
                                         }"
                                         @click.outside="open = false"
                                         @keydown.escape.window="if (open) { open = false; $refs.menuButton.focus(); }"
                                         @keydown.tab="open = false">
                                        @if ($canUpdatePosition)
                                            <button type="button"
                                                    class="inline-flex min-h-11 items-center justify-center rounded-[var(--radius-btn)] border border-[#cbd9d3] bg-white px-3 text-sm font-semibold text-brand-700 transition hover:bg-brand-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2"
                                                    aria-label="Ubah jabatan {{ $member->name }}"
                                                    aria-haspopup="dialog"
                                                    @click="$refs.positionDialog.showModal()">
                                                Ubah
                                            </button>
                                            <dialog x-ref="positionDialog"
                                                    id="position-dialog-{{ $member->id }}"
                                                    aria-labelledby="position-dialog-title-{{ $member->id }}"
                                                    class="m-auto max-h-[90vh] w-[calc(100%_-_2rem)] max-w-lg overflow-y-auto rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-0 text-ink shadow-xl backdrop:bg-black/50">
                                                <div class="p-5 sm:p-6">
                                                    <h3 id="position-dialog-title-{{ $member->id }}" class="pr-10 text-lg font-semibold">
                                                        Ubah jabatan
                                                    </h3>
                                                    <p class="mt-1 break-words text-sm text-gray-600">{{ $member->name }}</p>
                                                    <form method="POST" action="{{ route('admin.staff.position', $member) }}" class="mt-5 space-y-4">
                                                        @csrf
                                                        @method('PATCH')
                                                        <div>
                                                            <label for="position-{{ $member->id }}" class="block text-sm font-medium text-gray-700">
                                                                Jabatan
                                                            </label>
                                                            <input id="position-{{ $member->id }}"
                                                                   name="position"
                                                                   value="{{ old('position', $member->position) }}"
                                                                   required
                                                                   maxlength="100"
                                                                   autofocus
                                                                   class="mt-1 block min-h-11 w-full rounded-[var(--radius-input)] border-gray-300 text-base shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500">
                                                        </div>
                                                        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                                            <button type="button"
                                                                    class="inline-flex min-h-11 items-center justify-center rounded-[var(--radius-btn)] border border-gray-300 px-4 text-sm font-semibold text-gray-700 hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2"
                                                                    @click="$refs.positionDialog.close()">
                                                                Batal
                                                            </button>
                                                            <button type="submit"
                                                                    class="inline-flex min-h-11 items-center justify-center rounded-[var(--radius-btn)] bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                                                                Simpan
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </dialog>
                                        @endif

                                        <button type="button"
                                                x-ref="menuButton"
                                                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-[var(--radius-btn)] border border-[#cbd9d3] bg-white px-3 text-xl font-semibold leading-none text-brand-700 transition hover:bg-brand-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2"
                                                aria-label="Aksi untuk {{ $member->name }}"
                                                aria-haspopup="menu"
                                                aria-controls="staff-actions-{{ $member->id }}"
                                                :aria-expanded="open.toString()"
                                                @click="toggleMenu($event)"
                                                @keydown.down.prevent="if (open) { moveMenuFocus(1); } else { toggleMenu($event); }"
                                                @keydown.up.prevent="if (open) { moveMenuFocus(-1); } else { toggleMenu($event); }">
                                            <span aria-hidden="true">⋯</span>
                                        </button>

                                        <template x-teleport="body">
                                            <div x-cloak
                                                 x-show="open"
                                                 id="staff-actions-{{ $member->id }}"
                                                 role="menu"
                                                 aria-label="Aksi untuk {{ $member->name }}"
                                                 :style="menuStyle"
                                                 class="z-[100] max-h-[min(80vh,30rem)] w-72 overflow-y-auto rounded-xl border border-[#dbe5e1] bg-white p-2 text-left shadow-xl"
                                                 @keydown.down.prevent="moveMenuFocus(1)"
                                                 @keydown.up.prevent="moveMenuFocus(-1)"
                                                 @keydown.home.prevent="$el.querySelector('[role=menuitem]').focus()"
                                                 @keydown.end.prevent="Array.from($el.querySelectorAll('[role=menuitem]')).slice(-1)[0].focus()">
                                                @if ($isPendingInvitation)
                                                    <div role="menuitem"
                                                         aria-disabled="true"
                                                         tabindex="0"
                                                         class="rounded-lg px-3 py-2 text-sm text-gray-500">
                                                        <span class="block font-medium">Aktifkan</span>
                                                        <span class="block text-xs">Pengurus harus menerima undangan terlebih dahulu.</span>
                                                    </div>
                                                    @if ($canResendInvitation)
                                                        <form method="POST" action="{{ route('admin.staff.resend-invitation', $member) }}"
                                                              onsubmit="return window.confirm(this.dataset.confirm)"
                                                              data-confirm="Kirim ulang undangan untuk {{ $member->name }}? Tautan sebelumnya tidak akan berlaku lagi.">
                                                            @csrf
                                                            <button type="submit" role="menuitem"
                                                                    class="flex min-h-11 w-full items-center rounded-lg px-3 text-left text-sm font-medium text-brand-700 hover:bg-brand-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                                                                Kirim ulang undangan
                                                            </button>
                                                        </form>
                                                    @else
                                                        <div role="menuitem" aria-disabled="true" tabindex="0" class="rounded-lg px-3 py-2 text-sm text-gray-500">
                                                            <span class="block font-medium">Kirim ulang undangan</span>
                                                            <span class="block text-xs">Hanya super admin yang dapat mengirim ulang undangan.</span>
                                                        </div>
                                                    @endif
                                                @elseif ($isSelf)
                                                    <div role="menuitem" aria-disabled="true" tabindex="0" class="rounded-lg px-3 py-2 text-sm text-gray-500">
                                                        <span class="block font-medium">{{ $member->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                                                        <span class="block text-xs">Tidak dapat menonaktifkan akun sendiri.</span>
                                                    </div>
                                                @elseif ($member->is_active && $member->isSuperAdmin() && $activeSuperAdministratorCount <= 1)
                                                    <div role="menuitem" aria-disabled="true" tabindex="0" class="rounded-lg px-3 py-2 text-sm text-gray-500">
                                                        <span class="block font-medium">Nonaktifkan</span>
                                                        <span class="block text-xs">Pengurus utama tidak dapat dinonaktifkan.</span>
                                                    </div>
                                                @elseif ($canChangeMembership && $member->is_active)
                                                    <form method="POST"
                                                          action="{{ route('admin.staff.deactivate', $member) }}"
                                                          onsubmit="return window.confirm(this.dataset.confirm)"
                                                          data-confirm="Nonaktifkan akun {{ $member->name }}? Akun ini tidak dapat login, tetapi riwayatnya tetap tersimpan.">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" role="menuitem"
                                                                class="flex min-h-11 w-full items-center rounded-lg px-3 text-left text-sm font-medium text-amber-800 hover:bg-amber-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                                                            Nonaktifkan
                                                        </button>
                                                    </form>
                                                @elseif ($canChangeMembership)
                                                    <form method="POST" action="{{ route('admin.staff.activate', $member) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" role="menuitem"
                                                                class="flex min-h-11 w-full items-center rounded-lg px-3 text-left text-sm font-medium text-brand-700 hover:bg-brand-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                                                            Aktifkan
                                                        </button>
                                                    </form>
                                                @else
                                                    <div role="menuitem" aria-disabled="true" tabindex="0" class="rounded-lg px-3 py-2 text-sm text-gray-500">
                                                        <span class="block font-medium">{{ $member->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                                                        <span class="block text-xs">Hanya super admin yang dapat mengubah status pengurus.</span>
                                                    </div>
                                                @endif

                                                @if ($canChangeMembership && ! $isPendingInvitation)
                                                    <div class="my-1 border-t border-gray-100" role="separator"></div>
                                                    <form method="POST"
                                                          action="{{ route('admin.staff.demote', $member) }}"
                                                          onsubmit="return window.confirm(this.dataset.confirm)"
                                                          data-confirm="Turunkan {{ $member->name }} menjadi warga? Akunnya tidak dihapus.">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" role="menuitem"
                                                                class="flex min-h-11 w-full items-center rounded-lg px-3 text-left text-sm font-medium text-gray-700 hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                                                            Jadikan warga
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-gray-600">Belum ada data pengurus.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($staff->hasPages())
                <div class="rounded-xl border border-[#dbe5e1] bg-white px-5 py-4">
                    {{ $staff->links() }}
                </div>
            @endif
        </x-page-container>
    </div>
</x-app-layout>
