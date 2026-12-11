@props(['title' => 'Masuk'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <meta name="theme-color" content="#4f46e5">
        <title>{{ $title }} | {{ config('app.name', 'Surat RT/RW') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-gray-900 bg-linear-to-br from-indigo-50/60 via-gray-50 to-indigo-50/40 min-h-screen flex flex-col justify-between">
        {{-- Navigasi kembali ke beranda --}}
        <div class="px-4 py-4 sm:px-6 lg:px-8 max-w-7xl w-full mx-auto flex items-center justify-between">
            <a href="/" class="inline-flex items-center gap-2 text-sm font-semibold text-gray-600 hover:text-indigo-600 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Kembali ke Beranda</span>
            </a>
            <div class="text-xs text-gray-400 hidden sm:block">
                Layanan Surat RT/RW Daring
            </div>
        </div>

        {{-- Center Content Box --}}
        <div class="w-full flex-1 flex flex-col justify-center items-center px-4 py-6 sm:px-6">
            <div class="w-full sm:max-w-md">
                {{-- Logo and Branding Header --}}
                <div class="text-center mb-6">
                    <a href="/" class="inline-flex flex-col items-center group">
                        <div class="w-14 h-14 bg-indigo-600 group-hover:bg-indigo-700 text-white rounded-2xl flex items-center justify-center shadow-lg transition">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                        <h1 class="mt-3 text-xl font-extrabold text-gray-900 tracking-tight">{{ config('app.name', 'Surat RT/RW') }}</h1>
                        <p class="text-xs text-gray-500 mt-0.5">Sistem Pelayanan Surat Pengantar Mandiri</p>
                    </a>
                </div>

                {{-- Card Slot --}}
                <div class="bg-white px-8 py-8 shadow-xl shadow-gray-200/50 rounded-2xl border border-gray-100">
                    {{ $slot }}
                </div>
            </div>
        </div>

        {{-- Footer --}}
        <footer class="py-4 text-center text-xs text-gray-400">
            <div class="flex flex-wrap justify-center gap-2">
                <a href="{{ route('privacy') }}" class="hover:text-gray-600 hover:underline">Kebijakan Privasi</a>
                <span aria-hidden="true">&middot;</span>
                <a href="{{ route('terms') }}" class="hover:text-gray-600 hover:underline">Syarat dan Ketentuan</a>
            </div>
            <p class="mt-1">&copy; {{ date('Y') }} {{ config('app.name', 'Surat RT/RW') }} &middot; Aman, Cepat & Terpercaya.</p>
        </footer>
    </body>
</html>
