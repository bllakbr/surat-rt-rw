@props(['title' => 'Sistem Pelayanan Surat'])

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
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100">
            @include('layouts.navigation')

            <!-- Judul halaman -->
            @isset($header)
                <header class="bg-white shadow">
                    <div class="px-4 py-6 mx-auto max-w-7xl sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Pesan notifikasi (sukses/gagal) -->
            <x-flash-message />

            <!-- Isi halaman -->
            <main>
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