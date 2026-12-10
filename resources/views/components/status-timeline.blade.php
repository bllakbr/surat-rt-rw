@props(['logs'])

<ol class="relative space-y-6 border-gray-200 border-s ms-2">
    @forelse ($logs as $log)
        <li class="ms-5">
            <span class="absolute -start-1.5 mt-1.5 h-3 w-3 rounded-full border border-white bg-indigo-500"></span>

            <div class="flex flex-wrap items-center gap-2 text-sm">
                <x-status-badge :status="$log->status" />
            </div>

            <p class="mt-1 text-xs text-gray-500">
                {{ $log->created_at->locale('id')->translatedFormat('j M Y, H:i') }} WIB
                @if ($log->user)
                    &middot; oleh <span class="font-medium text-gray-700">{{ $log->user->name }}</span>
                @endif
            </p>

            @if ($log->note)
                <div class="p-3 mt-2 text-sm text-gray-700 rounded-md bg-gray-50 border border-gray-200 whitespace-pre-line">
                    <span class="font-semibold text-xs text-gray-500 uppercase block mb-1">Catatan:</span>
                    {{ $log->note }}
                </div>
            @endif
        </li>
    @empty
        <li class="text-sm text-gray-500 ms-5">Belum ada riwayat status.</li>
    @endforelse
</ol>
