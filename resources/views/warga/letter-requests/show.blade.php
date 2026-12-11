<x-app-layout>
    <x-slot name="title">Detail Pengajuan</x-slot>

    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            Detail Pengajuan
        </h2>
    </x-slot>

    <div class="py-8">
        <x-page-container>
            <div class="p-6 bg-white shadow-sm sm:rounded-lg">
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
                    @if ($letterRequest->admin_note)
                        <div>
                            <dt class="text-gray-500">Catatan dari Pengurus</dt>
                            <dd class="text-gray-900 whitespace-pre-line">{{ $letterRequest->admin_note }}</dd>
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
                    <div>
                        <dt class="text-gray-500">Lampiran tambahan</dt>
                        <dd>
                            @if ($letterRequest->attachment)
                                <a href="{{ route('warga.letter-requests.attachment', $letterRequest) }}"
                                   class="text-indigo-600 hover:underline">Unduh lampiran</a>
                            @endif
                            @foreach ($letterRequest->attachments ?? [] as $key => $path)
                                <a href="{{ route('warga.letter-requests.attachment', ['letterRequest' => $letterRequest, 'attachmentKey' => $key]) }}"
                                   class="block text-indigo-600 hover:underline">
                                    Unduh {{ collect($letterRequest->letterType->required_attachments ?? [])->firstWhere('key', $key)['label'] ?? $key }}
                                </a>
                            @endforeach
                            @unless ($letterRequest->attachment || ($letterRequest->attachments ?? []))
                                <span class="text-gray-500">Tidak ada lampiran</span>
                            @endunless
                        </dd>
                    </div>
                </dl>
                
                <div class="pt-6 mt-6 border-t border-gray-100">
                    <h3 class="mb-4 text-sm font-semibold text-gray-500 uppercase">Riwayat Status</h3>
                    <x-status-timeline :logs="$letterRequest->requestLogs" />
                </div>

                <div class="flex flex-wrap items-center justify-between gap-4 mt-6">
                    <a href="{{ route('warga.letter-requests.index') }}"
                       class="text-sm text-gray-600 hover:underline">&larr; Kembali ke daftar</a>

                    <div class="flex items-center gap-3">
                        @can('print', $letterRequest)
                            <a href="{{ route('warga.letter-requests.pdf.preview', $letterRequest) }}"
                               target="_blank"
                               rel="noopener"
                               class="inline-flex items-center gap-2 px-4 py-2 text-base font-semibold text-gray-700 bg-white border border-gray-300 rounded-md shadow-sm hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                </svg>
                                Pratinjau PDF
                            </a>
                            <a href="{{ route('warga.letter-requests.pdf', $letterRequest) }}"
                               download
                               class="inline-flex items-center gap-2 px-4 py-2 text-base font-semibold text-white bg-indigo-600 border border-transparent rounded-md shadow-sm hover:bg-indigo-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
                                Unduh PDF
                            </a>
                        @endcan

                        @can('update', $letterRequest)
                            <a href="{{ route('warga.letter-requests.edit', $letterRequest) }}"
                               class="inline-flex items-center px-4 py-2 text-base font-semibold text-white bg-indigo-600 border border-transparent rounded-md shadow-sm hover:bg-indigo-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
                                {{ $letterRequest->status === \App\Enums\LetterRequestStatus::PerluPerbaikan ? 'Perbaiki & Kirim Ulang' : 'Ubah' }}
                            </a>
                        @endcan

                        @can('cancel', $letterRequest)
                            <form method="POST"
                                  action="{{ route('warga.letter-requests.cancel', $letterRequest) }}"
                                  onsubmit="return confirm('Batalkan pengajuan ini? Tindakan ini tidak bisa dibatalkan.');">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="inline-flex items-center px-4 py-2 text-base font-semibold text-white bg-red-600 border border-transparent rounded-md shadow-sm hover:bg-red-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2">
                                    Batalkan
                                </button>
                            </form>
                        @endcan
                    </div>
                </div>
            </div>
        </x-page-container>
    </div>
</x-app-layout>