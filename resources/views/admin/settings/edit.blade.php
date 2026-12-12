<x-app-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-semibold leading-tight text-ink">
            Pengaturan RT/RW
        </h2>
    </x-slot>

    @php
        $letterFormat = (string) old('letter_number_format', $settings->letter_number_format ?? '');
        $previewValues = [
            'rt' => filled($settings->rt_name) ? (string) $settings->rt_name : '01',
            'rw' => filled($settings->rw_name) ? (string) $settings->rw_name : '01',
            'bulan_romawi' => [
                1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
                7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
            ][now()->month],
            'tahun' => (string) now()->year,
        ];
        $unknownLetterTokens = [];
        $letterNumberPreview = preg_replace_callback(
            '/\{([^{}]+)\}/',
            function (array $matches) use ($previewValues, &$unknownLetterTokens): string {
                $token = $matches[1];

                if ($token === 'urut') {
                    return '001';
                }

                if (preg_match('/^urut:([1-9][0-9]?)$/', $token, $sequenceMatch) === 1) {
                    return str_pad('1', (int) $sequenceMatch[1], '0', STR_PAD_LEFT);
                }

                if (array_key_exists($token, $previewValues)) {
                    return $previewValues[$token];
                }

                $unknownLetterTokens[] = $matches[0];

                return $matches[0];
            },
            $letterFormat,
        ) ?? $letterFormat;
        $unknownLetterTokens = array_values(array_unique($unknownLetterTokens));
    @endphp

    <div class="py-8">
        <x-page-container>
            <div class="rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-4 shadow-[var(--shadow-card)] sm:p-6">
                <div class="flex flex-col gap-2">
                    <p class="text-sm text-gray-600">
                        Atur identitas, layanan, aset surat, dan format penomoran yang digunakan pada surat resmi.
                    </p>
                </div>

                <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data"
                    class="mt-6 space-y-6">
                    @csrf
                    @method('PUT')

                    <section aria-labelledby="identity-heading" class="rounded-[var(--radius-card)] border border-[#dbe5e1] p-4 sm:p-5">
                        <div class="mb-5">
                            <h3 id="identity-heading" class="text-lg font-semibold text-ink">Identitas RT/RW</h3>
                            <p class="mt-1 text-sm text-gray-600">Informasi wilayah dan alamat sekretariat pada kop surat.</p>
                        </div>
                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div>
                                <x-input-label for="rt_name" value="Nama/Nomor RT" />
                                <x-text-input id="rt_name" name="rt_name" type="text" class="mt-1 block w-full"
                                    :value="old('rt_name', $settings->rt_name)" required />
                                <x-input-error class="mt-2" :messages="$errors->get('rt_name')" />
                            </div>
                            <div>
                                <x-input-label for="rw_name" value="Nama/Nomor RW" />
                                <x-text-input id="rw_name" name="rw_name" type="text" class="mt-1 block w-full"
                                    :value="old('rw_name', $settings->rw_name)" required />
                                <x-input-error class="mt-2" :messages="$errors->get('rw_name')" />
                            </div>

                            @foreach ([
                                'kelurahan' => 'Kelurahan/Desa',
                                'kecamatan' => 'Kecamatan',
                                'kota' => 'Kota/Kabupaten',
                                'provinsi' => 'Provinsi',
                            ] as $field => $label)
                                <div>
                                    <x-input-label :for="$field" :value="$label" />
                                    <x-text-input :id="$field" :name="$field" type="text" class="mt-1 block w-full"
                                        :value="old($field, $settings->{$field})" required />
                                    <x-input-error class="mt-2" :messages="$errors->get($field)" />
                                </div>
                            @endforeach

                            <div class="md:col-span-2">
                                <x-input-label for="secretariat_address" value="Alamat Sekretariat" />
                                <textarea id="secretariat_address" name="secretariat_address" rows="3"
                                    class="mt-1 block w-full rounded-[var(--radius-input)] border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500"
                                    required>{{ old('secretariat_address', $settings->secretariat_address) }}</textarea>
                                <x-input-error class="mt-2" :messages="$errors->get('secretariat_address')" />
                            </div>

                            <div>
                                <x-input-label for="postal_code" value="Kode Pos" />
                                <x-text-input id="postal_code" name="postal_code" type="text" class="mt-1 block w-full"
                                    :value="old('postal_code', $settings->postal_code)" required />
                                <x-input-error class="mt-2" :messages="$errors->get('postal_code')" />
                            </div>
                        </div>
                    </section>

                    <section aria-labelledby="service-heading" class="rounded-[var(--radius-card)] border border-[#dbe5e1] p-4 sm:p-5">
                        <div class="mb-5">
                            <h3 id="service-heading" class="text-lg font-semibold text-ink">Layanan</h3>
                            <p class="mt-1 text-sm text-gray-600">Kontak dan waktu layanan sekretariat RT/RW.</p>
                        </div>
                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div>
                                <x-input-label for="whatsapp" value="Kontak WhatsApp" />
                                <x-text-input id="whatsapp" name="whatsapp" type="text" class="mt-1 block w-full"
                                    :value="old('whatsapp', $settings->whatsapp)" required />
                                <x-input-error class="mt-2" :messages="$errors->get('whatsapp')" />
                            </div>
                            <div>
                                <x-input-label for="service_hours" value="Jam Layanan" />
                                <x-text-input id="service_hours" name="service_hours" type="text" class="mt-1 block w-full"
                                    :value="old('service_hours', $settings->service_hours)"
                                    placeholder="Contoh: Senin–Jumat, 08.00–16.00 WIB" />
                                <x-input-error class="mt-2" :messages="$errors->get('service_hours')" />
                            </div>
                        </div>
                    </section>

                    <section aria-labelledby="signer-heading" class="rounded-[var(--radius-card)] border border-[#dbe5e1] p-4 sm:p-5">
                        <div class="mb-5">
                            <h3 id="signer-heading" class="text-lg font-semibold text-ink">Penandatangan</h3>
                            <p class="mt-1 text-sm text-gray-600">Nama dan jabatan pengurus yang tampil di bagian tanda tangan surat.</p>
                        </div>
                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div>
                                <x-input-label for="rt_signer_name" value="Nama Penandatangan RT" />
                                <x-text-input id="rt_signer_name" name="rt_signer_name" type="text" class="mt-1 block w-full"
                                    :value="old('rt_signer_name', $settings->rt_signer_name)" required />
                                <x-input-error class="mt-2" :messages="$errors->get('rt_signer_name')" />
                            </div>
                            <div>
                                <x-input-label for="rt_signer_position" value="Jabatan Penandatangan RT" />
                                <x-text-input id="rt_signer_position" name="rt_signer_position" type="text" class="mt-1 block w-full"
                                    :value="old('rt_signer_position', $settings->rt_signer_position)" required />
                                <x-input-error class="mt-2" :messages="$errors->get('rt_signer_position')" />
                            </div>
                            <div>
                                <x-input-label for="rw_signer_name" value="Nama Penandatangan RW (opsional)" />
                                <x-text-input id="rw_signer_name" name="rw_signer_name" type="text" class="mt-1 block w-full"
                                    :value="old('rw_signer_name', $settings->rw_signer_name)" />
                                <x-input-error class="mt-2" :messages="$errors->get('rw_signer_name')" />
                            </div>
                            <div>
                                <x-input-label for="rw_signer_position" value="Jabatan Penandatangan RW (opsional)" />
                                <x-text-input id="rw_signer_position" name="rw_signer_position" type="text" class="mt-1 block w-full"
                                    :value="old('rw_signer_position', $settings->rw_signer_position)" />
                                <x-input-error class="mt-2" :messages="$errors->get('rw_signer_position')" />
                            </div>
                        </div>
                    </section>

                    <section aria-labelledby="assets-heading" class="rounded-[var(--radius-card)] border border-[#dbe5e1] p-4 sm:p-5">
                        <div class="mb-5">
                            <h3 id="assets-heading" class="text-lg font-semibold text-ink">Aset Surat</h3>
                            <p class="mt-1 text-sm text-gray-600">Unggah aset baru untuk mengganti file yang tersimpan. Semua file maksimal 2 MB.</p>
                        </div>
                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            @foreach ([
                                'signature' => [
                                    'label' => 'Tanda tangan RT (TTD)',
                                    'types' => 'PNG',
                                    'accept' => 'image/png',
                                    'current' => $settings->signature_path,
                                ],
                                'stamp' => [
                                    'label' => 'Stempel',
                                    'types' => 'PNG',
                                    'accept' => 'image/png',
                                    'current' => $settings->stamp_path,
                                ],
                                'logo' => [
                                    'label' => 'Logo (opsional)',
                                    'types' => 'PNG, JPG, atau WebP',
                                    'accept' => 'image/png,image/jpeg,image/webp',
                                    'current' => $settings->logo_path,
                                ],
                            ] as $field => $upload)
                                <div>
                                    <x-input-label :for="$field" :value="$upload['label']" />
                                    <input id="{{ $field }}" name="{{ $field }}" type="file"
                                        accept="{{ $upload['accept'] }}" aria-describedby="{{ $field }}-help"
                                        class="sr-only">
                                    <label for="{{ $field }}"
                                        class="mt-2 flex min-h-32 cursor-pointer flex-col items-center justify-center gap-2 rounded-[var(--radius-card)] border-2 border-dashed border-[#bdcac5] bg-[#f7faf8] px-4 py-5 text-center transition hover:border-brand-500 hover:bg-brand-50 focus-within:border-brand-500 focus-within:ring-2 focus-within:ring-brand-500">
                                        <span class="text-sm font-semibold text-ink">Tarik file ke sini atau pilih file</span>
                                        <span id="{{ $field }}-filename" class="max-w-full break-all text-xs text-gray-600">Belum ada file dipilih</span>
                                        <span class="inline-flex min-h-11 items-center rounded-[var(--radius-btn)] bg-brand-50 px-4 text-sm font-semibold text-brand-700">
                                            Pilih file
                                        </span>
                                    </label>
                                    <button id="{{ $field }}-clear" type="button"
                                        class="mt-2 hidden min-h-11 items-center rounded-[var(--radius-btn)] px-3 text-sm font-semibold text-red-700 hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500"
                                        aria-label="Hapus pilihan file {{ strtolower($upload['label']) }}">
                                        Hapus pilihan
                                    </button>
                                    <p id="{{ $field }}-help" class="mt-2 text-xs text-gray-600">
                                        Tipe file: {{ $upload['types'] }}. Maksimal 2 MB.
                                    </p>
                                    @if ($upload['current'])
                                        <p class="mt-1 break-all text-xs text-gray-600">
                                            File saat ini tersimpan: {{ basename($upload['current']) }}
                                        </p>
                                    @endif
                                    <x-input-error class="mt-2" :messages="$errors->get($field)" />
                                </div>
                            @endforeach
                        </div>
                    </section>

                    <section aria-labelledby="numbering-heading" class="rounded-[var(--radius-card)] border border-[#dbe5e1] p-4 sm:p-5">
                        <div class="mb-5">
                            <h3 id="numbering-heading" class="text-lg font-semibold text-ink">Penomoran</h3>
                            <p class="mt-1 text-sm text-gray-600">Susun pola nomor surat. Contoh pratinjau memakai urutan 001 tanpa menaikkan counter.</p>
                        </div>
                        <div>
                            <x-input-label for="letter_number_format" value="Format Penomoran Surat" />
                            <x-text-input id="letter_number_format" name="letter_number_format" type="text"
                                class="mt-1 block w-full font-mono"
                                :value="$letterFormat" required
                                data-preview-rt="{{ $previewValues['rt'] }}"
                                data-preview-rw="{{ $previewValues['rw'] }}"
                                data-preview-month="{{ now()->month }}"
                                data-preview-year="{{ $previewValues['tahun'] }}" />
                            <p class="mt-2 text-xs text-gray-600">
                                Token yang didukung: {urut}, {urut:3}, {rt}, {rw}, {bulan_romawi}, {tahun}. Urutan otomatis kembali ke 1 setiap tahun.
                            </p>
                            <x-input-error class="mt-2" :messages="$errors->get('letter_number_format')" />
                            <div class="mt-4 rounded-[var(--radius-input)] border border-[#dbe5e1] bg-[#f7faf8] p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-gray-600">Pratinjau nomor contoh</p>
                                <p id="letter-number-preview"
                                    class="mt-2 break-all font-mono text-sm font-semibold {{ $unknownLetterTokens !== [] ? 'text-red-700' : 'text-ink' }}"
                                    aria-live="polite">{{ $letterFormat === '' ? 'Format belum diisi' : $letterNumberPreview }}</p>
                                <p id="letter-number-preview-error"
                                    class="mt-2 text-sm font-semibold text-red-700 {{ $unknownLetterTokens === [] ? 'hidden' : '' }}"
                                    role="status">{{ $unknownLetterTokens === [] ? '' : 'Token tidak dikenal: '.implode(', ', $unknownLetterTokens) }}</p>
                            </div>
                        </div>
                    </section>

                    <div class="sticky bottom-0 z-10 -mx-4 border-t border-[#dbe5e1] bg-white/95 px-4 py-3 backdrop-blur sm:static sm:mx-0 sm:border-0 sm:bg-transparent sm:p-0">
                        <button type="submit"
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-[var(--radius-btn)] bg-brand-700 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 sm:w-auto">
                            Simpan Pengaturan
                        </button>
                    </div>
                </form>
            </div>
        </x-page-container>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            ['signature', 'stamp', 'logo'].forEach((fieldId) => {
                const input = document.getElementById(fieldId);
                const filename = document.getElementById(`${fieldId}-filename`);
                const clearButton = document.getElementById(`${fieldId}-clear`);

                if (!(input instanceof HTMLInputElement) || !(filename instanceof HTMLElement) || !(clearButton instanceof HTMLButtonElement)) {
                    return;
                }

                const updateFilename = () => {
                    const selectedFile = input.files?.[0];
                    filename.textContent = selectedFile?.name ?? 'Belum ada file dipilih';
                    clearButton.classList.toggle('hidden', !selectedFile);
                };

                input.addEventListener('change', updateFilename);
                clearButton.addEventListener('click', () => {
                    input.value = '';
                    updateFilename();
                    input.focus();
                });
            });

            const formatInput = document.getElementById('letter_number_format');
            const preview = document.getElementById('letter-number-preview');
            const previewError = document.getElementById('letter-number-preview-error');

            if (!(formatInput instanceof HTMLInputElement) || !(preview instanceof HTMLElement) || !(previewError instanceof HTMLElement)) {
                return;
            }

            const romanMonths = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
            const previewValues = {
                rt: formatInput.dataset.previewRt ?? '01',
                rw: formatInput.dataset.previewRw ?? '01',
                bulan_romawi: romanMonths[Number(formatInput.dataset.previewMonth)] ?? 'I',
                tahun: formatInput.dataset.previewYear ?? '',
            };

            const updateNumberPreview = () => {
                const format = formatInput.value;

                if (format.trim() === '') {
                    preview.textContent = 'Format belum diisi';
                    preview.classList.remove('text-red-700');
                    previewError.textContent = '';
                    previewError.classList.add('hidden');

                    return;
                }

                const unknownTokens = [];
                preview.textContent = format.replace(/\{([^{}]+)\}/g, (originalToken, tokenName) => {
                    if (tokenName === 'urut') {
                        return '001';
                    }

                    const sequenceToken = /^urut:([1-9][0-9]?)$/.exec(tokenName);

                    if (sequenceToken !== null) {
                        return '1'.padStart(Number(sequenceToken[1]), '0');
                    }

                    if (Object.prototype.hasOwnProperty.call(previewValues, tokenName)) {
                        return previewValues[tokenName];
                    }

                    unknownTokens.push(originalToken);

                    return originalToken;
                });

                preview.classList.toggle('text-red-700', unknownTokens.length > 0);
                previewError.textContent = unknownTokens.length > 0
                    ? `Token tidak dikenal: ${[...new Set(unknownTokens)].join(', ')}`
                    : '';
                previewError.classList.toggle('hidden', unknownTokens.length === 0);
            };

            formatInput.addEventListener('input', updateNumberPreview);
        });
    </script>
</x-app-layout>
