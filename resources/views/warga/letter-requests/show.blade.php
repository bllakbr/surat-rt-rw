<x-warga-layout>
    <x-slot name="title">Detail Pengajuan</x-slot>

    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            Detail Pengajuan
        </h2>
    </x-slot>

    <div class="py-6 sm:py-8">
        <x-page-container>
            <article class="overflow-hidden rounded-[var(--radius-card)] border border-[#dbe5e1] bg-white shadow-[var(--shadow-card)]">
                <header class="flex flex-col gap-3 border-b border-[#e4ebe8] px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-[0.08em] text-brand-700">Pengajuan Surat</p>
                        <h3 class="mt-1 break-words text-lg font-semibold text-ink sm:text-xl">{{ $letterRequest->letterType->name }}</h3>
                    </div>
                    <x-status-badge :status="$letterRequest->status" />
                </header>

                <div class="px-4 py-5 sm:px-6 sm:py-6">
                    <dl class="grid grid-cols-1 gap-x-6 gap-y-5 text-sm sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-[#66736f]">Jenis Surat</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $letterRequest->letterType->name }}</dd>
                        </div>
                        @if ($letterRequest->letter_number)
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-[#66736f]">Nomor Surat</dt>
                                <dd class="mt-1 break-all font-mono font-semibold text-ink">{{ $letterRequest->letter_number }}</dd>
                            </div>
                        @endif
                        @if ($letterRequest->approved_at)
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-[#66736f]">Tanggal Disetujui</dt>
                                <dd class="mt-1 text-ink">{{ $letterRequest->approved_at->locale('id')->translatedFormat('j M Y, H:i') }} WIB</dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-[#66736f]">Tanggal Pengajuan</dt>
                            <dd class="mt-1 text-ink">{{ $letterRequest->created_at->locale('id')->translatedFormat('j M Y, H:i') }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-[#66736f]">Keperluan</dt>
                            <dd class="mt-1 whitespace-pre-line text-ink">{{ $letterRequest->purpose }}</dd>
                        </div>
                        @foreach ($letterRequest->letterType->additional_fields ?? [] as $field)
                            @if (filled($letterRequest->additional_data[$field['key']] ?? null))
                                <div class="sm:col-span-2">
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-[#66736f]">{{ $field['label'] }}</dt>
                                    <dd class="mt-1 whitespace-pre-line text-ink">{{ $letterRequest->additional_data[$field['key']] }}</dd>
                                </div>
                            @endif
                        @endforeach
                        @if ($letterRequest->admin_note)
                            <div class="sm:col-span-2 rounded-xl border border-red-200 bg-red-50 p-4">
                                <dt class="text-xs font-semibold uppercase tracking-wide text-red-700">Catatan dari Pengurus</dt>
                                <dd class="mt-1 whitespace-pre-line text-red-900">{{ $letterRequest->admin_note }}</dd>
                            </div>
                        @endif
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-[#66736f]">Lampiran tambahan</dt>
                            <dd class="mt-2 flex flex-col items-start gap-2">
                                @if ($letterRequest->attachment)
                                    <a href="{{ route('warga.letter-requests.attachment', $letterRequest) }}"
                                       class="inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                                        Unduh lampiran
                                    </a>
                                @endif
                                @foreach ($letterRequest->attachments ?? [] as $key => $path)
                                    <a href="{{ route('warga.letter-requests.attachment', ['letterRequest' => $letterRequest, 'attachmentKey' => $key]) }}"
                                       class="inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                                        Unduh {{ collect($letterRequest->letterType->required_attachments ?? [])->firstWhere('key', $key)['label'] ?? $key }}
                                    </a>
                                @endforeach
                                @unless ($letterRequest->attachment || ($letterRequest->attachments ?? []))
                                    <span class="text-sm text-[#66736f]">Tidak ada lampiran</span>
                                @endunless
                            </dd>
                        </div>
                    </dl>

                    <section class="mt-6 border-t border-[#e4ebe8] pt-5" aria-labelledby="letter-status-history">
                        <h3 id="letter-status-history" class="type-eyebrow text-[#66736f]">Riwayat Status</h3>
                        <div class="mt-4">
                            <x-status-timeline :logs="$letterRequest->requestLogs" />
                        </div>
                    </section>
                </div>

                <footer class="flex flex-col gap-3 border-t border-[#e4ebe8] px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <a href="{{ route('warga.letter-requests.index') }}"
                       class="inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-semibold text-[#66736f] hover:bg-brand-50 hover:text-brand-700">&larr; Kembali ke daftar</a>

                    <div class="flex flex-wrap items-center gap-2">
                        @can('print', $letterRequest)
                            <a href="{{ route('warga.letter-requests.pdf.preview', $letterRequest) }}"
                               target="_blank"
                               rel="noopener"
                               class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-[#bdcac5] bg-white px-4 py-2 text-sm font-semibold text-ink shadow-sm hover:bg-brand-50">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                </svg>
                                Pratinjau PDF
                            </a>
                            <a href="{{ route('warga.letter-requests.pdf', $letterRequest) }}"
                               download
                               class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-600">
                                Unduh PDF
                            </a>
                        @endcan

                        @can('update', $letterRequest)
                            <a href="{{ route('warga.letter-requests.edit', $letterRequest) }}"
                               class="inline-flex min-h-11 items-center rounded-xl bg-brand-500 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-600">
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
                                        class="inline-flex min-h-11 items-center rounded-xl bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-red-500">
                                    Batalkan
                                </button>
                            </form>
                        @endcan
                    </div>
                </footer>
            </article>
        </x-page-container>
    </div>
</x-warga-layout>