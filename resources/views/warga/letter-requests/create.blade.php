<x-app-layout>
    <x-slot name="title">Ajukan Surat</x-slot>

    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            Ajukan Surat
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="p-6 bg-white shadow-sm sm:rounded-lg">
                @include('warga.letter-requests._form', [
                    'action'      => route('warga.letter-requests.store'),
                    'submitLabel' => 'Kirim Pengajuan',
                    'cancelUrl'   => route('warga.letter-requests.index'),
                ])
            </div>
        </div>
    </div>
</x-app-layout>