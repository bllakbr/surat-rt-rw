@props(['title' => 'Sistem Pelayanan Surat'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <meta name="theme-color" content="#0B4A3B">
        <title>{{ $title }} | {{ config('app.name', 'Surat RT/RW') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        <x-font-loader />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body @class([
        'font-sans antialiased',
        'resident-area' => auth()->check() && auth()->user()->isWarga(),
        'admin-area' => auth()->check() && auth()->user()->isAdmin(),
    ])>
        <div class="flex min-h-dvh flex-col bg-[var(--color-canvas)]">
            @include('layouts.navigation')

            <!-- Judul halaman -->
            @isset($header)
                <header class="admin-page-header border-b border-[#dbe5e1] bg-white/95">
                    <x-page-container class="py-6">
                        {{ $header }}
                    </x-page-container>
                </header>
            @endisset

            <!-- Pesan notifikasi (sukses/gagal) -->
            <x-flash-message />

            <!-- Isi halaman -->
            <main class="flex-1">
                {{ $slot }}
            </main>

            <footer class="py-6 text-center text-xs text-gray-500 border-t border-gray-200 bg-white">
                <div class="flex flex-wrap justify-center gap-2">
                    <a href="{{ route('privacy') }}" class="hover:text-gray-700 hover:underline">Kebijakan Privasi</a>
                    <span aria-hidden="true">&middot;</span>
                    <a href="{{ route('terms') }}" class="hover:text-gray-700 hover:underline">Syarat dan Ketentuan</a>
                </div>
            </footer>
        </div>
    </body>
</html>