<x-app-layout>
    <x-slot name="title">Ubah Pengajuan</x-slot>

    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            Ubah Pengajuan
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="p-6 bg-white shadow-sm sm:rounded-lg">
                @include('warga.letter-requests._form', [
                    'action'      => route('warga.letter-requests.update', $letterRequest),
                    'submitLabel' => $letterRequest->status === \App\Enums\LetterRequestStatus::PerluPerbaikan
                        ? 'Kirim Ulang Pengajuan'
                        : 'Simpan Perubahan',
                    'cancelUrl'   => route('warga.letter-requests.show', $letterRequest),
                ])
            </div>
        </div>
    </div>
</x-app-layout>