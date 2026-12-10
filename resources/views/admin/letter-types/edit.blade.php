<x-app-layout>
    <x-slot name="title">Ubah Jenis Surat</x-slot>

    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            Ubah Jenis Surat
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="p-6 bg-white shadow-sm sm:rounded-lg">
                <form method="POST" action="{{ route('admin.letter-types.update', $letterType) }}" class="space-y-6">
                    @method('PUT')
                    @include('admin.letter-types._form')
                </form>
            </div>
        </div>
    </div>
</x-app-layout>