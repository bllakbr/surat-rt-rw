@php
    $additionalFields = old('additional_fields', $letterType->additional_fields ?? []);
    $requiredAttachments = old('required_attachments', $letterType->required_attachments ?? []);
    $additionalFields = is_array($additionalFields) ? $additionalFields : [];
    $requiredAttachments = is_array($requiredAttachments) ? $requiredAttachments : [];
    $nextFieldIndex = $additionalFields === [] ? 0 : max(array_map('intval', array_keys($additionalFields))) + 1;
    $nextAttachmentIndex = $requiredAttachments === [] ? 0 : max(array_map('intval', array_keys($requiredAttachments))) + 1;
@endphp

@csrf

<div>
    <x-input-label for="name" value="Nama Jenis Surat" />
    <x-text-input id="name" name="name" type="text" class="block w-full mt-1"
        :value="old('name', $letterType->name ?? '')" required autofocus />
    <p class="mt-1 text-xs text-gray-500">Slug akan dibuat otomatis dari nama: <span id="slug-preview">{{ old('slug', $letterType->slug ?? '') }}</span></p>
    <x-input-error class="mt-2" :messages="$errors->get('name')" />
</div>

<div>
    <x-input-label for="description" value="Deskripsi (opsional)" />
    <textarea id="description" name="description" rows="3"
        class="block w-full mt-1 rounded-[var(--radius-input)] border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">{{ old('description', $letterType->description ?? '') }}</textarea>
    <x-input-error class="mt-2" :messages="$errors->get('description')" />
</div>

<div>
    <x-input-label for="template_body" value="Template Isi Surat" />
    <textarea id="template_body" name="template_body" rows="7"
        class="block w-full mt-1 rounded-[var(--radius-input)] border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500"
        placeholder="Tulis template isi surat menggunakan placeholder yang tersedia">{{ old('template_body', $letterType->template_body ?? '') }}</textarea>
    <p class="mt-1 text-xs text-gray-500">Placeholder: @{{nama}}, @{{nik}}, @{{alamat}}, @{{keperluan}}, @{{nomor_surat}}, @{{tanggal}}. Nilai pratinjau adalah contoh.</p>
    <x-input-error class="mt-2" :messages="$errors->get('template_body')" />
    <div class="mt-3">
        <p class="text-sm font-medium text-gray-700">Pratinjau template</p>
        <pre id="template-preview" class="p-3 mt-1 text-sm text-gray-700 whitespace-pre-wrap bg-gray-50 rounded-md"></pre>
    </div>
</div>

