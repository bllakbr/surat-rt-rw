<x-warga-layout>
    <x-slot name="title">Ubah Pengajuan</x-slot>

    <x-slot name="header">
        <h2 class="text-ink">
            Ubah Pengajuan
        </h2>
    </x-slot>

    <div class="py-6 sm:py-8">
        <x-page-container>
            <div class="rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-4 shadow-[var(--shadow-card)] sm:p-6">
                @include('warga.letter-requests._form', [
                    'action'      => route('warga.letter-requests.update', $letterRequest),
                    'submitLabel' => $letterRequest->status === \App\Enums\LetterRequestStatus::PerluPerbaikan
                        ? 'Kirim Ulang Pengajuan'
                        : 'Simpan Perubahan',
                    'cancelUrl'   => route('warga.letter-requests.show', $letterRequest),
                ])
            </div>
        </x-page-container>
    </div>
</x-warga-layout>