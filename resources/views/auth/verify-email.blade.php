<x-guest-layout>
    <x-slot name="title">Verifikasi Email</x-slot>

    <div class="grid gap-5">
        <div>
            <h1 class="auth-page-title text-ink">Verifikasi alamat email</h1>
            <p class="mt-1.5 text-[15px] leading-6 text-[#56635f]">
                Kami mengirim tautan verifikasi ke <strong class="break-all">{{ auth()->user()->email }}</strong>.
                Buka tautan tersebut untuk melanjutkan, lalu lengkapi profil agar pengurus dapat memverifikasi data warga.
            </p>
        </div>

        @if (session('status') === 'verification-link-sent')
            <div class="rounded-xl border border-green-200 bg-green-50 p-3 text-sm font-semibold text-green-800" role="status">
                Tautan verifikasi telah dikirim. Periksa kotak masuk dan folder spam email Anda.
            </div>
        @elseif (session('status') === 'email-verified')
            <div class="rounded-xl border border-green-200 bg-green-50 p-3 text-sm font-semibold text-green-800" role="status">
                Email berhasil diverifikasi. Silakan lengkapi profil warga Anda.
            </div>
        @endif

        @if (config('mail.default') === 'log')
            <p class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm leading-5 text-amber-900">
                Pengiriman email saat ini menggunakan mode pencatatan. Jika email tidak masuk ke inbox, tautan verifikasi dapat ditemukan di
                <code class="break-all">storage/logs/laravel.log</code>. Untuk pengiriman ke inbox, aplikasi memerlukan layanan SMTP atau Mailpit.
            </p>
        @endif

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit"
                    class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-brand-500 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                Kirim ulang tautan verifikasi
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-[#dbe5e1] px-4 text-sm font-semibold text-brand-700 transition hover:bg-brand-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                Keluar
            </button>
        </form>
    </div>
</x-guest-layout>
