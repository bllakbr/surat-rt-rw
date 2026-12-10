@php
    $letterRequest = $letterRequest ?? null;
    $isEdit = $letterRequest !== null;
    $letterTypeFormData = $letterTypes->mapWithKeys(fn ($type) => [
        $type->id => [
            'fields' => $type->additional_fields ?? [],
            'requiredAttachments' => $type->required_attachments ?? [],
            'existingAttachments' => $letterRequest?->letter_type_id === $type->id
                ? array_fill_keys(array_keys($letterRequest->attachments ?? []), true)
                : [],
        ],
    ]);
@endphp

<form method="POST"
      action="{{ $action }}"
      enctype="multipart/form-data"
      class="space-y-6">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div>
        <x-input-label for="letter_type_id" value="Jenis Surat" />
        <select id="letter_type_id" name="letter_type_id" required
                class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">-- Pilih jenis surat --</option>
            @foreach ($letterTypes as $type)
                <option value="{{ $type->id }}"
                    @selected(old('letter_type_id', $letterRequest?->letter_type_id) == $type->id)>
                    {{ $type->name }}{{ $type->is_active ? '' : ' (nonaktif; pengajuan ini)' }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('letter_type_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="purpose" value="Keperluan" />
        <textarea id="purpose" name="purpose" rows="4" required
                  class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                  placeholder="Contoh: untuk melamar pekerjaan di PT ...">{{ old('purpose', $letterRequest?->purpose) }}</textarea>
        <x-input-error :messages="$errors->get('purpose')" class="mt-2" />
    </div>

    <div id="additional-fields" class="space-y-4"></div>
    <div id="required-attachments" class="space-y-4"></div>

    <div>
        <x-input-label for="attachment" value="Lampiran tambahan (opsional)" />
        @if ($isEdit && $letterRequest->attachment)
            <p class="mt-1 text-sm text-gray-600">
                Lampiran tambahan saat ini:
                <a href="{{ route('warga.letter-requests.attachment', $letterRequest) }}"
                   class="text-indigo-600 hover:underline">Unduh</a>.
            </p>
        @endif
        <input id="attachment" name="attachment" type="file" accept=".jpg,.jpeg,.png,.pdf"
               class="block w-full mt-1 text-sm text-gray-700 border border-gray-300 rounded-md cursor-pointer" />
        <p class="mt-1 text-xs text-gray-500">Format JPG, PNG, atau PDF. Maksimal 2 MB.</p>
        <x-input-error :messages="$errors->get('attachment')" class="mt-2" />
    </div>

    <div class="flex items-center justify-end gap-4">
        <a href="{{ $cancelUrl }}" class="text-sm text-gray-600 hover:underline">Batal</a>
        <x-primary-button>{{ $submitLabel }}</x-primary-button>
    </div>
</form>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const letterTypes = {{ \Illuminate\Support\Js::from($letterTypeFormData) }};
        const oldAdditionalData = {{ \Illuminate\Support\Js::from(old('additional_data', $letterRequest?->additional_data ?? [])) }};
        const validationMessages = {{ \Illuminate\Support\Js::from($errors->getMessages()) }};
        const typeSelect = document.getElementById('letter_type_id');
        const additionalFields = document.getElementById('additional-fields');
        const requiredAttachments = document.getElementById('required-attachments');
        const attachmentDownloadUrl = @if ($isEdit)
            {{ \Illuminate\Support\Js::from(route('warga.letter-requests.attachment', [
                'letterRequest' => $letterRequest,
                'attachmentKey' => '__ATTACHMENT_KEY__',
            ])) }}
        @else
            null
        @endif;

        const appendValidationMessage = (parent, messages) => {
            if (!messages || messages.length === 0) {
                return;
            }

            const error = document.createElement('p');
            error.className = 'mt-2 text-sm text-red-600';
            error.textContent = messages[0];
            parent.appendChild(error);
        };

        const renderFields = () => {
            additionalFields.replaceChildren();
            requiredAttachments.replaceChildren();
            const selectedType = letterTypes[typeSelect.value];

            if (!selectedType) {
                return;
            }

            selectedType.fields.forEach((field) => {
                const wrapper = document.createElement('div');
                const label = document.createElement('label');
                const control = field.type === 'textarea'
                    ? document.createElement('textarea')
                    : document.createElement('input');
                const fieldName = `additional_data[${field.key}]`;
                const validationKey = `additional_data.${field.key}`;

                wrapper.className = 'space-y-1';
                label.className = 'block text-sm font-medium text-gray-700';
                label.htmlFor = `additional-data-${field.key}`;
                label.textContent = `${field.label}${field.required ? ' (wajib)' : ''}`;
                control.id = label.htmlFor;
                control.name = fieldName;
                control.className = 'block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
                control.value = oldAdditionalData[field.key] ?? '';
                control.required = Boolean(field.required);

                if (control instanceof HTMLInputElement) {
                    control.type = ['text', 'number', 'date', 'email', 'tel'].includes(field.type)
                        ? field.type
                        : 'text';
                } else {
                    control.rows = 3;
                }

                wrapper.append(label, control);
                appendValidationMessage(wrapper, validationMessages[validationKey]);
                additionalFields.appendChild(wrapper);
            });

            selectedType.requiredAttachments.forEach((attachment) => {
                const wrapper = document.createElement('div');
                const label = document.createElement('label');
                const fileInput = document.createElement('input');
                const isExisting = Boolean(selectedType.existingAttachments[attachment.key]);
                const validationKey = `attachments.${attachment.key}`;

                wrapper.className = 'space-y-1';
                label.className = 'block text-sm font-medium text-gray-700';
                label.htmlFor = `required-attachment-${attachment.key}`;
                label.textContent = `${attachment.label}${isExisting ? ' (sudah dilampirkan)' : ' (wajib)'}`;
                fileInput.id = label.htmlFor;
                fileInput.name = `attachments[${attachment.key}]`;
                fileInput.type = 'file';
                fileInput.accept = '.jpg,.jpeg,.png,.pdf';
                fileInput.required = !isExisting;
                fileInput.className = 'block w-full mt-1 text-sm text-gray-700 border border-gray-300 rounded-md cursor-pointer';
                wrapper.append(label, fileInput);

                if (isExisting && attachmentDownloadUrl) {
                    const link = document.createElement('a');
                    link.href = attachmentDownloadUrl.replace('__ATTACHMENT_KEY__', encodeURIComponent(attachment.key));
                    link.className = 'text-sm text-indigo-600 hover:underline';
                    link.textContent = 'Unduh lampiran saat ini';
                    wrapper.appendChild(link);
                }

                appendValidationMessage(wrapper, validationMessages[validationKey]);
                requiredAttachments.appendChild(wrapper);
            });
        };

        typeSelect.addEventListener('change', renderFields);
        renderFields();
    });
</script>
