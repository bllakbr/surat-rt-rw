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
      x-data="{ selectedTypeId: @js(old('letter_type_id', $letterRequest?->letter_type_id)) }"
      class="space-y-6">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif
    <input id="uploaded-attachment-token"
           type="hidden"
           name="uploaded_attachment"
           value="{{ old('uploaded_attachment') }}">

    <div class="grid min-w-0 gap-5 lg:grid-cols-[minmax(0,1fr)_320px] lg:items-start">
        <div class="min-w-0 space-y-5">
            <div>
                <x-input-label for="letter_type_id" value="Jenis Surat" class="text-[14px] font-semibold" />
                <select id="letter_type_id" name="letter_type_id" required
                        x-model="selectedTypeId"
                        class="mt-1 block h-12 w-full min-w-0 rounded-xl border-[#bdcac5] text-base text-ink shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500">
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
                <x-input-label for="purpose" value="Keperluan" class="text-[14px] font-semibold" />
                <textarea id="purpose" name="purpose" rows="4" required
                          class="mt-1 block w-full rounded-xl border-[#bdcac5] text-base text-ink shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500"
                          placeholder="Contoh: untuk melamar pekerjaan di PT ...">{{ old('purpose', $letterRequest?->purpose) }}</textarea>
                <x-input-error :messages="$errors->get('purpose')" class="mt-2" />
            </div>

            <div id="additional-fields" class="space-y-4"></div>
            <div id="required-attachments" class="space-y-4"></div>

            <div>
                <x-input-label for="attachment" value="Lampiran tambahan (opsional)" class="text-[14px] font-semibold" />
                @if ($isEdit && $letterRequest->attachment)
                    <p class="mt-1 text-sm text-[#66736f]">
                        Lampiran tambahan saat ini:
                        <a href="{{ route('warga.letter-requests.attachment', $letterRequest) }}"
                           class="font-semibold text-brand-700 hover:underline">Unduh</a>.
                    </p>
                @endif
                <label id="optional-attachment-dropzone"
                       for="attachment"
                       class="mt-2 flex min-h-32 cursor-pointer flex-col items-center justify-center rounded-[var(--radius-card)] border-2 border-dashed border-[#bdcac5] bg-[#f7faf8] px-4 py-5 text-center transition hover:border-brand-500 hover:bg-brand-50">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-brand-50 text-brand-700" aria-hidden="true">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M12 12v9m0-9l-3 3m3-3l3 3"/>
                        </svg>
                    </span>
                    <span class="mt-2 text-sm font-semibold text-ink">Tarik file ke sini atau pilih file</span>
                    <span class="mt-1 text-xs text-[#66736f]">JPG, PNG, atau PDF · Maksimal 2 MB</span>
                    <span id="optional-attachment-filename" class="mt-2 hidden max-w-full break-all text-xs font-semibold text-brand-700"></span>
                    <span id="optional-attachment-remove"
                          role="button"
                          tabindex="0"
                          class="mt-2 hidden min-h-11 items-center justify-center rounded-xl px-3 text-sm font-semibold text-red-700 hover:bg-red-50">
                        Hapus file
                    </span>
                </label>
                <input id="attachment" name="attachment" type="file" accept=".jpg,.jpeg,.png,.pdf"
                       class="sr-only" />
                <p id="optional-attachment-error" class="mt-2 hidden text-sm font-semibold text-red-700" role="alert"></p>
                <x-input-error :messages="$errors->get('attachment')" class="mt-2" />
            </div>
        </div>

        @if ($letterTypes->isNotEmpty())
            <aside class="order-first min-w-0 lg:order-last lg:sticky lg:top-24" data-letter-requirements>
                <details open class="overflow-hidden rounded-[var(--radius-card)] border border-[#dbe5e1] bg-[#f7faf8] shadow-[var(--shadow-card)]">
                    <summary class="flex min-h-11 cursor-pointer items-center justify-between px-4 py-3 text-sm font-semibold text-ink">
                        Persyaratan Surat
                        <svg class="h-4 w-4 text-brand-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </summary>
                    <div class="border-t border-[#dbe5e1] px-4 py-4">
                        @foreach ($letterTypes as $type)
                            <div x-show="String(selectedTypeId) === '{{ $type->id }}'" class="space-y-4">
                                <p class="text-sm font-semibold text-ink">{{ $type->name }}</p>
                                @if (filled($type->description))
                                    <p class="text-sm leading-6 text-[#66736f]">{{ $type->description }}</p>
                                @endif
                                @if (count($type->required_attachments ?? []) > 0)
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-[#66736f]">Lampiran wajib</p>
                                        <ul class="mt-2 space-y-2">
                                            @foreach ($type->required_attachments as $attachment)
                                                <li class="flex items-start gap-2 text-sm text-ink">
                                                    <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-[#f59e0b]"></span>
                                                    <span>{{ $attachment['label'] ?? $attachment['key'] }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                                @if (count($type->additional_fields ?? []) > 0)
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-[#66736f]">Data tambahan</p>
                                        <ul class="mt-2 space-y-2">
                                            @foreach ($type->additional_fields as $field)
                                                <li class="flex items-start gap-2 text-sm text-ink">
                                                    <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-brand-500"></span>
                                                    <span>{{ $field['label'] }}{{ ! empty($field['required']) ? ' (wajib)' : '' }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                                @if (count($type->required_attachments ?? []) === 0 && count($type->additional_fields ?? []) === 0)
                                    <p class="text-sm text-[#66736f]">Tidak ada lampiran atau data tambahan khusus.</p>
                                @endif
                            </div>
                        @endforeach
                        @if (! filled(old('letter_type_id', $letterRequest?->letter_type_id)))
                            <p class="text-sm leading-6 text-[#66736f]" x-show="!selectedTypeId">Pilih jenis surat untuk melihat persyaratannya.</p>
                        @endif
                    </div>
                </details>
            </aside>
        @endif
    </div>

    <div class="flex flex-col-reverse items-stretch gap-3 sm:flex-row sm:items-center sm:justify-end">
        <p id="upload-status"
           class="hidden mr-auto text-sm text-gray-600"
           data-loading-message
           role="status"
           aria-live="polite">Pengajuan sedang diproses...</p>
        <a href="{{ $cancelUrl }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#bdcac5] px-4 text-sm font-semibold text-[#66736f] hover:bg-brand-50 hover:text-brand-700">Batal</a>
        <button id="submit-letter-request"
                type="submit"
                class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-brand-500 px-5 text-sm font-semibold text-white shadow-[var(--shadow-sm)] hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-60">
            <svg data-loading-spinner class="hidden h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
            <span data-loading-label>{{ $submitLabel }}</span>
        </button>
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
        const optionalAttachmentInput = document.getElementById('attachment');
        const optionalAttachmentDropzone = document.getElementById('optional-attachment-dropzone');
        const optionalAttachmentFilename = document.getElementById('optional-attachment-filename');
        const optionalAttachmentRemove = document.getElementById('optional-attachment-remove');
        const optionalAttachmentError = document.getElementById('optional-attachment-error');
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
                control.className = control instanceof HTMLTextAreaElement
                    ? 'mt-1 block w-full min-w-0 rounded-xl border-[#bdcac5] text-base text-ink shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500'
                    : 'mt-1 block h-12 w-full min-w-0 rounded-xl border-[#bdcac5] text-base text-ink shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500';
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
                wrapper.className = 'space-y-2 rounded-xl border border-[#dbe5e1] bg-[#f7faf8] p-4';
                label.className = 'block text-[14px] font-semibold text-ink';
                fileInput.className = 'mt-2 block w-full min-w-0 rounded-xl border-[#bdcac5] text-sm text-ink file:mr-3 file:min-h-11 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:font-semibold file:text-brand-700';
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
                    link.className = 'inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-semibold text-brand-700 hover:bg-brand-50';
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

        const formatFileSize = (bytes) => {
            if (bytes < 1024) {
                return `${bytes} B`;
            }
            if (bytes < 1024 * 1024) {
                return `${(bytes / 1024).toFixed(1)} KB`;
            }
            return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
        };

        const clearOptionalAttachment = () => {
            if (optionalAttachmentInput instanceof HTMLInputElement) {
                optionalAttachmentInput.value = '';
            }
            optionalAttachmentToken.value = '';
            optionalAttachmentFilename?.classList.add('hidden');
            if (optionalAttachmentFilename) {
                optionalAttachmentFilename.textContent = '';
            }
            optionalAttachmentRemove?.classList.remove('flex');
            optionalAttachmentRemove?.classList.add('hidden');
            optionalAttachmentError?.classList.add('hidden');
            if (optionalAttachmentError) {
                optionalAttachmentError.textContent = '';
            }
            optionalAttachmentDropzone?.classList.remove('border-red-500', 'bg-red-50');
        };

        const setOptionalAttachmentFile = (file) => {
            const allowedTypes = ['image/jpeg', 'image/png', 'application/pdf'];
            const allowedExtensions = /\.(jpg|jpeg|png|pdf)$/i;
            let errorMessage = '';

            if (!allowedTypes.includes(file.type) || !allowedExtensions.test(file.name)) {
                errorMessage = 'File harus berformat JPG, PNG, atau PDF.';
            } else if (file.size > 2 * 1024 * 1024) {
                errorMessage = 'Ukuran file maksimal 2 MB.';
            }

            if (errorMessage) {
                clearOptionalAttachment();
                optionalAttachmentError.textContent = errorMessage;
                optionalAttachmentError.classList.remove('hidden');
                optionalAttachmentDropzone?.classList.add('border-red-500', 'bg-red-50');
                return;
            }

            optionalAttachmentError?.classList.add('hidden');
            if (optionalAttachmentError) {
                optionalAttachmentError.textContent = '';
            }
            optionalAttachmentDropzone?.classList.remove('border-red-500', 'bg-red-50');
            optionalAttachmentFilename.textContent = `${file.name} · ${formatFileSize(file.size)}`;
            optionalAttachmentFilename.classList.remove('hidden');
            optionalAttachmentRemove.classList.remove('hidden');
            optionalAttachmentRemove.classList.add('flex');
        };

        optionalAttachmentInput?.addEventListener('change', () => {
            const file = optionalAttachmentInput.files?.[0];
            if (file) {
                setOptionalAttachmentFile(file);
            } else {
                clearOptionalAttachment();
            }
        });

        optionalAttachmentRemove?.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            clearOptionalAttachment();
        });

        optionalAttachmentRemove?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                clearOptionalAttachment();
            }
        });

        if (optionalAttachmentDropzone instanceof HTMLElement) {
            ['dragenter', 'dragover'].forEach((eventName) => {
                optionalAttachmentDropzone.addEventListener(eventName, (event) => {
                    event.preventDefault();
                    optionalAttachmentDropzone.classList.add('border-brand-500', 'bg-brand-50');
                });
            });
            ['dragleave', 'drop'].forEach((eventName) => {
                optionalAttachmentDropzone.addEventListener(eventName, (event) => {
                    event.preventDefault();
                    optionalAttachmentDropzone.classList.remove('border-brand-500');
                });
            });
            optionalAttachmentDropzone.addEventListener('drop', (event) => {
                const file = event.dataTransfer?.files?.[0];
                if (!file || !(optionalAttachmentInput instanceof HTMLInputElement)) {
                    return;
                }
                const transfer = new DataTransfer();
                transfer.items.add(file);
                optionalAttachmentInput.files = transfer.files;
                optionalAttachmentInput.dispatchEvent(new Event('change', { bubbles: true }));
            });
        }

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

                        const tokenName = `uploaded_attachments[${key}]`;
                        form.querySelectorAll('input[type="hidden"]').forEach((tokenInput) => {
                            if (tokenInput.name === tokenName) {
                                tokenInput.remove();
                            }
                        });

                        const tokenInput = document.createElement('input');
                        tokenInput.type = 'hidden';
                        tokenInput.name = tokenName;
                        tokenInput.value = results[index];
                        form.appendChild(tokenInput);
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
