<x-app-layout>
    <x-slot name="title">Detail Pengajuan</x-slot>

    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            Detail Pengajuan
        </h2>
    </x-slot>

    <div class="py-8">
        <x-page-container class="space-y-6">
            {{-- Data pemohon --}}
            <div class="p-6 bg-white shadow-sm sm:rounded-lg">
                <h3 class="mb-4 text-sm font-semibold text-gray-500 uppercase">Data Pemohon</h3>
                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-gray-500">Nama</dt>
                        <dd class="font-medium text-gray-900">{{ $letterRequest->user->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">NIK</dt>
                        <dd class="text-gray-900">{{ $letterRequest->user->nik }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">No HP</dt>
                        <dd class="text-gray-900">{{ $letterRequest->user->no_hp }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">RT / RW</dt>
                        <dd class="text-gray-900">{{ $letterRequest->user->rt }} / {{ $letterRequest->user->rw }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-gray-500">Alamat</dt>
                        <dd class="text-gray-900 whitespace-pre-line">{{ $letterRequest->user->alamat }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Data pengajuan --}}
            <div class="p-6 bg-white shadow-sm sm:rounded-lg">
                <h3 class="mb-4 text-sm font-semibold text-gray-500 uppercase">Data Pengajuan</h3>
                <dl class="space-y-4 text-sm">
                    <div>
                        <dt class="text-gray-500">Jenis Surat</dt>
                        <dd class="font-medium text-gray-900">{{ $letterRequest->letterType->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Status</dt>
                        <dd><x-status-badge :status="$letterRequest->status" /></dd>
                    </div>
                    @if ($letterRequest->letter_number)
                        <div>
                            <dt class="text-gray-500">Nomor Surat</dt>
                            <dd class="font-mono font-medium text-gray-900">{{ $letterRequest->letter_number }}</dd>
                        </div>
                    @endif
                    @if ($letterRequest->approved_at)
                        <div>
                            <dt class="text-gray-500">Tanggal Disetujui</dt>
                            <dd class="text-gray-900">{{ $letterRequest->approved_at->locale('id')->translatedFormat('j M Y, H:i') }} WIB</dd>
                        </div>
                    @endif
                    @if ($letterRequest->expires_at)
                        <div>
                            <dt class="text-gray-500">Berlaku Sampai</dt>
                            <dd class="text-gray-900">{{ $letterRequest->expires_at->locale('id')->translatedFormat('j M Y, H:i') }} WIB</dd>
                        </div>
                    @endif
                    @if ($letterRequest->revoked_at)
                        <div>
                            <dt class="text-gray-500">Status Verifikasi</dt>
                            <dd class="font-semibold text-red-700">Dicabut pada {{ $letterRequest->revoked_at->locale('id')->translatedFormat('j M Y, H:i') }} WIB</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Alasan Pencabutan</dt>
                            <dd class="text-gray-900 whitespace-pre-line">{{ $letterRequest->revocation_reason }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-gray-500">Tanggal Pengajuan</dt>
                        <dd class="text-gray-900">{{ $letterRequest->created_at->locale('id')->translatedFormat('j M Y, H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Keperluan</dt>
                        <dd class="text-gray-900 whitespace-pre-line">{{ $letterRequest->purpose }}</dd>
                    </div>
                    @foreach ($letterRequest->letterType->additional_fields ?? [] as $field)
                        @if (filled($letterRequest->additional_data[$field['key']] ?? null))
                            <div>
                                <dt class="text-gray-500">{{ $field['label'] }}</dt>
                                <dd class="text-gray-900 whitespace-pre-line">{{ $letterRequest->additional_data[$field['key']] }}</dd>
                            </div>
                        @endif
                    @endforeach
                    @if ($letterRequest->admin_note)
                        <div>
                            <dt class="text-gray-500">Catatan dari Pengurus</dt>
                            <dd class="text-gray-900 whitespace-pre-line">{{ $letterRequest->admin_note }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-gray-500">Lampiran tambahan</dt>
                        <dd>
                            @if ($letterRequest->attachment)
                                <a href="{{ route('admin.letter-requests.attachment', $letterRequest) }}"
                                   class="font-semibold text-brand-700 hover:underline">Unduh lampiran</a>
                            @endif
                            @foreach ($letterRequest->attachments ?? [] as $key => $path)
                                <a href="{{ route('admin.letter-requests.attachment', ['letterRequest' => $letterRequest, 'attachmentKey' => $key]) }}"
                                   class="block font-semibold text-brand-700 hover:underline">
                                    Unduh {{ collect($letterRequest->letterType->required_attachments ?? [])->firstWhere('key', $key)['label'] ?? $key }}
                                </a>
                            @endforeach
                            @unless ($letterRequest->attachment || ($letterRequest->attachments ?? []))
                                <span class="text-gray-500">Tidak ada lampiran</span>
                            @endunless
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Catatan Pengurus</dt>
                        <dd class="text-gray-900 whitespace-pre-line">{{ $letterRequest->admin_note ?: '-' }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Riwayat status --}}
            <div class="p-6 bg-white shadow-sm sm:rounded-lg">
                <h3 class="mb-4 text-sm font-semibold text-gray-500 uppercase">Riwayat Status</h3>
                <x-status-timeline :logs="$letterRequest->requestLogs" />
            </div>
            
            {{-- Proses pengajuan --}}
            <div class="p-6 bg-white shadow-sm sm:rounded-lg">
                <h3 class="mb-4 text-sm font-semibold text-gray-500 uppercase">Proses Pengajuan</h3>

                @can('process', $letterRequest)
                    @php
                        $buttons = [
                            'perlu_perbaikan' => ['Minta Perbaikan', 'bg-orange-600 hover:bg-orange-500'],
                            'disetujui' => ['Setujui', 'bg-green-600 hover:bg-green-500'],
                            'selesai' => ['Selesaikan', 'bg-emerald-600 hover:bg-emerald-500'],
                            'ditolak' => ['Tolak', 'bg-red-600 hover:bg-red-500'],
                        ];
                    @endphp

                    <form method="POST"
                          action="{{ route('admin.letter-requests.status', $letterRequest) }}"
                          data-loading-feedback
                          class="space-y-4">
                        @csrf
                        @method('PATCH')

                        <div>
                            <x-input-label for="admin_note" value="Catatan (wajib untuk perbaikan atau penolakan)" />
                            <textarea id="admin_note" name="admin_note" rows="3"
                                      class="block w-full mt-1 rounded-[var(--radius-input)] border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500"
                                      placeholder="Contoh: data sudah sesuai / lampiran KTP tidak terbaca">{{ old('admin_note') }}</textarea>
                            <x-input-error :messages="$errors->get('admin_note')" class="mt-2" />
                            <x-input-error :messages="$errors->get('status')" class="mt-2" />
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            @foreach ($letterRequest->adminAllowedTransitions() as $next)
                                @if (isset($buttons[$next->value]))
                                    <button type="submit" name="status" value="{{ $next->value }}"
                                            class="inline-flex min-h-11 items-center rounded-[var(--radius-btn)] border border-transparent px-4 py-2 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 {{ $buttons[$next->value][1] }}">
                                        {{ $buttons[$next->value][0] }}
                                    </button>
                                @endif
                            @endforeach
                        </div>
                        <p class="hidden text-sm text-gray-600" data-loading-message role="status" aria-live="polite">
                            Perubahan status sedang diproses...
                        </p>
                    </form>
                @else
                    <p class="text-sm text-gray-500">Pengajuan ini sudah selesai diproses dan tidak bisa diubah lagi.</p>
                @endcan

                <div class="flex flex-wrap items-center justify-between gap-4 mt-6">
                    <a href="{{ route('admin.letter-requests.index') }}"
                       class="text-sm text-gray-600 hover:underline">&larr; Kembali ke daftar</a>

                    @can('print', $letterRequest)
                        <a href="{{ route('admin.letter-requests.pdf.preview', $letterRequest) }}"
                           target="_blank"
                           rel="noopener"
                           class="inline-flex min-h-11 items-center gap-2 rounded-[var(--radius-btn)] border border-[#dbe5e1] bg-white px-4 py-2 text-sm font-semibold text-ink shadow-[var(--shadow-sm)] hover:bg-[#f8fbfa] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                            </svg>
                            Pratinjau PDF
                        </a>
                        <a href="{{ route('admin.letter-requests.pdf', $letterRequest) }}"
                           download
                           class="inline-flex min-h-11 items-center gap-2 rounded-[var(--radius-btn)] border border-transparent bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-[var(--shadow-sm)] hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                            Unduh PDF
                        </a>
                    @endcan
                </div>

                @if ($letterRequest->verification_token)
                    <div class="mt-6 rounded-xl border border-sky-200 bg-sky-50 p-4">
                        <p class="text-sm font-semibold text-sky-900">Verifikasi Keaslian Surat</p>
                        <a href="{{ route('verification.show', ['verificationToken' => $letterRequest->verification_token]) }}"
                           target="_blank"
                           rel="noopener"
                           class="mt-1 block break-all text-xs font-semibold text-sky-800 hover:underline">
                            {{ route('verification.show', ['verificationToken' => $letterRequest->verification_token]) }}
                        </a>
                    </div>
                @endif

                @can('revoke', $letterRequest)
                    <form method="POST"
                          action="{{ route('admin.letter-requests.revoke', $letterRequest) }}"
                          class="p-4 mt-6 border border-red-200 rounded-md bg-red-50 space-y-3">
                        @csrf
                        @method('PATCH')
                        <div>
                            <x-input-label for="reason" value="Alasan pencabutan surat" />
                            <textarea id="reason" name="reason" rows="3" required
                                      class="block w-full mt-1 border-red-300 rounded-md shadow-sm focus:border-red-500 focus:ring-red-500">{{ old('reason') }}</textarea>
                            <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                        </div>
                        <button type="submit"
                                class="inline-flex items-center px-4 py-2 text-base font-semibold text-white bg-red-600 border border-transparent rounded-md shadow-sm hover:bg-red-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2">
                            Cabut Surat
                        </button>
                    </form>
                @endcan
            </div>
        </x-page-container>
    </div>
</x-app-layout>