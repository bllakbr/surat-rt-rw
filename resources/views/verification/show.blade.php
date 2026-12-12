<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0B4A3B">
    <title>Verifikasi Keaslian Surat | {{ config('app.name', 'Surat RT/RW') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans antialiased text-gray-800 bg-gray-50">
    <main class="px-4 py-12 sm:px-6 lg:px-8">
        <div class="max-w-2xl mx-auto">
            <a href="{{ url('/') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-500">&larr; Kembali ke beranda</a>

            <section class="p-6 mt-6 bg-white border border-gray-100 shadow-sm sm:p-8 rounded-xl">
                @if (! $letterRequest)
                    <div class="text-center">
                        <div class="flex items-center justify-center w-16 h-16 mx-auto text-gray-600 bg-gray-100 rounded-full">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <h1 class="mt-4 text-2xl font-bold text-gray-900">Surat tidak ditemukan</h1>
                        <p class="mt-2 text-sm text-gray-600">Token verifikasi tidak dikenal atau surat tidak tersedia.</p>
                    </div>
                @elseif ($isValid)
                    @php
                        $rt = $settings->rt_name ?: $letterRequest->user->rt;
                        $rw = $settings->rw_name ?: $letterRequest->user->rw;
                        $signers = collect([
                            $settings->rt_signer_name,
                            $settings->rw_signer_name,
                        ])->filter()->unique()->implode(', ');
                    @endphp

                    <div class="text-center">
                        <div class="flex items-center justify-center w-16 h-16 mx-auto text-green-700 bg-green-100 rounded-full">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                        <p class="mt-4 text-sm font-semibold tracking-widest text-green-700 uppercase">Status</p>
                        <h1 class="text-3xl font-bold text-green-700">VALID</h1>
                    </div>

                    <dl class="grid grid-cols-1 gap-4 mt-8 text-sm sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <dt class="text-gray-500">Nomor Surat</dt>
                            <dd class="font-mono font-semibold text-gray-900">{{ $letterRequest->letter_number }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Jenis Surat</dt>
                            <dd class="font-medium text-gray-900">{{ $letterRequest->letterType->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Tanggal Terbit</dt>
                            <dd class="text-gray-900">{{ $letterRequest->approved_at->locale('id')->translatedFormat('j F Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Nama Pemohon</dt>
                            <dd class="font-medium text-gray-900">{{ $letterRequest->maskedApplicantName() }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">RT/RW Penerbit</dt>
                            <dd class="text-gray-900">RT {{ $rt ?: '-' }} / RW {{ $rw ?: '-' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-gray-500">Penandatangan</dt>
                            <dd class="text-gray-900">{{ $signers ?: '-' }}</dd>
                        </div>
                    </dl>
                @else
                    <div class="text-center">
                        <div class="flex items-center justify-center w-16 h-16 mx-auto text-red-700 bg-red-100 rounded-full">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </div>
                        <p class="mt-4 text-sm font-semibold tracking-widest text-red-700 uppercase">Status</p>
                        <h1 class="text-3xl font-bold text-red-700">TIDAK BERLAKU</h1>
                        <p class="mt-2 text-sm text-gray-600">Surat telah dicabut atau masa berlakunya telah berakhir.</p>
                    </div>
                @endif
            </section>
        </div>
    </main>
</body>
</html>
