<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f5c4d">
    <meta name="description" content="Layanan pengajuan surat pengantar RT/RW secara daring yang mudah dipantau dan dapat diverifikasi.">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="Layanan Surat Pengantar RT/RW | {{ config('app.name', 'Surat RT/RW') }}">
    <meta property="og:description" content="Ajukan surat pengantar RT/RW secara daring, siapkan dokumen, dan pantau proses pengajuan.">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="{{ asset('favicon.svg') }}">
    <title>Beranda | {{ config('app.name', 'Surat RT/RW') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <x-font-loader />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas font-sans text-ink antialiased tracking-[0]">
    @php
        $hasValue = fn ($value): bool => filled($value) && trim((string) $value) !== '-';
        $rtRwIdentity = collect([
            $hasValue($settings->rt_name) ? 'RT '.$settings->rt_name : null,
            $hasValue($settings->rw_name) ? 'RW '.$settings->rw_name : null,
        ])
            ->filter()
            ->implode(' / ');
        $kelurahanIdentity = $hasValue($settings->kelurahan) ? 'Kelurahan '.$settings->kelurahan : null;
        $identitySummary = collect([$rtRwIdentity, $kelurahanIdentity])->filter()->implode(' · ');
        $identityShort = $rtRwIdentity !== '' ? str_replace(' / ', '/', $rtRwIdentity) : null;
        $hasWhatsapp = $hasValue($settings->whatsapp) && filled($whatsappUrl);
        $hasSecretariat = $hasValue($settings->secretariat_address) && filled($mapsUrl);
        $hasServiceHours = $settings->exists && $hasValue($settings->service_hours);
        $landingCtaUrl = route('register');
        $landingCtaLabel = 'Daftar';

        if (auth()->check()) {
            $landingUser = auth()->user();
            [$landingCtaUrl, $landingCtaLabel] = match (true) {
                $landingUser->isAdmin() => [route('dashboard'), 'Buka Dashboard'],
                $landingUser->isVerified() => [route('warga.letter-requests.create'), 'Ajukan Surat'],
                $landingUser->verification_status === \App\Enums\UserVerificationStatus::BelumLengkap => [route('profile.edit'), 'Lengkapi Profil'],
                $landingUser->verification_status === \App\Enums\UserVerificationStatus::MenungguVerifikasi => [route('profile.edit'), 'Menunggu Verifikasi'],
                $landingUser->verification_status === \App\Enums\UserVerificationStatus::Ditolak => [route('profile.edit'), 'Perbaiki Profil'],
            };
        }
    @endphp

    <header data-site-header class="sticky top-0 z-50 border-b border-transparent bg-[#f6f8f7] backdrop-blur-xl transition-shadow">
        <div class="mx-auto flex min-h-16 w-full max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex min-h-11 min-w-0 flex-1 items-center gap-2.5" aria-label="Beranda Surat RT/RW">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-500 text-white shadow-[var(--shadow-sm)]">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M5 21V5a2 2 0 012-2h10a2 2 0 012 2v16M9 7h1m4 0h1M9 11h1m4 0h1M9 15h1m4 0h1m-6 6v-3h4v3"/>
                    </svg>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-semibold tracking-normal sm:text-base">{{ config('app.name', 'Surat RT/RW') }}</span>
                    @if ($identitySummary !== '')
                        <span class="hidden text-xs font-semibold text-[#495651] min-[480px]:block">{{ $identitySummary }}</span>
                        @if ($identityShort !== null)
                            <span class="block text-xs font-semibold text-[#495651] min-[480px]:hidden">{{ $identityShort }}</span>
                        @endif
                    @endif
                </span>
            </a>

            <nav class="hidden items-center gap-2 lg:flex" aria-label="Navigasi utama">
                <a href="#jenis-surat" data-nav-link aria-current="false" class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-[#495651] transition hover:bg-brand-50">Jenis Surat</a>
                <a href="#cara-kerja" data-nav-link aria-current="false" class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-[#495651] transition hover:bg-brand-50">Cara Kerja</a>
                <a href="#cek-keaslian" data-nav-link aria-current="false" class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-[#495651] transition hover:bg-brand-50">Cek Keaslian</a>
                <a href="#faq" data-nav-link aria-current="false" class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-[#495651] transition hover:bg-brand-50">FAQ</a>
            </nav>

            <div class="hidden shrink-0 items-center gap-2 sm:flex">
                @auth
                    <a href="{{ $landingCtaUrl }}"
                       class="inline-flex min-h-11 items-center rounded-xl bg-brand-500 px-3 text-sm font-semibold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-brand-600 sm:px-4">
                        {{ $landingCtaLabel }}
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center rounded-xl px-2.5 text-sm font-semibold text-brand-700 transition hover:bg-brand-50 sm:px-3">Masuk</a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="inline-flex min-h-11 items-center rounded-xl bg-brand-500 px-3 text-sm font-semibold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-brand-600 sm:px-4">Daftar</a>
                    @endif
                @endauth
            </div>

            @guest
                <a data-mobile-login href="{{ route('login') }}" class="inline-flex min-h-11 shrink-0 items-center rounded-xl border border-brand-100 bg-white px-3 text-sm font-semibold text-brand-700 sm:hidden">Masuk</a>
            @endguest

            <div x-data="{ open: false }" class="relative shrink-0 lg:hidden">
                <button type="button"
                        class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-[#cbd8d3] bg-white text-brand-700"
                        x-on:click="open = ! open"
                        x-bind:aria-expanded="open.toString()"
                        x-on:keydown.escape.window="open = false"
                        aria-controls="mobile-navigation"
                        x-bind:aria-label="open ? 'Tutup menu navigasi' : 'Buka menu navigasi'">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <nav id="mobile-navigation"
                     x-show="open"
                     x-cloak
                     x-on:click.away="open = false"
                     class="absolute right-0 top-14 w-[min(18rem,calc(100vw-2rem))] rounded-[var(--radius-card)] border border-[#cbd8d3] bg-white p-3 text-ink shadow-[var(--shadow-lg)]"
                     aria-label="Navigasi utama mobile">
                    <div class="grid gap-2">
                        <a href="#jenis-surat" data-nav-link x-on:click="open = false" class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-[#495651]">Jenis Surat</a>
                        <a href="#cara-kerja" data-nav-link x-on:click="open = false" class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-[#495651]">Cara Kerja</a>
                        <a href="#cek-keaslian" data-nav-link x-on:click="open = false" class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-[#495651]">Cek Keaslian</a>
                        <a href="#faq" data-nav-link x-on:click="open = false" class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-[#495651]">FAQ</a>
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-2 border-t border-[#e4ebe8] pt-3">
                        @auth
                            <a href="{{ $landingCtaUrl }}"
                               class="inline-flex min-h-11 items-center justify-center rounded-xl bg-brand-500 px-3 text-sm font-semibold text-white">
                                {{ $landingCtaLabel }}
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-brand-100 px-3 text-sm font-semibold text-brand-700">Masuk</a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-brand-500 px-3 text-sm font-semibold text-white">Daftar</a>
                            @endif
                        @endauth
                    </div>
                </nav>
            </div>
        </div>
    </header>

    <main>
        <section id="beranda" class="relative isolate scroll-mt-21 overflow-hidden bg-brand-700 text-white">
            <div class="absolute inset-0 -z-20 bg-[radial-gradient(circle_at_88%_5%,rgba(251,191,36,.08),transparent_22%),linear-gradient(135deg,#083d33_0%,#0f5c4d_58%,#176d5b_100%)]"></div>

            <div class="mx-auto grid w-full min-w-0 max-w-7xl grid-cols-[minmax(0,1fr)] gap-12 px-4 py-8 sm:px-6 sm:py-16 lg:grid-cols-[minmax(0,1fr)_minmax(0,.82fr)] lg:items-center lg:px-8 lg:py-20">
                <div class="min-w-0 max-w-2xl">
                    @if ($identitySummary !== '')
                        <p class="inline-flex max-w-full flex-wrap items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-2 text-xs font-semibold tracking-normal text-white/90 backdrop-blur [overflow-wrap:anywhere]">
                            <span class="h-2 w-2 rounded-full bg-[#fbbf24]"></span>
                            {{ $identitySummary }}
                        </p>
                    @endif
                    <h1 class="landing-h1 mt-6">
                        Butuh surat apa <br class="hidden sm:block">hari ini?
                    </h1>
                    <p class="landing-paragraph mt-6 text-base leading-7 text-white/90 sm:text-lg">
                        Ajukan surat pengantar RT/RW dari rumah, siapkan dokumen dengan jelas, dan ikuti prosesnya sampai diterbitkan.
                    </p>
                    <div class="mt-7 flex min-w-0 flex-wrap items-center gap-3 sm:mt-8">
                        @guest
                            <a data-landing-hero-register href="{{ route('register') }}" class="landing-button inline-flex min-h-11 items-center justify-center bg-[#fbbf24] px-5 py-2.5 text-base font-semibold text-[#3f2700] shadow-[var(--shadow-sm)] transition hover:-translate-y-0.5 hover:bg-[#f59e0b]">
                                Daftar
                            </a>
                            <a data-landing-hero-login href="{{ route('login') }}" class="landing-button inline-flex min-h-11 items-center justify-center border border-white/50 bg-transparent px-5 py-2.5 text-base font-semibold text-white transition hover:bg-white/10">
                                Masuk
                            </a>
                        @else
                            <a href="{{ $landingCtaUrl }}" class="landing-button inline-flex min-h-11 items-center justify-center bg-[#fbbf24] px-5 py-2.5 text-base font-semibold text-[#3f2700] shadow-[var(--shadow-sm)] transition hover:-translate-y-0.5 hover:bg-[#f59e0b]">
                                {{ $landingCtaLabel }}
                            </a>
                            <a href="#jenis-surat" class="inline-flex min-h-11 items-center text-sm font-semibold text-white underline decoration-white/50 underline-offset-4 hover:text-[#fbbf24]">
                                Lihat Jenis Surat
                            </a>
                        @endauth
                    </div>
                    @guest
                        <a href="#jenis-surat" class="mt-2 inline-flex min-h-11 items-center text-sm font-semibold text-white underline decoration-white/50 underline-offset-4 hover:text-[#fbbf24]">
                            Lihat Jenis Surat
                        </a>
                    @endguest
                    <div class="mt-7 flex min-w-0 items-start gap-3 border-t border-white/15 pt-5 text-sm leading-6 text-white/90 sm:text-base">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white/10 text-[#fbbf24]">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4l2.5 2.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <p class="min-w-0 font-medium [overflow-wrap:anywhere]">
                            Pengajuan diproses pada jam layanan.
                            @if ($hasServiceHours)
                                <span class="text-white/90">· {{ $settings->service_hours }}</span>
                            @endif
                        </p>
                    </div>
                </div>

                <div role="region" aria-label="Contoh tampilan surat" class="hidden min-w-0 sm:block">
                    <div class="relative mx-auto w-full max-w-lg">
                        <div class="absolute -inset-5 -z-10 hidden rounded-[2.25rem] bg-white/10 blur-sm sm:block"></div>
                        <div class="absolute right-3 top-3 z-10 rounded-full bg-[#fbbf24] px-3 py-1.5 text-xs font-semibold tracking-normal text-[#3f2700] shadow-lg">CONTOH</div>
                        <div class="rounded-[var(--radius-card)] border border-white/25 bg-white p-4 text-ink shadow-[var(--shadow-lg)] sm:p-6">
                            <div class="flex items-start justify-between gap-4 pr-20">
                                <div>
                                    <p class="text-xs font-semibold tracking-[0.08em] text-brand-600">SURAT PENGANTAR</p>
                                    <p class="mt-2 text-lg font-semibold sm:text-xl">Dokumen layanan warga</p>
                                </div>
                            </div>
                            <div class="mt-5 rounded-2xl border border-[#dde7e3] bg-[#f7faf8] p-3 sm:p-4">
                                <p class="text-sm font-semibold text-[#56635f]">Tahapan selesai</p>
                                <ol class="relative mt-4 grid grid-cols-4 gap-2" aria-label="Tahapan surat">
                                    <li class="absolute left-[12.5%] right-[12.5%] top-4 h-0.5 bg-[#d8e3df]" aria-hidden="true"></li>
                                    @foreach (['Diajukan', 'Ditinjau', 'Disetujui', 'Terbit'] as $stepIndex => $step)
                                        <li class="relative text-center">
                                            <span class="{{ $stepIndex < 3 ? 'bg-brand-500 text-white' : 'border-2 border-[#f59e0b] bg-[#fffbeb] text-[#92400e]' }} mx-auto flex h-8 w-8 items-center justify-center rounded-full shadow-[var(--shadow-sm)]" aria-current="{{ $stepIndex === 3 ? 'step' : 'false' }}">
                                                @if ($stepIndex < 3)
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.6" d="M5 13l4 4L19 7"/>
                                                    </svg>
                                                @else
                                                    <span class="text-xs font-semibold">4</span>
                                                @endif
                                            </span>
                                            <span class="mt-2 block text-[13px] font-semibold leading-4 text-[#495651]">{{ $step }}</span>
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                            <div class="mt-5 flex items-center justify-between gap-4">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[#56635f]">Pemeriksaan digital</p>
                                    <p class="mt-1 text-sm leading-5 text-[#56635f]">Kode QR untuk verifikasi surat</p>
                                </div>
                                <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-xl border border-[#dde7e3] bg-white p-2 sm:h-24 sm:w-24" role="img" aria-label="Contoh kode QR verifikasi surat">
                                    <svg class="h-full w-full text-ink" viewBox="0 0 64 64" fill="currentColor">
                                        <path d="M4 4h22v22H4V4zm6 6v10h10V10H10zm28-6h22v22H38V4zm6 6v10h10V10H44zM4 38h22v22H4V38zm6 6v10h10V44H10zm28-6h8v8h-8v-8zm14 0h8v8h-8v-8zm-14 14h8v8h-8v-8zm14 0h8v8h-8v-8z"/>
                                    </svg>
                                </div>
                            </div>
                            <div class="mt-4 flex items-center justify-between border-t border-[#dde7e3] pt-4">
                                <span class="text-sm font-semibold text-[#56635f]">Status dokumen</span>
                                <span class="rounded-full bg-brand-100 px-3 py-1.5 text-sm font-semibold text-brand-700">Terbit</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="jenis-surat" class="landing-section relative min-w-0 overflow-hidden border-b border-[#dde7e3] bg-canvas">
            <div class="absolute right-[-8rem] top-10 h-72 w-72 rounded-full bg-brand-100/50 blur-3xl"></div>
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                    <div class="max-w-2xl">
                        <p class="landing-overline text-brand-600">Pilih Jenis Surat</p>
                        <h2 class="landing-h2 mt-3 text-ink">Mulai dari layanan yang Anda butuhkan</h2>
                        <p class="landing-paragraph mt-4 text-base leading-7 text-[#495651]">Persyaratan tiap surat dapat dilihat sebelum pengajuan.</p>
                    </div>
                    @if ($letterTypes->isNotEmpty())
                        <span class="inline-flex w-fit items-center gap-2 rounded-full bg-[#fff7d6] px-4 py-2 text-sm font-semibold text-[#5f4700] shadow-[var(--shadow-sm)]">
                            <span class="h-2 w-2 rounded-full bg-[#a16207]"></span>
                            {{ $letterTypes->count() }} layanan aktif
                        </span>
                    @endif
                </div>

                @if ($letterTypes->isEmpty())
                    <p class="mt-8 rounded-2xl border border-[#dde7e3] bg-white p-6 text-base text-[#56635f]">Belum ada jenis surat yang aktif.</p>
                @else
                    <div x-data="{
                        search: '',
                        category: 'all',
                        matchesCard(card) {
                            const searchMatches = card.dataset.search.includes(this.search.toLowerCase().trim());
                            const categoryMatches = this.category === 'all' || card.dataset.category === this.category;

                            return searchMatches && categoryMatches;
                        },
                        get visibleCount() {
                            return [...this.$refs.cards.querySelectorAll('[data-letter-card]')]
                                .filter((card) => this.matchesCard(card))
                                .length;
                        }
                    }" class="mt-8">
                        @guest
                            <div data-guest-letter-info class="mb-5 flex flex-col gap-3 rounded-[var(--radius-card)] border border-brand-100 bg-brand-50 p-4 text-sm font-semibold text-brand-700 sm:flex-row sm:items-center sm:justify-between">
                                <p>Masuk atau daftar untuk mengajukan surat.</p>
                                <div class="grid grid-cols-2 gap-2 sm:w-auto">
                                    <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#d8ece6] bg-white px-4 text-sm font-semibold text-brand-700">Masuk</a>
                                    <a href="{{ route('register') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-brand-500 px-4 text-sm font-semibold text-white">Daftar</a>
                                </div>
                            </div>
                        @endguest
                        <div class="grid min-w-0 grid-cols-1 gap-4 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-white p-4 shadow-[var(--shadow-card)] sm:p-5">
                            <div>
                                <label for="letter-search" class="text-sm font-semibold text-ink">Cari jenis surat</label>
                                <div class="relative mt-2">
                                    <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-[#66736f]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                    <input id="letter-search"
                                           x-model.debounce.150ms="search"
                                           type="search"
                                           placeholder="Cari jenis surat…"
                                           autocomplete="off"
                                           class="min-h-12 w-full rounded-[var(--radius-control)] border-[#b9c9c3] bg-white pl-11 pr-4 text-base text-ink placeholder:text-[#66736f] focus:border-brand-500 focus:ring-brand-500">
                                </div>
                            </div>
                            <div class="landing-filter-fade min-w-0 max-w-full">
                                <div class="landing-filter-scroll -mx-1 flex min-w-0 w-full snap-x snap-proximity gap-2 overflow-x-auto overscroll-x-contain px-1 pb-1 touch-pan-x" role="group" aria-label="Filter kategori surat, geser untuk melihat pilihan lainnya">
                                    @foreach ([
                                        ['all', 'Semua'],
                                        ['keterangan', 'Keterangan'],
                                        ['pengantar', 'Pengantar'],
                                        ['peristiwa', 'Peristiwa'],
                                        ['ekonomi', 'Ekonomi/Usaha'],
                                    ] as $filter)
                                        <button type="button"
                                                class="shrink-0 snap-start rounded-full border px-4 py-2 text-sm font-semibold transition"
                                                x-on:click="category = '{{ $filter[0] }}'"
                                                x-bind:class="category === '{{ $filter[0] }}' ? 'border-brand-500 bg-brand-500 text-white' : 'border-[#cbd8d3] bg-white text-brand-700 hover:border-brand-500'"
                                                x-bind:aria-pressed="(category === '{{ $filter[0] }}').toString()">
                                            {{ $filter[1] }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div x-ref="cards" class="mt-5 grid grid-cols-[minmax(0,1fr)] auto-rows-fr gap-4 md:grid-cols-[repeat(2,minmax(0,1fr))] lg:grid-cols-[repeat(3,minmax(0,1fr))]">
                        @foreach ($letterTypes as $letterType)
                            @php
                                $requiredFields = collect($letterType->additional_fields ?? [])
                                    ->filter(fn (array $field): bool => (bool) ($field['required'] ?? false))
                                    ->pluck('label')
                                    ->filter()
                                    ->values();
                                $requiredAttachments = collect($letterType->required_attachments ?? [])
                                    ->filter()
                                    ->values();
                                $requirementSummary = [];

                                if ($requiredAttachments->isNotEmpty()) {
                                    $requirementSummary[] = $requiredAttachments->count().' dokumen';
                                }

                                if ($requiredFields->isNotEmpty()) {
                                    $requirementSummary[] = $requiredFields->count().' data tambahan';
                                }

                                $searchTerms = collect([
                                    $letterType->name,
                                    $letterType->description,
                                    $requiredAttachments->pluck('label')->implode(' '),
                                    $requiredFields->implode(' '),
                                ])
                                    ->filter()
                                    ->implode(' ');
                                $letterCtaUrl = auth()->check()
                                    ? $landingCtaUrl
                                    : route('login', ['next' => route('warga.letter-requests.create')]);
                                $letterCtaLabel = auth()->check()
                                    ? $landingCtaLabel
                                    : 'Masuk untuk mengajukan';
                            @endphp
                            <article x-show="matchesCard($el)"
                                     x-transition.opacity.duration.200ms
                                     data-letter-card
                                     data-category="{{ $letterType->landing_category }}"
                                     data-search="{{ mb_strtolower($searchTerms) }}"
                                     class="landing-card group flex h-full min-h-0 min-w-0 flex-col overflow-hidden border border-[var(--color-border)] bg-white">
                                <div class="landing-card-strip bg-gradient-to-r from-brand-500 via-[#2f8a77] to-[#fbbf24]"></div>
                                <div class="flex flex-1 flex-col p-4 sm:p-6">
                                    <div class="grid min-w-0 grid-cols-[44px_minmax(0,1fr)] items-start gap-3">
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 transition group-hover:bg-brand-500 group-hover:text-white">
                                            @switch ($letterType->landing_icon)
                                                @case('home')
                                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 11l9-8 9 8v9a1 1 0 01-1 1h-5v-7H9v7H4a1 1 0 01-1-1v-9z"/></svg>
                                                    @break
                                                @case('baby')
                                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5a3 3 0 116 0M7 10a5 5 0 0110 0v2a5 5 0 01-10 0v-2zm2 7v3m6-3v3M9 12h.01M15 12h.01"/></svg>
                                                    @break
                                                @case('memorial')
                                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 21s-7-4.35-7-10a4 4 0 017-2.65A4 4 0 0119 11c0 5.65-7 10-7 10z"/></svg>
                                                    @break
                                                @case('business')
                                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7h16v13H4V7zm5 0V4h6v3m-9 5h12M10 12v2h4v-2"/></svg>
                                                    @break
                                                @case('support')
                                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v18M3 12h18M5.64 5.64l12.72 12.72m0-12.72L5.64 18.36"/></svg>
                                                    @break
                                                @case('identity')
                                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h18v14H3V5zm4 4a2 2 0 104 0 2 2 0 00-4 0zm-1 7c.7-2 2-3 3-3s2.3 1 3 3m4-6h3m-3 4h3"/></svg>
                                                    @break
                                                @case('marriage')
                                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 20s-7-4.35-7-10a4 4 0 017-2.65A4 4 0 0119 10c0 5.65-7 10-7 10zM8 5l2-2m6 2l-2-2"/></svg>
                                                    @break
                                                @case('shield')
                                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3l8 4v5c0 5-3.4 8-8 9-4.6-1-8-4-8-9V7l8-4zm-3 9l2 2 4-4"/></svg>
                                                    @break
                                                @case('move')
                                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7h11m-4-4l4 4-4 4m9 6H9m4-4l-4 4 4 4"/></svg>
                                                    @break
                                                @default
                                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 3h7l5 5v13H7V3zm7 0v5h5M10 13h6m-6 4h6"/></svg>
                                            @endswitch
                                        </span>
                                        <h3 class="landing-h3 line-clamp-2 min-h-[2.6rem] min-w-0 text-ink [overflow-wrap:anywhere] sm:min-h-[3.375rem]">{{ $letterType->name }}</h3>
                                    </div>
                                    <p class="mt-3 line-clamp-2 min-h-10 text-sm leading-5 text-[#56635f] sm:mt-4 sm:min-h-14 sm:text-base sm:leading-7">{{ $letterType->description ?: 'Persyaratan dokumen disesuaikan dengan pengajuan.' }}</p>
                                    @if ($requirementSummary !== [])
                                        <p class="mt-3 text-sm font-semibold text-brand-700">{{ implode(' · ', $requirementSummary) }}</p>
                                    @endif

                                    <div class="mt-auto grid grid-cols-2 gap-2 pt-4">
                                        <button type="button"
                                                class="landing-requirements-trigger inline-flex min-h-11 items-center justify-center rounded-xl border border-[#dbe5e1] bg-white px-2 text-center text-sm font-semibold text-brand-700"
                                                data-letter-dialog-trigger
                                                data-title="{{ $letterType->name }}"
                                                data-description="{{ $letterType->description ?: 'Persyaratan dokumen disesuaikan dengan pengajuan.' }}"
                                                data-attachments="{{ json_encode($requiredAttachments->pluck('label')->filter()->values()->all(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) }}"
                                                data-fields="{{ json_encode($requiredFields->all(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) }}"
                                                data-cta-url="{{ $letterCtaUrl }}"
                                                data-cta-label="{{ $letterCtaLabel }}"
                                                aria-haspopup="dialog"
                                                aria-label="Lihat syarat {{ $letterType->name }}">
                                            Syarat
                                        </button>
                                        <a href="{{ $letterCtaUrl }}"
                                           aria-label="{{ $letterCtaLabel }} — {{ $letterType->name }}"
                                           class="inline-flex min-h-11 items-center justify-center gap-1 rounded-xl bg-brand-500 px-2 text-center text-sm font-semibold leading-4 text-white shadow-sm transition hover:bg-brand-600">
                                            {{ $letterCtaLabel }}
                                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6l6 6-6 6"/>
                                            </svg>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                        </div>
                        <p x-show="visibleCount === 0" x-cloak class="mt-5 rounded-[var(--radius-card)] border border-[var(--color-border)] bg-white p-6 text-center text-base font-semibold text-[#495651]">
                            Tidak ada jenis surat yang sesuai dengan pencarian.
                        </p>
                    </div>
                    <dialog id="letter-requirements-dialog"
                            class="letter-requirements-dialog"
                            aria-labelledby="letter-dialog-title"
                            aria-describedby="letter-dialog-description">
                        <div class="letter-dialog-shell">
                            <button type="button"
                                    class="letter-dialog-close"
                                    data-dialog-close
                                    aria-label="Tutup">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 6l12 12M18 6L6 18"/>
                                </svg>
                            </button>
                            <div class="letter-dialog-content">
                                <div class="grid min-w-0 grid-cols-[44px_minmax(0,1fr)] items-start gap-3 pr-12">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 3h7l5 5v13H7V3zm7 0v5h5M10 13h6m-6 4h6"/>
                                        </svg>
                                    </span>
                                    <h2 id="letter-dialog-title" class="landing-h3 min-w-0 text-ink [overflow-wrap:anywhere]"></h2>
                                </div>
                                <p id="letter-dialog-description" class="mt-4 text-base leading-7 text-[#495651]"></p>

                                <div class="mt-6 grid gap-5">
                                    <section>
                                        <h3 class="text-sm font-semibold text-ink">Dokumen wajib</h3>
                                        <ul data-dialog-attachments class="mt-3 grid gap-2.5 text-base text-[#495651]"></ul>
                                    </section>
                                    <section>
                                        <h3 class="text-sm font-semibold text-ink">Data tambahan wajib</h3>
                                        <p data-dialog-fields class="mt-2 text-base leading-7 text-[#495651]">Tidak ada data tambahan</p>
                                    </section>
                                    <p class="rounded-xl bg-[#f6f8f7] px-4 py-3 text-sm leading-6 text-[#495651]">
                                        Siapkan dokumen dalam bentuk foto/scan yang jelas.
                                    </p>
                                </div>
                            </div>
                            <footer class="letter-dialog-footer">
                                <a data-dialog-cta
                                   href="#"
                                   class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl bg-brand-500 px-4 py-3 text-center text-base font-semibold text-white shadow-sm transition hover:bg-brand-600">
                                    <span data-dialog-cta-label>Ajukan Surat</span>
                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6l6 6-6 6"/>
                                    </svg>
                                </a>
                                <button type="button"
                                        class="landing-button min-h-11 flex-1 border border-[#dbe5e1] bg-white px-4 py-3 text-base font-semibold text-brand-700"
                                        data-dialog-close>
                                    Tutup
                                </button>
                            </footer>
                        </div>
                    </dialog>
                @endif
            </div>
        </section>

        <section id="cara-kerja" class="landing-section border-b border-[#dde7e3] bg-white">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl">
                    <p class="landing-overline text-brand-600">Cara Kerja</p>
                    <h2 class="landing-h2 mt-3 text-ink">Empat langkah, satu proses yang jelas</h2>
                    <p class="landing-paragraph mt-4 text-base leading-7 text-[#56635f]">Mulai dari akun hingga surat diterbitkan tanpa harus menebak langkah berikutnya.</p>
                </div>
                <ol class="relative mt-10 grid grid-cols-[minmax(0,1fr)] gap-4 lg:grid-cols-[repeat(4,minmax(0,1fr))] lg:gap-5">
                    <li class="absolute bottom-7 left-6 top-7 w-px bg-brand-500/35 lg:left-[12.5%] lg:right-[12.5%] lg:top-6 lg:h-px lg:w-auto lg:bg-transparent lg:border-t lg:border-dashed lg:border-brand-500/50" aria-hidden="true"></li>
                    @foreach ([
                        ['01', 'Daftar & Lengkapi Profil', 'Buat akun warga dan isi data profil serta alamat RT/RW.', 'user'],
                        ['02', 'Tunggu Verifikasi Pengurus', 'Tunggu verifikasi oleh pengurus setelah kelengkapan profil diperiksa.', 'document'],
                        ['03', 'Ajukan Surat & Unggah Dokumen', 'Pilih jenis surat, lengkapi formulir, dan unggah dokumen yang diminta.', 'upload'],
                        ['04', 'Pantau Status & Unduh', 'Pantau perkembangan pengajuan dan unduh surat setelah disetujui.', 'download'],
                    ] as $index => $step)
                        <li class="relative grid min-w-0 grid-cols-[auto_minmax(0,1fr)] gap-4 rounded-[var(--radius-card)] border border-[#cbd8d3] bg-[#f8faf9] p-4 shadow-[var(--shadow-md)] sm:p-5 lg:block lg:p-6">
                            <div class="relative z-10 flex h-12 w-12 items-center justify-center rounded-xl bg-brand-500 text-white shadow-[var(--shadow-md)] lg:h-14 lg:w-14">
                                @switch ($step[3])
                                    @case('user')
                                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m7-10a4 4 0 100-8 4 4 0 000 8zm8-2v6m3-3h-6"/></svg>
                                        @break
                                    @case('document')
                                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 3h7l5 5v13H7V3zm7 0v5h5M10 13h6m-6 4h6"/></svg>
                                        @break
                                    @case('upload')
                                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 16V4m0 0L8 8m4-4l4 4M4 15v5h16v-5"/></svg>
                                        @break
                                    @case('download')
                                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v12m0 0l4-4m-4 4l-4-4M4 20h16"/></svg>
                                        @break
                                @endswitch
                                <span class="absolute -right-2 -top-2 flex h-6 w-6 items-center justify-center rounded-full border-2 border-white bg-[#fbbf24] text-[10px] font-semibold text-[#3f2700]">{{ $step[0] }}</span>
                            </div>
                            <div class="min-w-0 lg:mt-5">
                                <div class="flex items-start gap-3">
                                    <h3 class="text-lg font-semibold text-ink">{{ $step[1] }}</h3>
                                </div>
                                <p class="mt-2 text-base leading-7 text-[#56635f]">{{ $step[2] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section id="cek-keaslian" class="landing-section border-b border-[#dde7e3] bg-[#edf4f1]">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid min-w-0 grid-cols-[minmax(0,1fr)] items-start gap-8 lg:grid-cols-[minmax(0,.9fr)_minmax(0,1fr)]">
                    <div class="min-w-0 lg:sticky lg:top-24 lg:order-2">
                        <section class="relative overflow-hidden rounded-[var(--radius-card)] bg-brand-700 p-5 text-white shadow-[var(--shadow-lg)] sm:p-7">
                            <div class="absolute -right-16 -top-16 h-44 w-44 rounded-full border border-white/10"></div>
                            <div class="relative flex items-start gap-3">
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10 text-[#fbbf24]">
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.154-2.047-.382-3.016z"/>
                                    </svg>
                                </span>
                                <div class="lg:order-1">
                                    <h2 class="text-2xl font-semibold">Cek Keaslian Surat</h2>
                                    <p class="mt-2 text-base leading-7 text-white/90">Tempel token dari QR pada surat untuk memeriksa keasliannya.</p>
                                </div>
                            </div>
                            <form method="POST"
                                  action="{{ route('verification.check') }}"
                                  x-data="{
                                      token: @js(old('token', '')),
                                      status: @js($errors->has('token') ? $errors->first('token') : ''),
                                      async pasteToken() {
                                          try {
                                              this.token = await navigator.clipboard.readText();
                                              this.status = 'Token berhasil ditempel.';
                                          } catch {
                                              this.status = 'Tidak dapat mengakses clipboard. Tempel token secara manual.';
                                          }
                                      },
                                      validateToken(event) {
                                          const uuidPattern = /^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;
                                          if (!uuidPattern.test(this.token.trim())) {
                                              event.preventDefault();
                                              this.status = 'Format token belum valid.';
                                              document.getElementById('token').focus();
                                          } else {
                                              this.status = 'Token valid. Memeriksa keaslian…';
                                          }
                                      }
                                  }"
                                  x-on:submit="validateToken($event)"
                                  class="relative mt-6 grid gap-3">
                                @csrf
                                <label for="token" class="text-sm font-semibold text-white">Token verifikasi surat</label>
                                <div class="grid min-w-0 grid-cols-[minmax(0,1fr)_auto] gap-2">
                                    <input id="token"
                                           name="token"
                                           type="text"
                                           x-model="token"
                                           value="{{ old('token') }}"
                                           required
                                           autocomplete="off"
                                           placeholder="Contoh: A1B2-C3D4…"
                                           aria-describedby="token-help token-status"
                                           aria-invalid="{{ $errors->has('token') ? 'true' : 'false' }}"
                                           class="block min-h-12 min-w-0 flex-1 rounded-[var(--radius-control)] border-white/30 bg-white px-4 text-base text-ink shadow-sm placeholder:text-[#66736f] focus:border-[#fbbf24] focus:ring-[#fbbf24]">
                                    <button type="button"
                                            x-on:click="pasteToken"
                                            class="inline-flex min-h-12 shrink-0 items-center justify-center rounded-[var(--radius-control)] border border-white/40 bg-white/10 px-3 text-sm font-semibold text-white transition hover:bg-white/20"
                                            aria-label="Tempel token dari clipboard">
                                        Tempel
                                    </button>
                                </div>
                                <p id="token-help" class="text-sm leading-6 text-white/90">Token dapat ditemukan di bawah kode QR pada surat.</p>
                                <p id="token-status" class="text-sm font-semibold text-[#fde68a]" x-text="status" x-show="status !== ''" aria-live="polite"></p>
                                <button type="submit" class="inline-flex min-h-12 items-center justify-center rounded-xl bg-[#fbbf24] px-5 py-3 text-base font-semibold text-[#3f2700] transition hover:bg-[#f59e0b]">
                                    Periksa Keaslian
                                </button>
                            </form>
                            <p class="relative mt-3 text-sm leading-6 text-white/90">
                                Anda juga dapat memindai QR pada surat.
                            </p>
                        </section>

                        @if ($hasWhatsapp || $hasSecretariat || $hasServiceHours)
                            <section class="mt-5 rounded-[var(--radius-card)] border border-[#cbd8d3] bg-white p-5 shadow-[var(--shadow-card)] sm:p-7">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#fff7ed] text-pending">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.77 9.77 0 01-4-.84L3 20l1.1-3.3A7.4 7.4 0 013 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                        </svg>
                                    </span>
                                    <h2 class="text-xl font-semibold text-ink">Kontak Pengurus</h2>
                                </div>
                                <dl class="mt-5 grid gap-4 text-base">
                                    @if ($hasWhatsapp)
                                        <div>
                                            <dt class="font-semibold text-[#56635f]">WhatsApp</dt>
                                            <dd class="mt-1">
                                                <a href="{{ $whatsappUrl }}"
                                                   target="_blank"
                                                   rel="noopener noreferrer"
                                                   class="flex min-h-11 w-full max-w-full flex-wrap items-center gap-2 rounded-[var(--radius-control)] bg-[#eaf8f2] px-4 font-semibold text-brand-700 transition hover:bg-[#d8f0e5]">
                                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.77 9.77 0 01-4-.84L3 20l1.1-3.3A7.4 7.4 0 013 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                                    </svg>
                                                    Chat via WhatsApp
                                                    <span class="whitespace-nowrap font-semibold text-[#495651]">{{ $whatsappLabel }}</span>
                                                </a>
                                            </dd>
                                        </div>
                                    @endif
                                    @if ($hasSecretariat)
                                        @if ($hasWhatsapp)
                                            <div class="border-t border-[#e4ebe8]"></div>
                                        @endif
                                        <div>
                                            <dt class="font-semibold text-[#56635f]">Sekretariat</dt>
                                            <dd class="mt-1 leading-7 text-ink">
                                                {{ $settings->secretariat_address }}
                                                <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-flex min-h-11 items-center gap-2 font-semibold text-brand-700 hover:underline">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 21s7-5.1 7-12a7 7 0 10-14 0c0 6.9 7 12 7 12zm0-9a3 3 0 110-6 3 3 0 010 6z"/>
                                                    </svg>
                                                    Buka di Google Maps
                                                </a>
                                            </dd>
                                        </div>
                                    @endif
                                    @if ($hasServiceHours)
                                        @if ($hasWhatsapp || $hasSecretariat)
                                            <div class="border-t border-[#e4ebe8]"></div>
                                        @endif
                                        <div>
                                            <dt class="font-semibold text-[#56635f]">Jam layanan</dt>
                                            <dd class="mt-1 leading-7 text-ink">
                                                {{ $settings->service_hours }}
                                                @if ($serviceStatus)
                                                    <span class="mt-2 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $serviceStatus === 'Buka sekarang' ? 'bg-brand-100 text-brand-700' : 'border border-[#fecaca] bg-[#fee2e2] text-[#7f1d1d]' }}">{{ $serviceStatus }}</span>
                                                    @if ($serviceStatus === 'Tutup sekarang')
                                                        <span class="mt-1 block text-sm font-semibold text-[#56635f]">
                                                            {{ $nextServiceOpening ? 'Buka kembali '.$nextServiceOpening.'.' : 'Buka kembali sesuai jam layanan di atas.' }}
                                                        </span>
                                                    @endif
                                                @endif
                                                <span class="mt-2 block text-sm leading-6 text-[#495651]">Pengajuan online dapat dikirim kapan saja; pemeriksaan dilakukan pada jam layanan pengurus.</span>
                                            </dd>
                                        </div>
                                    @endif
                                </dl>
                            </section>
                        @endif
                    </div>

                    <div id="faq" class="min-w-0">
                        <p class="landing-overline text-brand-600">Pertanyaan Umum</p>
                        <h2 class="landing-h2 mt-3 text-ink">FAQ</h2>
                        <div class="mt-8 divide-y divide-[#d6e1dd] overflow-hidden rounded-[var(--radius-card)] border border-[#cbd8d3] bg-white">
                            @foreach ([
                                ['Siapa yang dapat mengajukan surat?', 'Layanan ini ditujukan bagi warga yang memiliki akun dan data profil lengkap sesuai wilayah RT/RW.'],
                                ['Apakah pengajuan dapat dilakukan kapan saja?', 'Ya. Pengajuan online dapat dikirim kapan saja, sedangkan pemeriksaan dilakukan pada jam layanan pengurus.'],
                                ['Berapa lama permohonan diproses?', 'Pengajuan diproses pada jam layanan pengurus.'],
                                ['Mengapa saya belum bisa mengajukan surat?', 'Profil perlu dilengkapi dan diverifikasi oleh pengurus sebelum pengajuan surat dapat dilakukan.'],
                                ['Apa yang harus dilakukan jika dokumen ditolak?', 'Periksa catatan revisi pada halaman detail pengajuan, perbaiki dokumen atau data, lalu kirim ulang permohonan.'],
                                ['Apakah surat hasil persetujuan dapat dicetak?', 'Ya. Surat yang telah disetujui dapat dilihat dan diunduh dalam format PDF.'],
                                ['Bagaimana memastikan surat asli?', 'Gunakan formulir Cek Keaslian Surat dengan token yang tercantum pada QR code surat.'],
                            ] as $faqIndex => $faq)
                                <div x-data="{ expanded: {{ $faqIndex === 0 ? 'true' : 'false' }} }" class="px-5 sm:px-6">
                                    <button type="button"
                                            class="flex min-h-16 w-full items-center justify-between gap-4 py-4 text-left text-base font-semibold text-ink"
                                            x-on:click="expanded = ! expanded"
                                            x-bind:aria-expanded="expanded.toString()"
                                            aria-controls="faq-panel-{{ $faqIndex }}">
                                        {{ $faq[0] }}
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-700 transition duration-200" x-bind:class="{ 'rotate-180 bg-brand-500 text-white': expanded }">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                            </svg>
                                        </span>
                                    </button>
                                    <div id="faq-panel-{{ $faqIndex }}" x-show="expanded" x-transition.opacity.duration.200ms x-cloak>
                                        <p class="pb-5 text-base leading-7 text-[#56635f]">{{ $faq[1] }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="relative overflow-hidden bg-[#062f28] py-12 text-white">
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_90%_20%,rgba(251,191,36,.07),transparent_25%)]"></div>
        <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid min-w-0 grid-cols-[minmax(0,1fr)] gap-8 md:grid-cols-[repeat(2,minmax(0,1fr))] lg:grid-cols-[repeat(4,minmax(0,1fr))]">
                <div class="min-w-0">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 text-[#fbbf24]">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M5 21V5a2 2 0 012-2h10a2 2 0 012 2v16M9 7h1m4 0h1M9 11h1m4 0h1M9 15h1m4 0h1m-6 6v-3h4v3"/>
                            </svg>
                        </span>
                        <p class="font-semibold">{{ config('app.name', 'Surat RT/RW') }}</p>
                    </div>
                    @if ($identitySummary !== '')
                        <p class="mt-3 text-sm text-white/80">{{ $identitySummary }}</p>
                    @endif
                </div>
                <nav aria-label="Tautan cepat" class="grid content-start gap-1">
                    <h2 class="text-xs font-semibold uppercase tracking-[0.08em] text-[#fde68a]">Tautan cepat</h2>
                    <a href="#jenis-surat" class="inline-flex min-h-11 items-center text-sm font-semibold text-white/80 hover:text-white hover:underline">Jenis Surat</a>
                    <a href="#cara-kerja" class="inline-flex min-h-11 items-center text-sm font-semibold text-white/80 hover:text-white hover:underline">Cara Kerja</a>
                    <a href="#cek-keaslian" class="inline-flex min-h-11 items-center text-sm font-semibold text-white/80 hover:text-white hover:underline">Cek Keaslian</a>
                    <a href="#faq" class="inline-flex min-h-11 items-center text-sm font-semibold text-white/80 hover:text-white hover:underline">FAQ</a>
                </nav>
                @if ($hasWhatsapp || $hasSecretariat || $hasServiceHours)
                    <div class="grid content-start gap-2 text-sm">
                        <h2 class="text-xs font-semibold uppercase tracking-[0.08em] text-[#fde68a]">Kontak layanan</h2>
                        @if ($hasWhatsapp)
                            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center text-sm font-semibold text-white/80 hover:text-white hover:underline">WhatsApp · {{ $whatsappLabel }}</a>
                        @endif
                        @if ($hasSecretariat)
                            <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center text-sm font-semibold leading-5 text-white/80 hover:text-white hover:underline">{{ $settings->secretariat_address }}</a>
                        @endif
                        @if ($hasServiceHours)
                            <p class="text-sm leading-6 text-white/80">{{ $settings->service_hours }}</p>
                        @endif
                    </div>
                @endif
                <nav aria-label="Informasi Hukum" class="grid content-start gap-1">
                    <h2 class="text-xs font-semibold uppercase tracking-[0.08em] text-[#fde68a]">Informasi Hukum</h2>
                    <a href="{{ route('privacy') }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-white/80 hover:text-white hover:underline">Kebijakan Privasi</a>
                    <a href="{{ route('terms') }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-white/80 hover:text-white hover:underline">Syarat dan Ketentuan</a>
                </nav>
            </div>
            <div class="mt-8 flex flex-col gap-4 border-t border-white/10 pt-5 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-white/80">&copy; {{ date('Y') }} {{ config('app.name', 'Surat RT/RW') }}</p>
                <button type="button"
                        data-back-to-top
                        aria-label="Kembali ke atas"
                        aria-hidden="true"
                        tabindex="-1"
                        class="landing-back-to-top pointer-events-none fixed z-40 flex items-center justify-center rounded-full border border-[#cbd8d3] bg-white text-brand-700 shadow-[var(--shadow-sm)] opacity-0 transition duration-200 translate-y-3">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 15l7-7 7 7"/>
                    </svg>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
