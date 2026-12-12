<x-guest-layout>
    <x-slot name="title">Daftar</x-slot>

    <div class="mb-5">
        <h1 class="auth-page-title text-ink">Daftar Akun Warga</h1>
        <p class="mt-1.5 text-[15px] leading-6 text-[#56635f]">Daftarkan akun untuk mengajukan permohonan surat secara mandiri.</p>
    </div>

    <form method="POST"
          action="{{ route('register') }}"
          data-loading-feedback
          x-data="{ email:'{{ old('email') }}', emailTouched:false, emailValid:true, password:'', passwordConfirmation:'', strength:0, updateStrength(value) { this.password=value; this.strength=value.length >= 8 ? (/(?=.*[A-Za-z])(?=.*\d)/.test(value) ? (value.length >= 12 ? 3 : 2) : 1) : 0; } }"
          x-init="if (window.matchMedia('(min-width: 768px)').matches) $nextTick(() => $refs.name?.focus({ preventScroll: true }))"
          class="grid gap-[17px]">
        @csrf

        <!-- Nama -->
        <div class="grid gap-1.5">
            <x-input-label for="name" value="Nama Lengkap" class="text-[14px] leading-5" />
            <x-text-input id="name"
                          x-ref="name"
                          class="w-full"
                          type="text"
                          name="name"
                          :value="old('name')"
                          placeholder="Contoh: Ahmad Fauzi"
                          required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Alamat email -->
        <div class="grid gap-1.5">
            <x-input-label for="email" value="Alamat Email" class="text-[14px] leading-5" />
            <x-text-input id="email"
                          x-ref="email"
                          x-model="email"
                          x-on:input="emailValid=$refs.email.checkValidity()"
                          x-on:blur="emailTouched=true; emailValid=$refs.email.checkValidity()"
                          type="email"
                          name="email"
                          :value="old('email')"
                          placeholder="nama@email.com"
                          aria-describedby="email-error"
                          required autocomplete="username" />
            <p id="email-error"
               class="text-[13px] font-semibold leading-5 text-red-700"
               aria-live="polite"
               x-show="emailTouched && !emailValid">
                Masukkan alamat email yang valid.
            </p>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Kata sandi dan konfirmasi -->
        <div class="grid min-w-0 grid-cols-1 gap-[17px] md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
            <div class="grid min-w-0 content-start gap-1.5">
                <x-input-label for="password" value="Kata Sandi" class="text-[14px] leading-5" />
                <x-password-input id="password"
                                  class="w-full"
                                  name="password"
                                  x-model="password"
                                  x-on:input="updateStrength($event.target.value)"
                                  aria-describedby="password-hint password-strength"
                                  required autocomplete="new-password" />
                <p id="password-hint" class="text-[13px] leading-5 text-[#56635f]">Minimal 8 karakter.</p>
                <div id="password-strength" class="grid grid-cols-3 gap-1.5" role="status" aria-live="polite" aria-label="Indikator kekuatan kata sandi">
                    <span class="h-1.5 rounded-full" x-bind:class="strength >= 1 ? 'bg-brand-500' : 'bg-[#dfe7e3]'"></span>
                    <span class="h-1.5 rounded-full" x-bind:class="strength >= 2 ? 'bg-brand-500' : 'bg-[#dfe7e3]'"></span>
                    <span class="h-1.5 rounded-full" x-bind:class="strength >= 3 ? 'bg-brand-500' : 'bg-[#dfe7e3]'"></span>
                </div>
                <x-input-error :messages="$errors->get('password')" class="mt-1" />
            </div>

            <div class="grid min-w-0 content-start gap-1.5">
                <x-input-label for="password_confirmation" value="Ulangi Kata Sandi" class="text-[14px] leading-5" />
                <x-password-input id="password_confirmation"
                                  class="w-full"
                                  name="password_confirmation"
                                  x-model="passwordConfirmation"
                                  aria-describedby="password-match-error"
                                  required autocomplete="new-password" />
                <p id="password-match-error"
                   class="hidden text-[13px] font-semibold leading-5 text-red-700"
                   aria-live="polite">
                    Kata sandi tidak cocok.
                </p>
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1" />
            </div>
        </div>

        <div class="grid gap-1.5">
            <label for="privacy_accepted" class="flex min-h-11 cursor-pointer items-start gap-3 text-[14px] leading-5 text-[#56635f]">
                <input id="privacy_accepted"
                       name="privacy_accepted"
                       type="checkbox"
                       value="1"
                       @checked(old('privacy_accepted'))
                       required
                       class="mt-0.5 h-[18px] w-[18px] shrink-0 rounded border-[#bdcac5] text-brand-500 shadow-sm">
                <span>
                    Saya menyetujui <a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="font-semibold text-brand-700 hover:underline">Kebijakan Privasi</a>
                    dan <a href="{{ route('terms') }}" target="_blank" rel="noopener" class="font-semibold text-brand-700 hover:underline">Syarat dan Ketentuan</a>.
                </span>
            </label>
            <x-input-error :messages="$errors->get('privacy_accepted')" class="mt-2" />
        </div>

        <div class="grid gap-2">
            <p class="flex items-start gap-2 text-[13px] leading-5 text-[#56635f]">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" stroke-width="2"></circle>
                    <path stroke-linecap="round" stroke-width="2" d="M12 11v5m0-8h.01"></path>
                </svg>
                <span>Setelah memverifikasi email, lengkapi NIK, nomor HP, alamat, dan RT/RW di Profil Saya agar pengurus dapat meninjau profil.</span>
            </p>
            <button type="submit"
                    class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl border border-transparent bg-brand-500 px-4 text-[16px] font-semibold text-white shadow-sm hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-70">
                <svg data-loading-spinner class="hidden h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle class="opacity-30" cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-90" d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>
                </svg>
                <span data-loading-label>Daftar</span>
            </button>
        </div>
    </form>

    <div class="mt-4 text-center text-[15px] text-[#56635f]">
        Sudah memiliki akun?
        <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-700 hover:underline">
            Masuk di sini
        </a>
    </div>
</x-guest-layout>
