@php
    $letterRequest = $letterRequest ?? null;
    $isEdit = $letterRequest !== null;
@endphp

<form method="POST"
      action="{{ $action }}"
      enctype="multipart/form-data"
      class="space-y-6">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    {{-- Jenis surat --}}
    <div>
        <x-input-label for="letter_type_id" value="Jenis Surat" />
        <select id="letter_type_id" name="letter_type_id"
                class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">-- Pilih jenis surat --</option>
            @foreach ($letterTypes as $type)
                <option value="{{ $type->id }}"
                    @selected(old('letter_type_id', $letterRequest?->letter_type_id) == $type->id)>
                    {{ $type->name }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('letter_type_id')" class="mt-2" />
    </div>

    {{-- Keperluan --}}
    <div>
        <x-input-label for="purpose" value="Keperluan" />
        <textarea id="purpose" name="purpose" rows="4"
                  class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                  placeholder="Contoh: untuk melamar pekerjaan di PT ...">{{ old('purpose', $letterRequest?->purpose) }}</textarea>
        <x-input-error :messages="$errors->get('purpose')" class="mt-2" />
    </div>

    {{-- Lampiran --}}
    <div>
        <x-input-label for="attachment" :value="$isEdit ? 'Ganti Lampiran (opsional)' : 'Lampiran (opsional)'" />

        @if ($isEdit && $letterRequest->attachment)
            <p class="mt-1 text-sm text-gray-600">
                Lampiran saat ini:
                <a href="{{ route('warga.letter-requests.attachment', $letterRequest) }}"
                   class="text-indigo-600 hover:underline">Unduh</a>.
                Pilih berkas baru hanya jika ingin menggantinya.
            </p>
        @endif

        <input id="attachment" name="attachment" type="file"
               accept=".jpg,.jpeg,.png,.pdf"
               class="block w-full mt-1 text-sm text-gray-700 border border-gray-300 rounded-md cursor-pointer" />
        <p class="mt-1 text-xs text-gray-500">Format JPG, PNG, atau PDF. Maksimal 2 MB.</p>
        <x-input-error :messages="$errors->get('attachment')" class="mt-2" />
    </div>

    <div class="flex items-center justify-end gap-4">
        <a href="{{ $cancelUrl }}" class="text-sm text-gray-600 hover:underline">Batal</a>
        <x-primary-button>{{ $submitLabel }}</x-primary-button>
    </div>
</form>