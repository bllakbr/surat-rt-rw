<x-warga-layout>
    <x-slot name="title">Dashboard</x-slot>

    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            Dashboard
        </h2>
    </x-slot>

    <div class="py-8">
        <x-page-container class="space-y-6">
            @if (auth()->user()->isWarga())
                <section class="relative isolate overflow-hidden rounded-[var(--radius-card)] bg-gradient-to-br from-brand-700 via-brand-600 to-[#176d5b] p-5 text-white shadow-[var(--shadow-card)] sm:p-6">
                    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_88%_10%,rgba(251,191,36,.16),transparent_24%),radial-gradient(circle_at_12%_100%,rgba(255,255,255,.10),transparent_28%)]"></div>
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <h3 class="dashboard-hero-title">
                                Selamat datang, {{ auth()->user()->name }}
                            </h3>
                            @if (auth()->user()->isVerified())
                                <span class="mt-3 inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-semibold text-white">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    Terverifikasi
                                </span>
                            @endif
                            <p class="mt-3 max-w-xl text-sm leading-6 text-white/85">
                                Layanan pengajuan surat mandiri — ajukan dan pantau status surat pengantar Anda di sini.
                            </p>
                        </div>
                        <div class="shrink-0">
                            @if (auth()->user()->can('create', \App\Models\LetterRequest::class))
                                <a href="{{ route('warga.letter-requests.create') }}"
                                   class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-[#fbbf24] px-5 py-3 text-sm font-semibold text-[#3f2700] shadow-[var(--shadow-sm)] transition hover:bg-[#f59e0b] sm:w-auto">
                                    <span aria-hidden="true" class="me-1">+</span> Ajukan Surat Baru
                                </a>
                            @else
                                <div class="max-w-sm space-y-2 sm:text-right">
                                    <span aria-disabled="true"
                                          tabindex="-1"
                                          class="inline-flex min-h-12 w-full cursor-not-allowed items-center justify-center rounded-xl bg-gray-200 px-5 py-3 text-sm font-semibold text-gray-500 sm:w-auto">
                                        Ajukan Surat Baru
                                    </span>
                                    <p class="text-xs font-semibold text-white/85">Verifikasi profil diperlukan</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </section>
            @else
                <section class="relative isolate overflow-hidden rounded-[var(--radius-card)] bg-gradient-to-br from-brand-700 via-brand-600 to-[#176d5b] p-5 text-white shadow-[var(--shadow-card)] sm:p-6">
                    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_88%_10%,rgba(251,191,36,.16),transparent_24%),radial-gradient(circle_at_12%_100%,rgba(255,255,255,.10),transparent_28%)]"></div>
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-white/70">Area Pengurus</p>
                            <h3 class="mt-1 dashboard-hero-title">
                                Selamat datang, {{ auth()->user()->name }}
                            </h3>
                            <span class="mt-3 inline-flex rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-semibold text-white">
                                {{ auth()->user()->isSuperAdmin() ? 'Super Admin' : 'Pengurus' }}
                            </span>
                            <p class="mt-3 max-w-xl text-sm leading-6 text-white/85">
                                Pantau dan proses permohonan surat warga secara cepat dan tertib.
                            </p>
                        </div>
                        <a href="{{ route('admin.letter-requests.index') }}"
                           class="inline-flex min-h-12 shrink-0 items-center justify-center rounded-xl bg-[#fbbf24] px-5 py-3 text-sm font-semibold text-[#3f2700] shadow-[var(--shadow-sm)] transition hover:bg-[#f59e0b]">
                            Kelola Pengajuan
                        </a>
                    </div>
                </section>
            @endif

            @if (auth()->user()->isWarga())
                @php
                    $verificationUser = auth()->user();
                    $verificationStatus = $verificationUser->verification_status;
                    $verificationStatusCard = match ($verificationStatus) {
                        \App\Enums\UserVerificationStatus::BelumLengkap => [
                            'role' => 'status',
                            'surface' => 'border-amber-200 bg-amber-50',
                            'icon' => 'bg-amber-100 text-amber-800',
                            'title' => 'Lengkapi profil Anda',
                            'description' => 'Isi NIK, nomor HP, alamat, RT, dan RW agar pengurus dapat memverifikasi data Anda.',
                            'action' => 'Lengkapi Profil',
                            'action_url' => route('profile.edit'),
                            'action_style' => 'bg-brand-500 text-white hover:bg-brand-600',
                        ],
                        \App\Enums\UserVerificationStatus::MenungguVerifikasi => [
                            'role' => 'status',
                            'surface' => 'border-sky-200 bg-sky-50',
                            'icon' => 'bg-sky-100 text-sky-800',
                            'title' => 'Menunggu verifikasi pengurus',
                            'description' => 'Data Anda sedang diperiksa pengurus. Anda dapat mengajukan surat setelah verifikasi selesai.',
                            'action' => 'Lihat Profil',
                            'action_url' => route('profile.edit'),
                            'action_style' => 'border border-sky-700 bg-white text-sky-800 hover:bg-sky-100',
                        ],
                        \App\Enums\UserVerificationStatus::Ditolak => [
                            'role' => 'alert',
                            'surface' => 'border-rose-200 bg-rose-50',
                            'icon' => 'bg-rose-100 text-rose-800',
                            'title' => 'Data belum dapat diverifikasi',
                            'description' => 'Data Anda ditolak. Silakan periksa dan lengkapi ulang profil Anda.',
                            'action' => 'Perbaiki Profil',
                            'action_url' => route('profile.edit'),
                            'action_style' => 'bg-brand-500 text-white hover:bg-brand-600',
                        ],
                        \App\Enums\UserVerificationStatus::Terverifikasi => $stats['total'] === 0 ? [
                            'role' => 'status',
                            'surface' => 'border-green-200 bg-green-50',
                            'icon' => 'bg-green-100 text-green-800',
                            'title' => 'Akun terverifikasi',
                            'description' => 'Data Anda sudah diverifikasi pengurus. Anda dapat mengajukan surat sekarang.',
                            'action' => 'Ajukan Surat',
                            'action_url' => route('warga.letter-requests.create'),
                            'action_style' => 'bg-brand-500 text-white hover:bg-brand-600',
                        ] : null,
                    };
                @endphp

                @if ($verificationStatusCard)
                    <section class="box-border flex min-w-0 w-full flex-col gap-4 rounded-[var(--radius-card)] border p-4 shadow-[var(--shadow-card)] {{ $verificationStatusCard['surface'] }} sm:flex-row sm:items-center sm:justify-between sm:p-5" role="{{ $verificationStatusCard['role'] }}">
                        <div class="flex min-w-0 items-start gap-4">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full {{ $verificationStatusCard['icon'] }}" aria-hidden="true">
                                @if ($verificationStatus === \App\Enums\UserVerificationStatus::BelumLengkap)
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10a3 3 0 100-6 3 3 0 000 6zM4 20a8 8 0 0112.4-6.7M14 11l5-5a2 2 0 112.8 2.8l-5 5-4 1 1.2-3.8z"/>
                                    </svg>
                                @elseif ($verificationStatus === \App\Enums\UserVerificationStatus::MenungguVerifikasi)
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                @elseif ($verificationStatus === \App\Enums\UserVerificationStatus::Ditolak)
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.3 3.86L1.82 18.5A2 2 0 003.55 21h16.9a2 2 0 001.73-2.5L13.7 3.86a2 2 0 00-3.4 0z"/>
                                    </svg>
                                @else
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7m2 5a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                @endif
                            </span>
                            <div class="min-w-0 flex-1">
                                <h3 class="font-semibold text-ink">{{ $verificationStatusCard['title'] }}</h3>
                                <p class="mt-1 break-words text-sm leading-6 text-ink">
                                    {{ $verificationStatusCard['description'] }}
                                </p>
                                @if ($verificationStatus === \App\Enums\UserVerificationStatus::Ditolak && $verificationUser->verification_rejected_reason)
                                    <p class="mt-2 break-words text-sm font-semibold text-rose-900">{{ $verificationUser->verification_rejected_reason }}</p>
                                @endif
                            </div>
                        </div>
                        <a href="{{ $verificationStatusCard['action_url'] }}" class="inline-flex min-h-11 w-full shrink-0 items-center justify-center rounded-[var(--radius-btn)] px-4 py-2 text-center text-sm font-semibold shadow-[var(--shadow-sm)] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 {{ $verificationStatusCard['action_style'] }} sm:w-auto">
                            {{ $verificationStatusCard['action'] }}
                        </a>
                    </section>
                @endif

                @if ($stats['total'] > 0)
                    @php
                        $diproses = $stats['diajukan'] + $stats['sedang_ditinjau'] + $stats['perlu_perbaikan'];
                    @endphp
                    <section aria-label="Ringkasan Pengajuan" class="grid grid-cols-2 gap-3 md:grid-cols-4">
                        <div class="rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-4 shadow-[var(--shadow-card)]">
                            <div class="text-xs font-semibold uppercase tracking-wide text-[#66736f]">Total</div>
                            <div class="dashboard-stat-value mt-2 text-3xl text-ink">{{ $stats['total'] }}</div>
                        </div>
                        <div class="rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-4 shadow-[var(--shadow-card)]">
                            <div class="text-xs font-semibold uppercase tracking-wide text-[#66736f]">Diproses</div>
                            <div class="dashboard-stat-value mt-2 text-3xl text-brand-700">{{ $diproses }}</div>
                        </div>
                        <div class="rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-4 shadow-[var(--shadow-card)]">
                            <div class="text-xs font-semibold uppercase tracking-wide text-[#66736f]">Selesai</div>
                            <div class="dashboard-stat-value mt-2 text-3xl text-[#08705a]">{{ $stats['selesai'] }}</div>
                        </div>
                        <div class="rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-4 shadow-[var(--shadow-card)]">
                            <div class="text-xs font-semibold uppercase tracking-wide text-[#66736f]">Ditolak</div>
                            <div class="dashboard-stat-value mt-2 text-3xl text-red-700">{{ $stats['ditolak'] }}</div>
                        </div>
                    </section>
                @endif
            @elseif (auth()->user()->isAdmin() || $stats['total'] > 0)
                {{-- Kartu Statistik Status Surat --}}
                @php
                    $adminStatCards = [
                        ['label' => 'Total', 'value' => $stats['total'], 'dot' => 'bg-[#64748b]', 'description' => 'Semua riwayat surat'],
                        ['label' => 'Diajukan', 'value' => $stats['diajukan'], 'dot' => 'bg-slate-500', 'description' => 'Perlu ditinjau'],
                        ['label' => 'Sedang Ditinjau', 'value' => $stats['sedang_ditinjau'], 'dot' => 'bg-sky-500', 'description' => 'Dalam proses pengurus'],
                        ['label' => 'Perlu Perbaikan', 'value' => $stats['perlu_perbaikan'], 'dot' => 'bg-amber-500', 'description' => 'Menunggu perbaikan warga'],
                        ['label' => 'Disetujui', 'value' => $stats['disetujui'], 'dot' => 'bg-green-500', 'description' => 'Siap dicetak'],
                        ['label' => 'Selesai', 'value' => $stats['selesai'], 'dot' => 'bg-brand-700', 'description' => 'Proses selesai'],
                        ['label' => 'Ditolak', 'value' => $stats['ditolak'], 'dot' => 'bg-rose-500', 'description' => 'Tidak dapat diproses'],
                        ['label' => 'Dibatalkan', 'value' => $stats['dibatalkan'], 'dot' => 'bg-gray-500', 'description' => 'Dibatalkan warga'],
                    ];
                @endphp
                <section aria-label="Ringkasan pengajuan" class="grid grid-cols-2 gap-3 md:grid-cols-4">
                    @foreach ($adminStatCards as $statCard)
                        <article class="min-w-0 rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-4 shadow-[var(--shadow-card)]">
                            <div class="flex items-center gap-2 text-xs font-semibold text-[#66736f]">
                                <span class="h-2 w-2 shrink-0 rounded-full {{ $statCard['dot'] }}" aria-hidden="true"></span>
                                {{ $statCard['label'] }}
                            </div>
                            <div class="dashboard-stat-value mt-2 text-3xl text-ink">{{ $statCard['value'] }}</div>
                            <div class="mt-1 text-xs leading-5 text-[#66736f]">{{ $statCard['description'] }}</div>
                        </article>
                    @endforeach
                </section>
            @endif

            {{-- Antrian pengajuan yang perlu ditindaklanjuti pengurus --}}
            @if (auth()->user()->isAdmin())
                <div class="grid gap-4 lg:grid-cols-3">
                    <a href="{{ route('admin.letter-requests.index', ['action' => 'needs_action']) }}"
                       class="flex min-h-36 items-center justify-between rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-5 shadow-[var(--shadow-card)] transition hover:border-brand-500 hover:shadow-[var(--shadow-card-hover)]">
                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wide text-rose-700">Perlu Tindakan</div>
                            <div class="dashboard-stat-value mt-2 text-3xl text-ink">{{ $stats['perlu_tindakan'] }}</div>
                            <div class="mt-1 text-sm text-[#66736f]">Pengajuan perlu ditinjau</div>
                        </div>
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-700">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </a>

                    <div class="min-w-0 overflow-hidden rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white shadow-[var(--shadow-card)] lg:col-span-2">
                        <div class="flex items-center justify-between border-b border-[#e4ebe8] px-4 py-4">
                            <h3 class="font-semibold text-ink">Antrian Pengajuan</h3>
                            <a href="{{ route('admin.letter-requests.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">Lihat semua</a>
                        </div>
                        @forelse ($actionQueue as $item)
                            <div class="flex items-center justify-between gap-4 border-b border-[#edf2ef] px-4 py-3 last:border-b-0">
                                <div class="min-w-0">
                                    <div class="truncate font-semibold text-ink">{{ $item->user->name }}</div>
                                    <div class="truncate text-xs text-[#66736f]">
                                        {{ $item->letterType->name }} ·
                                        {{ $item->created_at->locale('id')->diffForHumans() }}
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    @if ($item->created_at->lt(now()->subDays(2)))
                                        <span class="hidden rounded-full bg-rose-100 px-2 py-1 text-xs font-semibold text-rose-700 sm:inline-flex">
                                            Menunggu lebih dari 2 hari
                                        </span>
                                    @endif
                                    <a href="{{ route('admin.letter-requests.show', $item) }}"
                                       class="inline-flex min-h-11 items-center rounded-[var(--radius-btn)] border border-[#dbe5e1] px-3 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                                        Tinjau
                                    </a>
                                </div>
                            </div>
                        @empty
                            <div class="p-4 text-sm text-gray-500">Tidak ada pengajuan yang perlu ditindaklanjuti.</div>
                        @endforelse
                    </div>
                </div>
            @endif

            {{-- Kartu info tambahan untuk pengurus (total warga dan jenis surat) --}}
            @if (auth()->user()->isAdmin())
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <a href="{{ route('admin.warga.index') }}"
                       class="flex items-center justify-between rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-5 shadow-[var(--shadow-card)] transition hover:border-brand-500">
                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wide text-[#66736f]">Warga Terdaftar</div>
                            <div class="dashboard-stat-value mt-2 text-2xl text-ink">{{ $stats['total_warga'] }} Orang</div>
                        </div>
                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-700">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        </div>
                    </a>
                    <a href="{{ route('admin.letter-types.index') }}"
                       class="flex items-center justify-between rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-5 shadow-[var(--shadow-card)] transition hover:border-brand-500">
                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wide text-[#66736f]">Jenis Surat Aktif</div>
                            <div class="dashboard-stat-value mt-2 text-2xl text-ink">{{ $stats['total_jenis'] }} Jenis</div>
                        </div>
                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-700">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                    </a>
                </div>

                @if ($stats['total_jenis'] === 0)
                    <div class="flex flex-col items-start justify-between gap-3 p-4 text-sm text-yellow-800 border border-yellow-200 rounded-lg bg-yellow-50 sm:flex-row sm:items-center">
                        <span>Belum ada jenis surat, warga belum bisa mengajukan.</span>
                        <x-primary-button href="{{ route('admin.letter-types.create') }}">
                            Tambah Jenis Surat
                        </x-primary-button>
                    </div>
                @endif
            @endif

            @if (auth()->user()->isWarga())
                <section class="overflow-hidden rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white shadow-[var(--shadow-card)]" aria-labelledby="recent-letter-heading">
                    <div class="flex items-center justify-between gap-3 border-b border-[#e4ebe8] px-4 py-4 sm:px-5">
                        <h3 id="recent-letter-heading" class="text-base font-semibold text-ink">Pengajuan Terakhir</h3>
                        @if ($recentRequests->isNotEmpty())
                            <a href="{{ route('warga.letter-requests.index') }}" class="inline-flex min-h-11 items-center rounded-xl px-2 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                                Lihat Semua
                                <span aria-hidden="true" class="ms-1">&rarr;</span>
                            </a>
                        @endif
                    </div>

                    @if ($recentRequests->isEmpty())
                        <div class="flex flex-col items-center px-4 py-10 text-center">
                            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-700" aria-hidden="true">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </span>
                            <p class="mt-3 font-semibold text-ink">Belum ada pengajuan</p>
                            <p class="mt-1 max-w-sm text-sm leading-6 text-[#66736f]">Ajukan surat pertama Anda setelah profil diverifikasi.</p>
                            @if (auth()->user()->can('create', \App\Models\LetterRequest::class))
                                <a href="{{ route('warga.letter-requests.create') }}" class="mt-4 inline-flex min-h-11 items-center justify-center rounded-xl bg-brand-500 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-600">
                                    Ajukan Surat
                                </a>
                            @else
                                <span aria-disabled="true" tabindex="-1" class="mt-4 inline-flex min-h-11 items-center justify-center rounded-xl bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-500">
                                    Ajukan Surat
                                </span>
                            @endif
                        </div>
                    @else
                        <div class="hidden md:block">
                            <x-table>
                                <thead>
                                    <tr>
                                        <x-table-heading label="Tanggal" />
                                        <x-table-heading label="Jenis Surat" />
                                        <x-table-heading label="Keperluan" />
                                        <x-table-heading label="Status" />
                                        <x-table-heading label="Aksi" class="text-right" />
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#e4ebe8]">
                                    @foreach ($recentRequests as $item)
                                        <tr>
                                            <td class="px-4 py-4 text-sm text-[#66736f] whitespace-nowrap">
                                                {{ $item->created_at->locale('id')->translatedFormat('j M Y, H:i') }}
                                            </td>
                                            <td class="px-4 py-4">
                                                <div class="font-semibold text-ink">{{ $item->letterType->name }}</div>
                                                @if ($item->letter_number)
                                                    <div class="mt-1 font-mono text-xs text-[#66736f]">{{ $item->letter_number }}</div>
                                                @endif
                                            </td>
                                            <td class="px-4 py-4 text-sm text-[#66736f]">
                                                {{ \Illuminate\Support\Str::limit($item->purpose, 45) }}
                                            </td>
                                            <td class="px-4 py-4 whitespace-nowrap">
                                                <x-status-badge :status="$item->status" />
                                            </td>
                                            <td class="px-4 py-4 text-right whitespace-nowrap">
                                                <a href="{{ route('warga.letter-requests.show', $item) }}" class="inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                                                    Detail
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </x-table>
                        </div>

                        <div class="grid gap-3 p-3 md:hidden">
                            @foreach ($recentRequests as $item)
                                <article class="rounded-xl border border-[#dbe5e1] p-4">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="font-semibold text-ink">{{ $item->letterType->name }}</p>
                                            @if ($item->letter_number)
                                                <p class="mt-1 font-mono text-xs text-[#66736f]">{{ $item->letter_number }}</p>
                                            @endif
                                        </div>
                                        <x-status-badge :status="$item->status" />
                                    </div>
                                    <p class="mt-3 text-sm leading-5 text-[#66736f]">{{ \Illuminate\Support\Str::limit($item->purpose, 80) }}</p>
                                    <div class="mt-3 flex items-center justify-between gap-3 border-t border-[#e4ebe8] pt-3">
                                        <time class="text-xs text-[#66736f]">{{ $item->created_at->locale('id')->translatedFormat('j M Y, H:i') }}</time>
                                        <a href="{{ route('warga.letter-requests.show', $item) }}" class="inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                                            Detail
                                        </a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </section>
            @else
            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="flex items-center justify-between p-6 border-b border-gray-100">
                    <h3 class="text-base font-semibold text-gray-900">
                        {{ auth()->user()->isAdmin() ? 'Pengajuan Surat Masuk Terbaru' : 'Pengajuan Surat Terakhir Saya' }}
                    </h3>
                    <a href="{{ auth()->user()->isAdmin() ? route('admin.letter-requests.index') : route('warga.letter-requests.index') }}"
                       class="text-sm font-medium text-indigo-600 hover:text-indigo-500 hover:underline">
                        Lihat Semua &rarr;
                    </a>
                </div>

                <x-table>
                        <thead>
                            <tr>
                                <x-table-heading label="Tanggal" />
                                @if (auth()->user()->isAdmin())
                                    <x-table-heading label="Pemohon" />
                                @endif
                                <x-table-heading label="Jenis Surat" />
                                @if (auth()->user()->isWarga())
                                    <x-table-heading label="Keperluan" />
                                @endif
                                <x-table-heading label="Status" />
                                <x-table-heading label="Aksi" class="text-right" />
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($recentRequests as $item)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-gray-600">
                                        {{ $item->created_at->locale('id')->translatedFormat('j M Y, H:i') }}
                                    </td>
                                    @if (auth()->user()->isAdmin())
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="font-medium text-gray-900">{{ $item->user->name }}</div>
                                            <div class="text-xs text-gray-500">RT {{ $item->user->rt }} / RW {{ $item->user->rw }}</div>
                                        </td>
                                    @endif
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-gray-900">{{ $item->letterType->name }}</div>
                                        @if ($item->letter_number)
                                            <div class="text-xs font-mono text-gray-500">{{ $item->letter_number }}</div>
                                        @endif
                                    </td>
                                    @if (auth()->user()->isWarga())
                                        <td class="px-6 py-4 text-gray-600">
                                            {{ \Illuminate\Support\Str::limit($item->purpose, 45) }}
                                        </td>
                                    @endif
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <x-status-badge :status="$item->status" />
                                    </td>
                                    <td class="px-6 py-4 text-right whitespace-nowrap space-x-2">
                                        @if (auth()->user()->isAdmin())
                                            <a href="{{ route('admin.letter-requests.show', $item) }}"
                                               class="text-indigo-600 hover:underline">Detail</a>
                                            @can('print', $item)
                                                <a href="{{ route('admin.letter-requests.pdf.preview', $item) }}"
                                                   target="_blank"
                                                   rel="noopener"
                                                   class="font-medium text-gray-600 hover:underline">Pratinjau</a>
                                                <a href="{{ route('admin.letter-requests.pdf', $item) }}"
                                                   download
                                                   class="font-medium text-green-600 hover:underline">Unduh PDF</a>
                                            @endcan
                                        @else
                                            <a href="{{ route('warga.letter-requests.show', $item) }}"
                                               class="text-indigo-600 hover:underline">Detail</a>
                                            @can('print', $item)
                                                <a href="{{ route('warga.letter-requests.pdf.preview', $item) }}"
                                                   target="_blank"
                                                   rel="noopener"
                                                   class="font-medium text-gray-600 hover:underline">Pratinjau</a>
                                                <a href="{{ route('warga.letter-requests.pdf', $item) }}"
                                                   download
                                                   class="font-medium text-green-600 hover:underline">Unduh PDF</a>
                                            @endcan
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ auth()->user()->isAdmin() ? 5 : 5 }}" class="px-6 py-8 text-center text-gray-500">
                                        @if (auth()->user()->isAdmin())
                                            Belum ada permohonan surat dari warga.
                                        @else
                                            Anda belum pernah mengajukan surat.
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                </x-table>
            </div>
            @endif
        </x-page-container>
    </div>
</x-warga-layout>