<div class="space-y-3">
    <div class="flex items-center justify-between">
        <h3 class="font-medium text-gray-900">Field Tambahan</h3>
        <button type="button" id="add-additional-field" class="text-sm font-semibold text-brand-700 underline">Tambah field</button>
    </div>
    <div id="additional-fields" class="space-y-3">
        @foreach ($additionalFields as $index => $field)
            <div class="grid grid-cols-1 gap-3 p-3 border rounded-md sm:grid-cols-12" data-field-row>
                <div class="sm:col-span-4">
                    <label class="text-sm text-gray-600">Label</label>
                    <input name="additional_fields[{{ $index }}][label]" value="{{ $field['label'] ?? '' }}"
                        class="block w-full mt-1 border-gray-300 rounded-md shadow-sm" maxlength="100">
                </div>
                <div class="sm:col-span-3">
                    <label class="text-sm text-gray-600">Tipe</label>
                    <select name="additional_fields[{{ $index }}][type]" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm">
                        @foreach (['text' => 'Teks', 'textarea' => 'Teks panjang', 'number' => 'Angka', 'date' => 'Tanggal', 'email' => 'Email', 'tel' => 'Telepon'] as $value => $label)
                            <option value="{{ $value }}" @selected(($field['type'] ?? 'text') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center sm:col-span-3">
                    <input type="hidden" name="additional_fields[{{ $index }}][required]" value="0">
                    <input type="checkbox" name="additional_fields[{{ $index }}][required]" value="1"
                        @checked((bool) ($field['required'] ?? false))
                        class="text-brand-600 border-gray-300 rounded shadow-sm">
                    <span class="ml-2 text-sm text-gray-700">Wajib diisi</span>
                </div>
                <div class="flex items-center justify-end sm:col-span-2">
                    <button type="button" data-remove-row class="text-sm text-red-600 underline">Hapus</button>
                </div>
                <x-input-error class="sm:col-span-12" :messages="$errors->get('additional_fields.'.$index.'.label')" />
                <x-input-error class="sm:col-span-12" :messages="$errors->get('additional_fields.'.$index.'.type')" />
            </div>
        @endforeach
    </div>
    <x-input-error :messages="$errors->get('additional_fields')" />
    @foreach ($errors->getMessages() as $errorKey => $messages)
        @if (str_starts_with($errorKey, 'additional_fields.') && str_ends_with($errorKey, '.key'))
            <p class="text-sm text-red-600">{{ implode(' ', $messages) }}</p>
        @endif
    @endforeach
</div>

<div class="space-y-3">
    <div class="flex items-center justify-between">
        <h3 class="font-medium text-gray-900">Lampiran Wajib</h3>
        <button type="button" id="add-required-attachment" class="text-sm font-semibold text-brand-700 underline">Tambah lampiran</button>
    </div>
    <div id="required-attachments" class="space-y-3">
        @foreach ($requiredAttachments as $index => $attachment)
            <div class="flex items-center gap-3 p-3 border rounded-md" data-attachment-row>
                <input name="required_attachments[{{ $index }}][label]" value="{{ $attachment['label'] ?? '' }}"
                    placeholder="Contoh: Foto KTP" class="block w-full border-gray-300 rounded-md shadow-sm" maxlength="150">
                <button type="button" data-remove-row class="text-sm text-red-600 underline">Hapus</button>
                <x-input-error :messages="$errors->get('required_attachments.'.$index.'.label')" />
            </div>
        @endforeach
    </div>
    <x-input-error :messages="$errors->get('required_attachments')" />
    @foreach ($errors->getMessages() as $errorKey => $messages)
        @if (str_starts_with($errorKey, 'required_attachments.') && str_ends_with($errorKey, '.key'))
            <p class="text-sm text-red-600">{{ implode(' ', $messages) }}</p>
        @endif
    @endforeach
</div>

<div>
    <x-input-label for="validity_days" value="Masa Berlaku Surat (hari)" />
    <x-text-input id="validity_days" name="validity_days" type="number" min="1" max="3650"
        class="block w-full mt-1" :value="old('validity_days', $letterType->validity_days ?? 30)" />
    <p class="mt-1 text-xs text-gray-500">Kosongkan jika surat tidak memiliki batas masa berlaku.</p>
    <x-input-error class="mt-2" :messages="$errors->get('validity_days')" />
</div>

<div>
    <input type="hidden" name="is_active" value="0">
    <label class="inline-flex items-center gap-2">
        <input type="checkbox" name="is_active" value="1"
            @checked((bool) old('is_active', $letterType->is_active ?? true))
            class="text-brand-600 border-gray-300 rounded shadow-sm">
        <span class="text-sm text-gray-700">Jenis surat aktif dan dapat diajukan warga</span>
    </label>
    <x-input-error class="mt-2" :messages="$errors->get('is_active')" />
</div>

<div class="flex items-center gap-4">
    <x-primary-button>Simpan</x-primary-button>
    <a href="{{ route('admin.letter-types.index') }}" class="text-sm text-gray-600 underline hover:text-gray-900">
        Batal
    </a>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const slugPreview = document.getElementById('slug-preview');
        const nameInput = document.getElementById('name');
        const templateInput = document.getElementById('template_body');
        const templatePreview = document.getElementById('template-preview');
        const additionalFields = document.getElementById('additional-fields');
        const requiredAttachments = document.getElementById('required-attachments');
        let nextFieldIndex = {{ $nextFieldIndex }};
        let nextAttachmentIndex = {{ $nextAttachmentIndex }};

        const updateSlugPreview = () => {
            slugPreview.textContent = nameInput.value.toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-|-$/g, '');
        };

        const updateTemplatePreview = () => {
            const examples = {
                nama: 'Budi Santoso',
                nik: '1234567890123456',
                alamat: 'Jl. Contoh No. 1',
                keperluan: 'Keperluan administrasi',
                nomor_surat: '001/RT.01/RW.02/XII/2026',
                tanggal: '10 Desember 2026',
            };

            templatePreview.textContent = templateInput.value.replace(/\{\{([a-z0-9_]+)\}\}/gi, (placeholder, key) => {
                return examples[key] ?? `[${key}]`;
            });
        };

        document.getElementById('add-additional-field').addEventListener('click', () => {
            const index = nextFieldIndex++;
            const row = document.createElement('div');
            row.className = 'grid grid-cols-1 gap-3 p-3 border rounded-md sm:grid-cols-12';
            row.dataset.fieldRow = '';
            row.innerHTML = `
                <div class="sm:col-span-4">
                    <label class="text-sm text-gray-600">Label</label>
                    <input name="additional_fields[${index}][label]" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm" maxlength="100">
                </div>
                <div class="sm:col-span-3">
                    <label class="text-sm text-gray-600">Tipe</label>
                    <select name="additional_fields[${index}][type]" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm">
                        <option value="text">Teks</option><option value="textarea">Teks panjang</option><option value="number">Angka</option>
                        <option value="date">Tanggal</option><option value="email">Email</option><option value="tel">Telepon</option>
                    </select>
                </div>
                <div class="flex items-center sm:col-span-3">
                    <input type="hidden" name="additional_fields[${index}][required]" value="0">
                    <input type="checkbox" name="additional_fields[${index}][required]" value="1" class="text-brand-600 border-gray-300 rounded shadow-sm">
                    <span class="ml-2 text-sm text-gray-700">Wajib diisi</span>
                </div>
                <div class="flex items-center justify-end sm:col-span-2">
                    <button type="button" data-remove-row class="text-sm text-red-600 underline">Hapus</button>
                </div>`;
            additionalFields.appendChild(row);
        });

        document.getElementById('add-required-attachment').addEventListener('click', () => {
            const index = nextAttachmentIndex++;
            const row = document.createElement('div');
            row.className = 'flex items-center gap-3 p-3 border rounded-md';
            row.dataset.attachmentRow = '';
            row.innerHTML = `
                <input name="required_attachments[${index}][label]" placeholder="Contoh: Foto KTP"
                    class="block w-full border-gray-300 rounded-md shadow-sm" maxlength="150">
                <button type="button" data-remove-row class="text-sm text-red-600 underline">Hapus</button>`;
            requiredAttachments.appendChild(row);
        });

        document.addEventListener('click', (event) => {
            if (event.target.matches('[data-remove-row]')) {
                event.target.closest('[data-field-row], [data-attachment-row]').remove();
            }
        });

        nameInput.addEventListener('input', updateSlugPreview);
        templateInput.addEventListener('input', updateTemplatePreview);
        updateSlugPreview();
        updateTemplatePreview();
    });
</script>
