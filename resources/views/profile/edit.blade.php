<x-warga-layout>
    <x-slot name="title">Profil Saya</x-slot>

    <x-slot name="header">
        <h2 class="text-ink">
            Profil Saya
        </h2>
    </x-slot>

    @if ($user->isWarga())
        <div class="py-6 sm:py-8">
            <x-page-container class="space-y-5">
                @php
                    $initials = collect(preg_split('/\s+/', trim($user->name)))
                        ->filter()
                        ->take(2)
                        ->map(fn ($part) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($part, 0, 1)))
                        ->implode('');
                    $statusDescriptions = [
                        \App\Enums\UserVerificationStatus::BelumLengkap->value => 'Lengkapi data diri agar pengurus dapat memverifikasi profil.',
                        \App\Enums\UserVerificationStatus::MenungguVerifikasi->value => 'Data profil Anda sedang diperiksa pengurus.',
                        \App\Enums\UserVerificationStatus::Terverifikasi->value => 'Profil Anda terverifikasi dan dapat mengajukan surat.',
                        \App\Enums\UserVerificationStatus::Ditolak->value => 'Profil ditolak. Perbaiki data sesuai alasan pengurus.',
                    ];
                    $statusDescription = $statusDescriptions[$user->verification_status->value] ?? '';
                @endphp

                <section class="rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-4 shadow-[var(--shadow-card)] sm:p-5" aria-label="Ringkasan profil">
                    <div class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-brand-500 text-lg font-semibold text-white" aria-hidden="true">
                                {{ $initials ?: 'W' }}
                            </span>
                            <div class="min-w-0">
                                <h3 class="truncate text-lg font-semibold text-ink">{{ $user->name }}</h3>
                                <p class="mt-1 break-all text-sm text-[#66736f]">{{ $user->email }}</p>
                            </div>
                        </div>
                        <div class="max-w-md">
                            <span class="inline-flex rounded-full px-3 py-1 text-sm font-semibold {{ $user->verification_status->badgeClasses() }}">
                                {{ $user->verification_status->label() }}
                            </span>
                            <p class="mt-2 text-sm leading-5 text-[#66736f]">{{ $statusDescription }}</p>
                            @if ($user->verification_status === \App\Enums\UserVerificationStatus::Ditolak && $user->verification_rejected_reason)
                                <p class="mt-1 text-sm font-semibold text-red-700">{{ $user->verification_rejected_reason }}</p>
                            @endif
                        </div>
                    </div>
                </section>

                <nav class="grid grid-cols-2 gap-2 lg:hidden" aria-label="Navigasi bagian profil">
                    <a href="#data-diri" class="inline-flex min-h-11 items-center rounded-xl border border-[#dbe5e1] bg-white px-3 text-sm font-semibold text-brand-700">Data Diri</a>
                    <a href="#dokumen" class="inline-flex min-h-11 items-center rounded-xl border border-[#dbe5e1] bg-white px-3 text-sm font-semibold text-brand-700">Dokumen</a>
                    <a href="#notifikasi" class="inline-flex min-h-11 items-center rounded-xl border border-[#dbe5e1] bg-white px-3 text-sm font-semibold text-brand-700">Notifikasi</a>
                    <a href="#keamanan" class="inline-flex min-h-11 items-center rounded-xl border border-[#dbe5e1] bg-white px-3 text-sm font-semibold text-brand-700">Keamanan</a>
                    <a href="#zona-berbahaya" class="inline-flex min-h-11 items-center rounded-xl border border-red-200 bg-white px-3 text-sm font-semibold text-red-700">Zona Berbahaya</a>
                </nav>

                <div class="grid min-w-0 gap-5 lg:grid-cols-[220px_minmax(0,1fr)] lg:items-start">
                    <aside class="hidden lg:block lg:sticky lg:top-24">
                        <nav class="rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-2 shadow-[var(--shadow-card)]" aria-label="Navigasi bagian profil">
                            <a href="#data-diri" class="flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-[#495651] hover:bg-brand-50 hover:text-brand-700">Data Diri</a>
                            <a href="#dokumen" class="flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-[#495651] hover:bg-brand-50 hover:text-brand-700">Dokumen</a>
                            <a href="#notifikasi" class="flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-[#495651] hover:bg-brand-50 hover:text-brand-700">Notifikasi</a>
                            <a href="#keamanan" class="flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-[#495651] hover:bg-brand-50 hover:text-brand-700">Keamanan</a>
                            <a href="#zona-berbahaya" class="flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-red-700 hover:bg-red-50">Zona Berbahaya</a>
                        </nav>
                    </aside>

                    <div class="min-w-0 space-y-5">
                        @include('profile.partials.update-profile-information-form')
                        @include('profile.partials.update-password-form')
                        @include('profile.partials.delete-user-form')
                    </div>
                </div>
            </x-page-container>
        </div>
    @else
        <div class="py-8">
            <x-page-container class="space-y-6">
                <section class="rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-4 shadow-[var(--shadow-card)] sm:p-6" aria-label="Ringkasan profil">
                    @php
                        $adminInitials = collect(preg_split('/\s+/', trim($user->name)))
                            ->filter()
                            ->take(2)
                            ->map(fn ($part) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($part, 0, 1)))
                            ->implode('');
                    @endphp
                    <div class="flex items-center gap-4">
                        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-brand-500 text-lg font-semibold text-white" aria-hidden="true">
                            {{ $adminInitials ?: 'P' }}
                        </span>
                        <div class="min-w-0">
                            <h2 class="truncate text-lg font-semibold text-ink">{{ $user->name }}</h2>
                            <p class="break-all text-sm text-[#66736f]">{{ $user->email }}</p>
                            <span class="mt-2 inline-flex rounded-full bg-brand-100 px-3 py-1 text-xs font-semibold text-brand-700">
                                {{ $user->isSuperAdmin() ? 'Super Admin' : 'Pengurus' }}
                            </span>
                        </div>
                    </div>
                </section>
                <div class="rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-4 shadow-[var(--shadow-card)] sm:p-6">
                    @include('profile.partials.update-profile-information-form')
                </div>
                <div class="rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-4 shadow-[var(--shadow-card)] sm:p-6">
                    <div class="max-w-xl">
                        @include('profile.partials.update-password-form')
                    </div>
                </div>
                <div class="rounded-[var(--radius-card)] border border-red-200 bg-white p-4 shadow-[var(--shadow-card)] sm:p-6">
                    <div class="max-w-xl">
                        @include('profile.partials.delete-user-form')
                    </div>
                </div>
            </x-page-container>
        </div>
    @endif
</x-warga-layout>
