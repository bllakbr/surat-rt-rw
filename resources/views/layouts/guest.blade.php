@props(['title' => 'Masuk'])

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <meta name="theme-color" content="#0f5c4d">
        <title>{{ $title }} | {{ config('app.name', 'Surat RT/RW') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
        <x-font-loader />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-[100dvh] bg-canvas font-sans text-ink antialiased">
        <header class="shrink-0 border-b border-white/70 bg-[#f6f8f7]/90 backdrop-blur-xl">
            <div class="mx-auto flex min-h-16 w-full max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center gap-2 font-semibold text-ink">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-500 text-white shadow-[0_8px_22px_-10px_rgba(15,92,77,.85)]">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M5 21V5a2 2 0 012-2h10a2 2 0 012 2v16M9 7h1m4 0h1M9 11h1m4 0h1M9 15h1m4 0h1m-6 6v-3h4v3"/>
                        </svg>
                    </span>
                    <span>{{ config('app.name', 'Surat RT/RW') }}</span>
                </a>
                <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl px-3 text-sm font-semibold text-brand-700 transition hover:bg-brand-50">
                    <span aria-hidden="true" class="text-base">&larr;</span>
                    <span>Kembali ke beranda</span>
                </a>
            </div>
        </header>

        <main class="flex min-h-0 flex-1 items-center justify-center px-4 py-8 sm:px-6 sm:py-10 lg:py-12">
            <div class="grid w-full max-w-[1000px] grid-cols-[minmax(0,1fr)] overflow-hidden rounded-2xl border border-[#dbe5e1] bg-white shadow-[0_20px_48px_-28px_rgba(8,61,51,.55)] md:grid-cols-[minmax(0,40%)_minmax(0,60%)]">
                <aside class="relative hidden min-w-0 overflow-hidden bg-brand-700 p-8 text-white md:flex md:items-center md:justify-center">
                    <div class="absolute inset-0 bg-[radial-gradient(circle_at_20%_10%,rgba(255,255,255,.16),transparent_30%),radial-gradient(circle_at_90%_90%,rgba(251,191,36,.18),transparent_25%)]"></div>
                    <div class="relative flex max-w-[280px] flex-col gap-5">
                        <span class="w-fit rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.08em] text-white/90">LAYANAN WARGA</span>
                        <h1 class="text-2xl font-semibold text-white">
                            {{ $title === 'Masuk' ? 'Selamat datang kembali' : ($title === 'Daftar' ? 'Buat akun warga' : $title) }}
                        </h1>
                        <p class="text-sm leading-6 text-white/85">Satu pintu untuk mengajukan dan memantau layanan surat RT/RW.</p>
                        <div class="grid gap-3 text-sm text-white/85">
                        <p class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white/10 text-[#fbbf24]">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                                </svg>
                            </span>
                            Proses mudah dan transparan
                        </p>
                        <p class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white/10 text-[#fbbf24]">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.154-2.047-.382-3.016z"/>
                                </svg>
                            </span>
                            Status pengajuan dapat dipantau
                        </p>
                        <p class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white/10 text-[#fbbf24]">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
                                </svg>
                            </span>
                            Surat dilengkapi QR keaslian
                        </p>
                        </div>
                    </div>
                </aside>

                <div class="min-w-0 p-5 sm:p-8 lg:p-9">
                    <div class="mb-4 md:hidden">
                        <p class="text-xs font-semibold uppercase tracking-[0.08em] text-brand-600">LAYANAN WARGA</p>
                    </div>
                    {{ $slot }}
                </div>
            </div>
        </main>

        <footer class="shrink-0 border-t border-[#dbe5e1] bg-white px-4 pb-3 pt-6 text-sm text-[#56635f]">
            <div class="flex flex-wrap items-center justify-center gap-x-5 gap-y-1 text-center">
                <a href="{{ route('privacy') }}" class="inline-flex min-h-11 items-center hover:text-brand-700 hover:underline">Kebijakan Privasi</a>
                <a href="{{ route('terms') }}" class="inline-flex min-h-11 items-center hover:text-brand-700 hover:underline">Syarat dan Ketentuan</a>
                <p>&copy; {{ date('Y') }} {{ config('app.name', 'Surat RT/RW') }}</p>
            </div>
        </footer>
    </body>
</html>
