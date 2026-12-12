<x-app-layout>
    <x-slot name="title">Tambah Jenis Surat</x-slot>

    <x-slot name="header">
        <h2 class="text-2xl font-semibold leading-tight text-ink">
            Tambah Jenis Surat
        </h2>
    </x-slot>

    <div class="py-12">
        <x-page-container>
            <div class="rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-4 shadow-[var(--shadow-card)] sm:p-6">
                <form method="POST" action="{{ route('admin.letter-types.store') }}" class="space-y-6">
                    @include('admin.letter-types._form')
                </form>
            </div>
        </x-page-container>
    </div>
</x-app-layout>