<x-warga-layout>
    <x-slot name="title">Ajukan Surat</x-slot>

    <x-slot name="header">
        <h2 class="text-ink">
            Ajukan Surat
        </h2>
    </x-slot>

    <div class="py-6 sm:py-8">
        <x-page-container>
            <div class="rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-4 shadow-[var(--shadow-card)] sm:p-6">
                @include('warga.letter-requests._form', [
                    'action'      => route('warga.letter-requests.store'),
                    'submitLabel' => 'Kirim Pengajuan',
                    'cancelUrl'   => route('warga.letter-requests.index'),
                ])
            </div>
        </x-page-container>
    </div>
</x-warga-layout>