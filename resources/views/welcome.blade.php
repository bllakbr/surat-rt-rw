<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sistem Pelayanan Surat RT/RW Online</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen text-gray-800 bg-gray-50 font-sans antialiased">
    {{-- Navbar --}}
    <nav class="bg-white border-b border-gray-100 shadow-xs">
        <div class="px-4 mx-auto max-w-7xl sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center w-10 h-10 text-white bg-indigo-600 rounded-lg shadow-sm">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                    </div>
                    <div>
                        <span class="text-lg font-bold text-gray-900 tracking-tight">{{ config('app.name', 'Surat RT/RW') }}</span>
                        <span class="hidden sm:inline-block ms-2 px-2 py-0.5 text-xs font-semibold text-indigo-700 bg-indigo-50 rounded-full">Pelayanan Mandiri</span>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    @if (Route::has('login'))
                        @auth
                            <a href="{{ route('dashboard') }}"
                               class="inline-flex items-center px-4 py-2 text-sm font-semibold text-white bg-indigo-600 rounded-md hover:bg-indigo-500 transition shadow-sm">
                                Dashboard &rarr;
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                               class="text-sm font-medium text-gray-600 hover:text-gray-900 transition px-3 py-2">
                                Masuk
                            </a>

                            @if (Route::has('register'))
                                <a href="{{ route('register') }}"
                                   class="inline-flex items-center px-4 py-2 text-sm font-semibold text-white bg-indigo-600 rounded-md hover:bg-indigo-500 transition shadow-sm">
                                    Daftar Akun
                                </a>
                            @endif
                        @endauth
                    @endif
                </div>
            </div>
        </div>
    </nav>

    {{-- Hero Section --}}
    <main>
        <section class="py-16 sm:py-24 bg-linear-to-b from-white to-gray-50 border-b border-gray-100">
            <div class="px-4 mx-auto max-w-7xl sm:px-6 lg:px-8 text-center">
                <div class="inline-flex items-center gap-2 px-3 py-1 mb-6 text-xs font-semibold text-indigo-700 bg-indigo-50 border border-indigo-100 rounded-full">
                    <span class="w-2 h-2 bg-indigo-600 rounded-full animate-pulse"></span>
                    Sistem Layanan Mandiri Pengajuan Surat RT/RW Daring
                </div>

                <h1 class="text-4xl font-extrabold tracking-tight text-gray-900 sm:text-5xl lg:text-6xl max-w-4xl mx-auto leading-tight">
                    Pengurusan Surat Pengantar RT/RW <span class="text-indigo-600">Cepat, Tertib, & Resmi</span>
                </h1>

                <p class="mt-6 text-lg text-gray-600 max-w-2xl mx-auto leading-relaxed">
                    Ajukan Surat Keterangan Domisili, Pengantar SKCK, SKTM, dan Pengantar KTP langsung dari rumah. Pantau proses verifikasi secara transparan hingga dokumen siap cetak.
                </p>

                <div class="flex flex-wrap items-center justify-center gap-4 mt-8">
                    @auth
                        <a href="{{ route('dashboard') }}"
                           class="inline-flex items-center gap-2 px-6 py-3 text-base font-semibold text-white bg-indigo-600 rounded-lg hover:bg-indigo-500 shadow-md transition">
                            Buka Dashboard Pengajuan &rarr;
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="inline-flex items-center gap-2 px-6 py-3 text-base font-semibold text-white bg-indigo-600 rounded-lg hover:bg-indigo-500 shadow-md transition">
                            Mulai Ajukan Surat &rarr;
                        </a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}"
                               class="inline-flex items-center px-6 py-3 text-base font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition shadow-xs">
                                Registrasi Warga Baru
                            </a>
                        @endif
                    @endauth
                </div>
            </div>
        </section>

        {{-- Fitur Unggulan --}}
        <section class="py-16 bg-white border-b border-gray-100">
            <div class="px-4 mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="text-center max-w-3xl mx-auto mb-12">
                    <h2 class="text-2xl font-bold text-gray-900 sm:text-3xl">Kemudahan Layanan Digital RT/RW</h2>
                    <p class="mt-2 text-sm text-gray-600">Pelayanan administrasi warga modern berbasis web yang efisien dan transparan.</p>
                </div>

                <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-3">
                    {{-- Fitur 1 --}}
                    <div class="p-6 bg-gray-50 border border-gray-100 rounded-xl hover:shadow-md transition">
                        <div class="flex items-center justify-center w-12 h-12 text-indigo-600 bg-indigo-100 rounded-lg mb-4">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900">Pengajuan Mandiri 24/7</h3>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            Warga dapat mengajukan permohonan surat kapan saja dari HP atau laptop tanpa perlu antre fisik di rumah Ketua RT.
                        </p>
                    </div>

                    {{-- Fitur 2 --}}
                    <div class="p-6 bg-gray-50 border border-gray-100 rounded-xl hover:shadow-md transition">
                        <div class="flex items-center justify-center w-12 h-12 text-blue-600 bg-blue-100 rounded-lg mb-4">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900">Pelacakan Status Real-time</h3>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            Setiap permohonan dilengkapi lini masa riwayat status: Diajukan &rarr; Diverifikasi &rarr; Disetujui/Ditolak secara transparan.
                        </p>
                    </div>

                    {{-- Fitur 3 --}}
                    <div class="p-6 bg-gray-50 border border-gray-100 rounded-xl hover:shadow-md transition">
                        <div class="flex items-center justify-center w-12 h-12 text-green-600 bg-green-100 rounded-lg mb-4">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                            </svg>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900">Nomor Otomatis & Cetak PDF</h3>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            Surat yang disetujui otomatis memiliki nomor surat resmi RT/RW dan dapat langsung diunduh atau dicetak dalam format PDF standar A4.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Akun Demo Section (Untuk Pengujian & Presentasi) --}}
        <section class="py-12 bg-gray-50">
            <div class="px-4 mx-auto max-w-4xl sm:px-6 lg:px-8">
                <div class="p-6 bg-white border border-gray-200 rounded-xl shadow-xs">
                    <h3 class="text-base font-bold text-gray-900 uppercase tracking-wide text-center mb-4">
                        Informasi Akun Pengujian (Demo)
                    </h3>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
                        <div class="p-4 rounded-lg bg-indigo-50 border border-indigo-100">
                            <div class="font-bold text-indigo-900">Akun Pengurus (Admin RT/RW)</div>
                            <div class="mt-2 text-gray-700">Email: <span class="font-mono font-semibold">admin@suratrt.test</span></div>
                            <div class="text-gray-700">Password: <span class="font-mono font-semibold">admin12345</span></div>
                            <div class="mt-2 text-xs text-indigo-700">Akses: Verifikasi, tolak, setujui surat, kelola jenis surat, dashboard statistik.</div>
                        </div>

                        <div class="p-4 rounded-lg bg-green-50 border border-green-100">
                            <div class="font-bold text-green-900">Akun Pemohon (Warga)</div>
                            <div class="mt-2 text-gray-700">Email: <span class="font-mono font-semibold">tes@contoh.com</span></div>
                            <div class="text-gray-700">Password: <span class="font-mono font-semibold">password123</span></div>
                            <div class="mt-2 text-xs text-green-700">Akses: Ajukan surat, ubah/batalkan draf, pantau riwayat, cetak PDF resmi.</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- Footer --}}
    <footer class="py-8 bg-white border-t border-gray-100 text-center text-xs text-gray-500">
        <p>&copy; {{ date('Y') }} {{ config('app.name', 'Surat RT/RW') }} &middot; Sistem Informasi Pelayanan Surat Pengantar Rukun Tetangga / Rukun Warga.</p>
    </footer>
</body>
</html>
