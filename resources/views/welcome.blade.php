<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#4f46e5">
    <meta name="description" content="Ajukan surat pengantar RT/RW secara daring, lihat syarat dokumen, dan cek keaslian surat untuk RT {{ $settings->rt_name ?: '-' }} / RW {{ $settings->rw_name ?: '-' }}, Kelurahan {{ $settings->kelurahan ?: '-' }}.">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="Layanan Surat Pengantar RT/RW | {{ config('app.name', 'Surat RT/RW') }}">
    <meta property="og:description" content="Urus surat pengantar RT/RW tanpa antre melalui layanan daring yang jelas dan mudah dipantau.">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="{{ asset('favicon.svg') }}">
    <title>Beranda | {{ config('app.name', 'Surat RT/RW') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50 font-sans text-gray-800 antialiased">
    <nav class="border-b border-gray-100 bg-white shadow-sm">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-3" aria-label="Beranda Surat RT/RW">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-white">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M5 21V5a2 2 0 012-2h10a2 2 0 012 2v16M9 7h1m4 0h1M9 11h1m4 0h1M9 15h1m4 0h1m-6 6v-3h4v3"/>
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-base font-bold text-gray-900 sm:text-lg">{{ config('app.name', 'Surat RT/RW') }}</span>
                        <span class="block truncate text-xs text-gray-500">RT {{ $settings->rt_name ?: '-' }} / RW {{ $settings->rw_name ?: '-' }} · Kelurahan {{ $settings->kelurahan ?: '-' }}</span>
                    </span>
                </a>

                <div class="flex shrink-0 items-center gap-2">
                    @auth
                        <a href="{{ auth()->user()->isWarga() ? route('warga.letter-requests.create') : route('dashboard') }}"
                           class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                            {{ auth()->user()->isWarga() ? 'Ajukan Surat' : 'Dashboard' }}
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="px-2 py-2 text-sm font-semibold text-gray-700 hover:text-indigo-600">Masuk</a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Daftar</a>
                        @endif
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <main>
        <section class="border-b border-gray-100 bg-gradient-to-b from-white to-indigo-50/50">
            <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
                <div class="max-w-3xl">
                    <p class="inline-flex rounded-full border border-indigo-100 bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">
                        Layanan Pengajuan Surat Daring RT {{ $settings->rt_name ?: '-' }} / RW {{ $settings->rw_name ?: '-' }}
                    </p>
                    <h1 class="mt-5 text-4xl font-extrabold leading-tight tracking-tight text-gray-900 sm:text-5xl lg:text-6xl">
                        Urus Surat Pengantar RT/RW <span class="text-indigo-600">Tanpa Antre</span>
                    </h1>
                    <p class="mt-6 max-w-2xl text-base leading-7 text-gray-600 sm:text-lg">
                        Ajukan surat dari rumah, siapkan dokumen sesuai jenis surat, dan pantau prosesnya hingga diterbitkan oleh pengurus RT/RW Kelurahan {{ $settings->kelurahan ?: '-' }}.
                    </p>
                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        @auth
                            <a href="{{ auth()->user()->isWarga() ? route('warga.letter-requests.create') : route('dashboard') }}"
                               class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-6 py-3 text-base font-semibold text-white shadow-sm hover:bg-indigo-500">
                                {{ auth()->user()->isWarga() ? 'Ajukan Surat Sekarang' : 'Buka Dashboard' }} &rarr;
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-6 py-3 text-base font-semibold text-white shadow-sm hover:bg-indigo-500">
                                Ajukan Surat Sekarang &rarr;
                            </a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-6 py-3 text-base font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
                                    Daftar
                                </a>
                            @endif
                        @endauth
                    </div>
                    <p class="mt-4 text-sm text-gray-500">Ajukan kapan saja. Permohonan diproses maksimal 1×24 jam kerja.</p>
                </div>
            </div>
        </section>

        <section id="cara-kerja" class="border-b border-gray-100 bg-white py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl">
                    <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600">Cara Kerja</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-gray-900">Empat langkah mudah untuk mengajukan surat</h2>
                </div>
                <ol class="mt-10 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ([
                        ['01', 'Daftar atau Masuk', 'Buat akun warga dan lengkapi data profil serta alamat RT/RW.'],
                        ['02', 'Pilih Jenis Surat', 'Pilih layanan yang dibutuhkan dan baca syarat dokumen.'],
                        ['03', 'Unggah & Kirim', 'Isi formulir, unggah dokumen pendukung, lalu kirim permohonan.'],
                        ['04', 'Pantau & Unduh', 'Ikuti status pengajuan. Surat yang disetujui dapat dilihat dan diunduh.'],
                    ] as $step)
                        <li class="rounded-xl border border-gray-200 bg-gray-50 p-6">
                            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-indigo-600 text-sm font-bold text-white">{{ $step[0] }}</span>
                            <h3 class="mt-5 text-lg font-bold text-gray-900">{{ $step[1] }}</h3>
                            <p class="mt-2 text-sm leading-6 text-gray-600">{{ $step[2] }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section id="syarat-dokumen" class="border-b border-gray-100 bg-gray-50 py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl">
                    <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600">Syarat & Dokumen</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-gray-900">Persiapkan dokumen sesuai jenis surat</h2>
                    <p class="mt-3 text-sm leading-6 text-gray-600">Daftar berikut diambil dari jenis surat yang aktif pada sistem.</p>
                </div>

                @if ($letterTypes->isEmpty())
                    <p class="mt-8 rounded-xl border border-gray-200 bg-white p-6 text-sm text-gray-600">Belum ada jenis surat yang aktif.</p>
                @else
                    <div class="mt-10 grid grid-cols-1 gap-6 lg:grid-cols-2">
                        @foreach ($letterTypes as $letterType)
                            <article class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                                <h3 class="text-lg font-bold text-gray-900">{{ $letterType->name }}</h3>
                                <p class="mt-2 text-sm leading-6 text-gray-600">{{ $letterType->description ?: 'Persyaratan dokumen disesuaikan dengan pengajuan.' }}</p>
                                <div class="mt-5">
                                    <h4 class="text-sm font-semibold text-gray-900">Dokumen wajib</h4>
                                    @if (filled($letterType->required_attachments))
                                        <ul class="mt-2 grid gap-2 text-sm text-gray-600">
                                            @foreach ($letterType->required_attachments as $attachment)
                                                <li class="flex items-start gap-2">
                                                    <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-indigo-500"></span>
                                                    <span>{{ $attachment['label'] ?? 'Dokumen pendukung' }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <p class="mt-2 text-sm text-gray-500">Tidak ada lampiran khusus.</p>
                                    @endif
                                </div>
                                @php
                                    $requiredFields = collect($letterType->additional_fields ?? [])
                                        ->filter(fn (array $field): bool => (bool) ($field['required'] ?? false))
                                        ->pluck('label')
                                        ->filter()
                                        ->values();
                                @endphp
                                @if ($requiredFields->isNotEmpty())
                                    <div class="mt-5">
                                        <h4 class="text-sm font-semibold text-gray-900">Data tambahan wajib</h4>
                                        <p class="mt-2 text-sm text-gray-600">{{ $requiredFields->implode(', ') }}</p>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <section class="border-b border-gray-100 bg-white py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-10 lg:grid-cols-2">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600">Pertanyaan Umum</p>
                        <h2 class="mt-2 text-3xl font-bold tracking-tight text-gray-900">FAQ</h2>
                        <div class="mt-8 divide-y divide-gray-200 border-y border-gray-200">
                            @foreach ([
                                ['Siapa yang dapat mengajukan surat?', 'Layanan ini ditujukan bagi warga yang memiliki akun dan data profil lengkap sesuai wilayah RT/RW.'],
                                ['Apakah pengajuan dapat dilakukan kapan saja?', 'Ya. Formulir dapat dibuka kapan saja, tetapi proses pemeriksaan dilakukan pada jam layanan pengurus.'],
                                ['Berapa lama permohonan diproses?', 'Permohonan diproses maksimal 1×24 jam kerja setelah dokumen lengkap dan dapat diperiksa oleh pengurus.'],
                                ['Apa yang harus dilakukan jika dokumen ditolak?', 'Periksa catatan revisi pada halaman detail pengajuan, perbaiki dokumen atau data, lalu kirim ulang permohonan.'],
                                ['Apakah surat hasil persetujuan dapat dicetak?', 'Ya. Surat yang telah disetujui dapat dilihat dan diunduh dalam format PDF.'],
                                ['Bagaimana memastikan surat asli?', 'Gunakan formulir Cek Keaslian Surat dengan token yang tercantum pada QR code surat.'],
                            ] as $faq)
                                <details class="group py-5">
                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-gray-900">
                                        {{ $faq[0] }}
                                        <svg class="h-5 w-5 shrink-0 text-gray-500 transition group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </summary>
                                    <p class="mt-3 text-sm leading-6 text-gray-600">{{ $faq[1] }}</p>
                                </details>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-col gap-6">
                        <section class="rounded-xl border border-indigo-100 bg-indigo-50 p-6 sm:p-8">
                            <h2 class="text-2xl font-bold text-gray-900">Cek Keaslian Surat</h2>
                            <p class="mt-2 text-sm leading-6 text-gray-600">Masukkan token pada QR code surat untuk memastikan status dan keaslian dokumen.</p>
                            <form method="POST" action="{{ route('verification.check') }}" class="mt-6 flex flex-col gap-3">
                                @csrf
                                <label for="token" class="text-sm font-semibold text-gray-700">Token verifikasi surat</label>
                                <input id="token" name="token" type="text" value="{{ old('token') }}" required
                                       placeholder="Contoh: 550e8400-e29b-41d4-a716-446655440000"
                                       class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <button type="submit" class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                                    Periksa Keaslian
                                </button>
                            </form>
                            <x-input-error :messages="$errors->get('token')" class="mt-2" />
                        </section>

                        <section class="rounded-xl border border-gray-200 bg-white p-6 sm:p-8">
                            <h2 class="text-xl font-bold text-gray-900">Kontak Pengurus</h2>
                            <dl class="mt-5 grid gap-4 text-sm">
                                <div>
                                    <dt class="text-gray-500">WhatsApp</dt>
                                    <dd class="mt-1 font-semibold text-gray-900">
                                        @if ($whatsappUrl)
                                            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="text-indigo-600 hover:underline">{{ $settings->whatsapp }}</a>
                                        @else
                                            {{ $settings->whatsapp ?: '-' }}
                                        @endif
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-gray-500">Jam layanan</dt>
                                    <dd class="mt-1 font-semibold text-gray-900">{{ $settings->service_hours ?: \App\Models\RtRwSetting::DEFAULT_SERVICE_HOURS }}</dd>
                                </div>
                                <div>
                                    <dt class="text-gray-500">Sekretariat</dt>
                                    <dd class="mt-1 text-gray-900">{{ $settings->secretariat_address ?: '-' }}</dd>
                                </div>
                            </dl>
                        </section>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-gray-100 bg-white py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col items-center gap-4 text-center text-xs text-gray-500">
                <div class="flex flex-wrap justify-center gap-3">
                    <a href="{{ route('privacy') }}" class="hover:text-gray-700 hover:underline">Kebijakan Privasi</a>
                    <a href="{{ route('terms') }}" class="hover:text-gray-700 hover:underline">Syarat dan Ketentuan</a>
                </div>
                <p>&copy; {{ date('Y') }} {{ config('app.name', 'Surat RT/RW') }} · RT {{ $settings->rt_name ?: '-' }} / RW {{ $settings->rw_name ?: '-' }} · Kelurahan {{ $settings->kelurahan ?: '-' }}.</p>
            </div>
        </div>
    </footer>
</body>
</html>
