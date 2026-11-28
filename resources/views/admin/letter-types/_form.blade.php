@csrf

<div>
    <x-input-label for="name" value="Nama Jenis Surat" />
    <x-text-input id="name" name="name" type="text" class="block w-full mt-1"
        :value="old('name', $letterType->name ?? '')" required autofocus />
    <x-input-error class="mt-2" :messages="$errors->get('name')" />
</div>

<div>
    <x-input-label for="description" value="Deskripsi (opsional)" />
    <textarea id="description" name="description" rows="4"
        class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('description', $letterType->description ?? '') }}</textarea>
    <x-input-error class="mt-2" :messages="$errors->get('description')" />
</div>

<div class="flex items-center gap-4">
    <x-primary-button>Simpan</x-primary-button>
    <a href="{{ route('admin.letter-types.index') }}" class="text-sm text-gray-600 underline hover:text-gray-900">
        Batal
    </a>
</div>