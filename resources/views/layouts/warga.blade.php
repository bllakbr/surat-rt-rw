@props(['title' => 'Sistem Pelayanan Surat'])

@if (auth()->check() && auth()->user()->isAdmin())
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
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100">
            @include('layouts.navigation')
            @isset($header)
                <header class="admin-page-header bg-white shadow">
                    <x-page-container class="py-6">
                        {{ $header }}
                    </x-page-container>
                </header>
            @endisset
            <x-flash-message />
            <main>{{ $slot }}</main>
            <footer class="border-t border-gray-200 bg-white py-6 text-center text-xs text-gray-500">
                <div class="flex flex-wrap justify-center gap-2">
                    <a href="{{ route('privacy') }}" class="hover:text-gray-700 hover:underline">Kebijakan Privasi</a>
                    <span aria-hidden="true">&middot;</span>
                    <a href="{{ route('terms') }}" class="hover:text-gray-700 hover:underline">Syarat dan Ketentuan</a>
                </div>
            </footer>
        </div>
    </body>
</html>
@else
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
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="resident-area flex min-h-[100dvh] flex-col font-sans text-ink antialiased">
        @include('layouts.warga-navigation')

        @isset($header)
            <header class="warga-page-header border-b border-[#dbe5e1] bg-white">
                <x-page-container class="flex min-h-[96px] items-center py-4 sm:py-5">
                    {{ $header }}
                </x-page-container>
            </header>
        @endisset

        <x-flash-message />

        <main class="min-w-0 flex-1">{{ $slot }}</main>

        <footer class="border-t border-[#dbe5e1] bg-white px-4 py-4 text-center text-xs text-[#66736f]">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-center gap-x-4 gap-y-1">
                <a href="{{ route('privacy') }}" class="inline-flex min-h-11 items-center hover:text-brand-700 hover:underline">Kebijakan Privasi</a>
                <span aria-hidden="true">&middot;</span>
                <a href="{{ route('terms') }}" class="inline-flex min-h-11 items-center hover:text-brand-700 hover:underline">Syarat dan Ketentuan</a>
            </div>
        </footer>
    </body>
</html>
@endif
