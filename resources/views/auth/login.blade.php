<x-guest-layout>
    <x-slot name="title">Masuk</x-slot>

    <div class="mb-5">
        <h1 class="auth-page-title text-ink">Masuk ke Akun</h1>
        <p class="mt-1.5 text-[15px] leading-6 text-[#56635f]">Gunakan akun Pengurus atau Warga untuk melanjutkan.</p>
    </div>

    <!-- Status sesi -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    @if (session('registered_email'))
        <div class="mb-4 rounded-xl border border-green-200 bg-green-50 p-3 text-sm font-semibold text-green-800" role="status">
            Akun berhasil dibuat. Masukkan kata sandi untuk melanjutkan.
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" data-loading-feedback class="grid gap-[17px]">
        @csrf

        <!-- Alamat email -->
        <div class="grid gap-1.5">
            <x-input-label for="email" value="Alamat Email" class="text-[14px] leading-5" />
            <x-text-input id="email"
                          class="w-full"
                          type="email"
                          name="email"
                          :value="old('email', session('registered_email'))"
                          placeholder="nama@email.com"
                          required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Kata sandi -->
        <div class="grid gap-1.5">
            <div class="flex items-center justify-between">
                <x-input-label for="password" value="Kata Sandi" />
                @if (Route::has('password.request'))
                    <a class="inline-flex min-h-11 items-center text-sm font-semibold text-brand-700 hover:underline" href="{{ route('password.request') }}">
                        Lupa kata sandi?
                    </a>
                @endif
            </div>

            <x-password-input id="password"
                              class="w-full"
                              name="password"
                              required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Ingat saya -->
        <div class="flex items-center">
            <label for="remember_me" class="inline-flex min-h-11 items-center">
                <input id="remember_me" type="checkbox" class="rounded border-[#bdcac5] text-brand-500 shadow-sm focus:ring-brand-500" name="remember">
                <span class="ms-2 text-base text-[#56635f]">Ingat saya di perangkat ini</span>
            </label>
        </div>

        <div>
            <button type="submit"
                    class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl border border-transparent bg-brand-500 px-4 text-[16px] font-semibold text-white shadow-sm hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-70">
                <svg data-loading-spinner class="hidden h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle class="opacity-30" cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-90" d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>
                </svg>
                <span data-loading-label>Masuk</span>
            </button>
        </div>
    </form>

    @if ($demoLogin !== null)
        <section class="mt-6 rounded-xl border border-brand-100 bg-brand-50 p-4" aria-labelledby="demo-login-title">
            <h2 id="demo-login-title" class="text-sm font-bold text-brand-800">Akun Demo Warga</h2>
            <p class="mt-1 text-sm leading-5 text-[#56635f]">Gunakan akun ini untuk mencoba fitur sebagai warga.</p>
            <dl class="mt-3 grid gap-2 text-sm">
                <div>
                    <dt class="font-semibold text-[#56635f]">Email</dt>
                    <dd class="break-all font-mono text-ink">{{ $demoLogin['email'] }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-[#56635f]">Kata sandi</dt>
                    <dd class="break-all font-mono text-ink">{{ $demoLogin['password'] }}</dd>
                </div>
            </dl>
        </section>
    @endif

    <div class="mt-6 text-center text-base text-[#56635f]">
        Belum memiliki akun warga?
        <a href="{{ route('register') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-700 hover:underline">
            Daftar
        </a>
    </div>

</x-guest-layout>
