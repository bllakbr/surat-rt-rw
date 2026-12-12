<x-app-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-semibold leading-tight text-ink">
            Pengaturan RT/RW
        </h2>
    </x-slot>

    <div class="py-12">
        <x-page-container>
            <div class="rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white p-4 shadow-[var(--shadow-card)] sm:p-6">
                <div class="flex flex-col gap-2">
                    <h3 class="text-lg font-medium text-gray-900">Identitas dan tanda tangan surat</h3>
                    <p class="text-sm text-gray-600">
                        Data ini digunakan sebagai kop surat, nomor surat, dan blok tanda tangan pada PDF A4.
                    </p>
                </div>

                <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data"
                    class="grid grid-cols-1 gap-6 mt-6 md:grid-cols-2">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="rt_name" value="Nama/Nomor RT" />
                        <x-text-input id="rt_name" name="rt_name" type="text" class="block w-full mt-1"
                            :value="old('rt_name', $settings->rt_name)" required />
                        <x-input-error class="mt-2" :messages="$errors->get('rt_name')" />
                    </div>

                    <div>
                        <x-input-label for="rw_name" value="Nama/Nomor RW" />
                        <x-text-input id="rw_name" name="rw_name" type="text" class="block w-full mt-1"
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
                            <x-text-input :id="$field" :name="$field" type="text" class="block w-full mt-1"
                                :value="old($field, $settings->{$field})" required />
                            <x-input-error class="mt-2" :messages="$errors->get($field)" />
                        </div>
                    @endforeach

                    <div class="md:col-span-2">
                        <x-input-label for="secretariat_address" value="Alamat Sekretariat" />
                        <textarea id="secretariat_address" name="secretariat_address" rows="3"
                            class="block w-full mt-1 rounded-[var(--radius-input)] border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500"
                            required>{{ old('secretariat_address', $settings->secretariat_address) }}</textarea>
                        <x-input-error class="mt-2" :messages="$errors->get('secretariat_address')" />
                    </div>

                    <div>
                        <x-input-label for="postal_code" value="Kode Pos" />
                        <x-text-input id="postal_code" name="postal_code" type="text" class="block w-full mt-1"
                            :value="old('postal_code', $settings->postal_code)" required />
                        <x-input-error class="mt-2" :messages="$errors->get('postal_code')" />
                    </div>

                    <div>
                        <x-input-label for="whatsapp" value="Kontak WhatsApp" />
                        <x-text-input id="whatsapp" name="whatsapp" type="text" class="block w-full mt-1"
                            :value="old('whatsapp', $settings->whatsapp)" required />
                        <x-input-error class="mt-2" :messages="$errors->get('whatsapp')" />
                    </div>

                    <div>
                        <x-input-label for="service_hours" value="Jam Layanan" />
                        <x-text-input id="service_hours" name="service_hours" type="text" class="block w-full mt-1"
                            :value="old('service_hours', $settings->service_hours)"
                            placeholder="Contoh: Senin–Jumat, 08.00–16.00 WIB" />
                        <x-input-error class="mt-2" :messages="$errors->get('service_hours')" />
                    </div>

                    <div>
                        <x-input-label for="rt_signer_name" value="Nama Penandatangan RT" />
                        <x-text-input id="rt_signer_name" name="rt_signer_name" type="text" class="block w-full mt-1"
                            :value="old('rt_signer_name', $settings->rt_signer_name)" required />
                        <x-input-error class="mt-2" :messages="$errors->get('rt_signer_name')" />
                    </div>

                    <div>
                        <x-input-label for="rt_signer_position" value="Jabatan Penandatangan RT" />
                        <x-text-input id="rt_signer_position" name="rt_signer_position" type="text" class="block w-full mt-1"
                            :value="old('rt_signer_position', $settings->rt_signer_position)" required />
                        <x-input-error class="mt-2" :messages="$errors->get('rt_signer_position')" />
                    </div>

                    <div>
                        <x-input-label for="rw_signer_name" value="Nama Penandatangan RW (opsional)" />
                        <x-text-input id="rw_signer_name" name="rw_signer_name" type="text" class="block w-full mt-1"
                            :value="old('rw_signer_name', $settings->rw_signer_name)" />
                        <x-input-error class="mt-2" :messages="$errors->get('rw_signer_name')" />
                    </div>

                    <div>
                        <x-input-label for="rw_signer_position" value="Jabatan Penandatangan RW (opsional)" />
                        <x-text-input id="rw_signer_position" name="rw_signer_position" type="text" class="block w-full mt-1"
                            :value="old('rw_signer_position', $settings->rw_signer_position)" />
                        <x-input-error class="mt-2" :messages="$errors->get('rw_signer_position')" />
                    </div>

                    @foreach ([
                        'signature' => ['label' => 'TTD (PNG transparan)', 'current' => $settings->signature_path],
                        'stamp' => ['label' => 'Stempel (PNG transparan)', 'current' => $settings->stamp_path],
                        'logo' => ['label' => 'Logo (opsional)', 'current' => $settings->logo_path],
                    ] as $field => $upload)
                        <div>
                            <x-input-label :for="$field" :value="$upload['label']" />
                            <input id="{{ $field }}" name="{{ $field }}" type="file"
                                accept="{{ $field === 'logo' ? 'image/png,image/jpeg,image/webp' : 'image/png' }}"
                                class="mt-2 block min-h-11 w-full rounded-[var(--radius-input)] border border-[#dbe5e1] bg-[#f8fbfa] px-3 py-2 text-sm text-ink file:mr-3 file:min-h-11 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:font-semibold file:text-brand-700">
                            @if ($upload['current'])
                                <p class="mt-1 text-xs text-gray-500">File tersimpan: {{ basename($upload['current']) }}</p>
                            @endif
                            <p class="mt-1 text-xs text-gray-500">Maksimal 2 MB. Unggah file baru untuk mengganti.</p>
                            <x-input-error class="mt-2" :messages="$errors->get($field)" />
                        </div>
                    @endforeach

                    <div class="md:col-span-2">
                        <x-input-label for="letter_number_format" value="Format Penomoran Surat" />
                        <x-text-input id="letter_number_format" name="letter_number_format" type="text"
                            class="block w-full mt-1 font-mono" :value="old('letter_number_format', $settings->letter_number_format)"
                            required />
                        <p class="mt-1 text-xs text-gray-500">
                            Token: {urut:3}, {rt}, {rw}, {bulan_romawi}, {tahun}. Urutan otomatis kembali ke 1 setiap tahun.
                        </p>
                        <x-input-error class="mt-2" :messages="$errors->get('letter_number_format')" />
                    </div>

                    <div class="flex items-center gap-4 md:col-span-2">
                        <x-primary-button>Simpan Pengaturan</x-primary-button>
                    </div>
                </form>
            </div>
        </x-page-container>
    </div>
</x-app-layout>
