<x-app-layout>
    <x-slot name="title">Ajukan Surat</x-slot>

    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            Ajukan Surat
        </h2>
    </x-slot>

    <div class="py-8">
        <x-page-container>
            <div class="p-6 bg-white shadow-sm sm:rounded-lg">
                @include('warga.letter-requests._form', [
                    'action'      => route('warga.letter-requests.store'),
                    'submitLabel' => 'Kirim Pengajuan',
                    'cancelUrl'   => route('warga.letter-requests.index'),
                ])
            </div>
        </x-page-container>
    </div>
</x-app-layout>