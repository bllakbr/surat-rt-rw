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
      data-direct-upload-form
      data-loading-feedback
      data-upload-url="{{ route('warga.letter-requests.upload-url') }}"
      @if ($isEdit) data-letter-request-id="{{ $letterRequest->id }}" @endif
      class="space-y-6">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif
    <input id="uploaded-attachment-token"
           type="hidden"
           name="uploaded_attachment"
           value="{{ old('uploaded_attachment') }}">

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
        <p id="upload-status"
           class="hidden mr-auto text-sm text-gray-600"
           data-loading-message
           role="status"
           aria-live="polite">Pengajuan sedang diproses...</p>
        <a href="{{ $cancelUrl }}" class="text-sm text-gray-600 hover:underline">Batal</a>
        <x-primary-button id="submit-letter-request">{{ $submitLabel }}</x-primary-button>
    </div>
</form>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const letterTypes = {{ \Illuminate\Support\Js::from($letterTypeFormData) }};
        const oldAdditionalData = {{ \Illuminate\Support\Js::from(old('additional_data', $letterRequest?->additional_data ?? [])) }};
        const oldUploadedAttachments = {{ \Illuminate\Support\Js::from(old('uploaded_attachments', [])) }};
        const validationMessages = {{ \Illuminate\Support\Js::from($errors->getMessages()) }};
        const form = document.querySelector('[data-direct-upload-form]');
        const typeSelect = document.getElementById('letter_type_id');
        const additionalFields = document.getElementById('additional-fields');
        const requiredAttachments = document.getElementById('required-attachments');
        const optionalAttachmentToken = document.getElementById('uploaded-attachment-token');
        const submitButton = document.getElementById('submit-letter-request');
        const uploadStatus = document.getElementById('upload-status');
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        let uploadedAttachments = { ...oldUploadedAttachments };
        let selectedTypeId = typeSelect.value;
        let submitting = false;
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
                const uploadedToken = uploadedAttachments[attachment.key] ?? '';
                const validationKey = `attachments.${attachment.key}`;

                wrapper.className = 'space-y-1';
                label.className = 'block text-sm font-medium text-gray-700';
                label.htmlFor = `required-attachment-${attachment.key}`;
                label.textContent = `${attachment.label}${isExisting ? ' (sudah dilampirkan)' : ' (wajib)'}`;
                fileInput.id = label.htmlFor;
                fileInput.name = `attachments[${attachment.key}]`;
                fileInput.dataset.attachmentKey = attachment.key;
                fileInput.type = 'file';
                fileInput.accept = '.jpg,.jpeg,.png,.pdf';
                fileInput.required = !isExisting && !uploadedToken;
                fileInput.className = 'block w-full mt-1 text-sm text-gray-700 border border-gray-300 rounded-md cursor-pointer';
                wrapper.append(label, fileInput);

                if (uploadedToken) {
                    const tokenInput = document.createElement('input');
                    tokenInput.type = 'hidden';
                    tokenInput.name = `uploaded_attachments[${attachment.key}]`;
                    tokenInput.value = uploadedToken;
                    wrapper.appendChild(tokenInput);
                }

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

        typeSelect.addEventListener('change', () => {
            if (selectedTypeId !== typeSelect.value) {
                uploadedAttachments = {};
                selectedTypeId = typeSelect.value;
            }

            renderFields();
        });

        const showUploadStatus = (message, isError = false) => {
            uploadStatus.textContent = message;
            uploadStatus.classList.remove('hidden', 'text-red-600', 'text-gray-600');
            uploadStatus.classList.add(isError ? 'text-red-600' : 'text-gray-600');
        };

        const compressImage = async (file) => {
            if (!['image/jpeg', 'image/png'].includes(file.type)) {
                return file;
            }

            const imageUrl = URL.createObjectURL(file);

            try {
                const image = new Image();
                image.src = imageUrl;
                await image.decode();

                let scale = Math.min(1, 1920 / Math.max(image.width, image.height));
                const outputType = file.type === 'image/png' ? 'image/png' : 'image/jpeg';
                let blob;

                for (let attempt = 0; attempt < 4; attempt++) {
                    const canvas = document.createElement('canvas');
                    canvas.width = Math.max(1, Math.round(image.width * scale));
                    canvas.height = Math.max(1, Math.round(image.height * scale));

                    const context = canvas.getContext('2d');
                    if (!context) {
                        throw new Error('Browser tidak dapat memproses gambar.');
                    }

                    if (outputType === 'image/jpeg') {
                        context.fillStyle = '#fff';
                        context.fillRect(0, 0, canvas.width, canvas.height);
                    }

                    context.drawImage(image, 0, 0, canvas.width, canvas.height);
                    blob = await new Promise((resolve) => canvas.toBlob(
                        resolve,
                        outputType,
                        outputType === 'image/jpeg' ? 0.82 : undefined,
                    ));

                    if (!blob) {
                        throw new Error('Gambar tidak dapat dikompres.');
                    }

                    if (blob.size <= 2 * 1024 * 1024) {
                        break;
                    }

                    scale *= 0.75;
                }

                if (blob.size > 2 * 1024 * 1024) {
                    throw new Error(`${file.name}: ukuran gambar tetap melebihi 2 MB setelah dikompres.`);
                }

                return new File(
                    [blob],
                    file.name.replace(/\.[^.]+$/, outputType === 'image/png' ? '.png' : '.jpg'),
                    { type: outputType, lastModified: file.lastModified },
                );
            } finally {
                URL.revokeObjectURL(imageUrl);
            }
        };

        const uploadFile = async (file, attachmentKey) => {
            const compressedFile = await compressImage(file);

            if (compressedFile.size > 2 * 1024 * 1024) {
                throw new Error(`${compressedFile.name}: ukuran file maksimal 2 MB.`);
            }

            const response = await fetch(form.dataset.uploadUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    letter_type_id: typeSelect.value,
                    letter_request_id: form.dataset.letterRequestId ?? null,
                    attachment_key: attachmentKey,
                    mime_type: compressedFile.type,
                    byte_size: compressedFile.size,
                }),
            });
            const signedUpload = await response.json();

            if (!response.ok) {
                const message = Object.values(signedUpload.errors ?? {}).flat()[0];
                throw new Error(message ?? 'Gagal menyiapkan unggahan. Silakan coba lagi.');
            }

            const uploadResponse = await fetch(signedUpload.url, {
                method: 'PUT',
                headers: signedUpload.headers,
                body: compressedFile,
            });

            if (!uploadResponse.ok) {
                throw new Error(`Gagal mengunggah ${compressedFile.name} ke penyimpanan.`);
            }

            return signedUpload.token;
        };

        form.addEventListener('submit', async (event) => {
            if (submitting) {
                event.preventDefault();
                return;
            }

            const fileInputs = [...form.querySelectorAll('input[type="file"]')];
            const selectedFiles = fileInputs
                .filter((input) => input.files?.[0])
                .map((input) => ({
                    input,
                    file: input.files[0],
                    key: input.dataset.attachmentKey ?? 'attachment',
                }));

            if (selectedFiles.length === 0) {
                return;
            }

            event.preventDefault();
            submitting = true;
            submitButton.disabled = true;
            submitButton.textContent = 'Mengompres dan mengunggah...';
            showUploadStatus('Lampiran sedang dikompres dan diunggah langsung ke penyimpanan.');

            try {
                const results = await Promise.all(
                    selectedFiles.map(({ file, key }) => uploadFile(file, key)),
                );

                selectedFiles.forEach(({ input, key }, index) => {
                    if (key === 'attachment') {
                        optionalAttachmentToken.value = results[index];
                    } else {
                        uploadedAttachments[key] = results[index];
                    }

                    input.disabled = true;
                    input.required = false;
                });

                form.dataset.directUploadsReady = 'true';
                form.submit();
            } catch (error) {
                submitting = false;
                form.removeAttribute('aria-busy');
                submitButton.disabled = false;
                submitButton.textContent = @js($submitLabel);
                showUploadStatus(error.message, true);
            }
        });

        renderFields();
    });
</script>
