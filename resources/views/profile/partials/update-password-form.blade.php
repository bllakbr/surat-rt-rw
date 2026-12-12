@if ($user->isWarga())
    <section id="keamanan" class="scroll-mt-24 rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-4 shadow-[var(--shadow-card)] sm:p-6">
        <header>
            <h2 class="text-lg font-semibold text-ink">Perbarui Kata Sandi · Keamanan</h2>
            <p class="mt-1 text-sm leading-6 text-[#66736f]">Gunakan kata sandi yang panjang dan unik untuk menjaga keamanan akun Anda.</p>
        </header>

        @if (session('status') === 'password-updated')
            <div class="mt-4 flex items-center gap-2 rounded-xl border border-green-200 bg-green-50 p-3 text-sm font-semibold text-green-800" role="status">
                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                </svg>
                Kata sandi berhasil diperbarui.
            </div>
        @endif

        <form method="post"
              action="{{ route('password.update') }}"
              data-loading-feedback
              class="mt-5 grid grid-cols-1 gap-4">
            @csrf
            @method('put')

            <div>
                <x-input-label for="update_password_current_password" value="Kata Sandi Saat Ini" class="text-[14px] font-semibold" />
                <x-password-input id="update_password_current_password" name="current_password" class="mt-1" autocomplete="current-password" />
                <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="update_password_password" value="Kata Sandi Baru" class="text-[14px] font-semibold" />
                    <x-password-input id="update_password_password" name="password" class="mt-1" autocomplete="new-password" />
                    <p class="mt-1 text-xs text-[#66736f]">Minimal 8 karakter.</p>
                    <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="update_password_password_confirmation" value="Konfirmasi Kata Sandi" class="text-[14px] font-semibold" />
                    <x-password-input id="update_password_password_confirmation" name="password_confirmation" class="mt-1" autocomplete="new-password" />
                    <p class="mt-1 text-xs text-[#66736f]">Ulangi kata sandi baru.</p>
                    <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
                </div>
            </div>

            <div class="flex justify-end border-t border-[#e4ebe8] pt-5">
                <button type="submit"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-brand-500 px-5 text-sm font-semibold text-white shadow-[var(--shadow-sm)] hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60">
                    <svg data-loading-spinner class="hidden h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span data-loading-label>Simpan Kata Sandi</span>
                </button>
            </div>
        </form>
    </section>
@else
    <section>
        <header>
            <h2 class="text-lg font-medium text-gray-900">Perbarui Kata Sandi</h2>
            <p class="mt-1 text-sm text-gray-600">Gunakan kata sandi yang panjang dan unik untuk menjaga keamanan akun Anda.</p>
        </header>
        <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-6">
            @csrf
            @method('put')
            <div>
                <x-input-label for="update_password_current_password" value="Kata Sandi Saat Ini" />
                <x-password-input id="update_password_current_password" name="current_password" class="mt-1" autocomplete="current-password" />
                <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="update_password_password" value="Kata Sandi Baru" />
                <x-password-input id="update_password_password" name="password" class="mt-1" autocomplete="new-password" />
                <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="update_password_password_confirmation" value="Konfirmasi Kata Sandi" />
                <x-password-input id="update_password_password_confirmation" name="password_confirmation" class="mt-1" autocomplete="new-password" />
                <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
            </div>
            <div><x-primary-button>Simpan</x-primary-button></div>
        </form>
    </section>
@endif
