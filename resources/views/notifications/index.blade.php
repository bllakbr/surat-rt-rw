<x-app-layout>
    <x-slot name="title">Notifikasi</x-slot>

    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Notifikasi
            </h2>

            @if ($notifications->total() > 0)
                <form method="post" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <x-secondary-button type="submit">Tandai Semua Dibaca</x-secondary-button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="py-12">
        <x-page-container>
            <div class="overflow-hidden bg-white shadow sm:rounded-lg">
                @forelse ($notifications as $notification)
                    @php
                        $data = $notification->data;
                        $status = $data['status'] ?? null;
                        $statusLabel = \App\Enums\LetterRequestStatus::tryFrom($status)?->label() ?? 'Pembaruan';
                    @endphp

                    <article class="p-5 border-b border-gray-100 last:border-b-0 {{ $notification->read_at === null ? 'bg-indigo-50/50' : '' }}">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <div class="space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-semibold text-gray-900">{{ $data['title'] ?? 'Notifikasi' }}</h3>
                                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full {{ \App\Enums\LetterRequestStatus::tryFrom($status)?->badgeClasses() ?? 'bg-gray-100 text-gray-700' }}">
                                        {{ $statusLabel }}
                                    </span>
                                    @if ($notification->read_at === null)
                                        <span class="text-xs font-semibold text-indigo-700">Belum dibaca</span>
                                    @endif
                                </div>

                                <p class="text-sm text-gray-700">{{ $data['message'] ?? '' }}</p>

                                @if (! empty($data['admin_note']))
                                    <p class="text-sm text-gray-600">
                                        <span class="font-medium">Catatan pengurus:</span>
                                        {{ $data['admin_note'] }}
                                    </p>
                                @endif

                                <p class="text-xs text-gray-500">{{ $notification->created_at->diffForHumans() }}</p>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                @if (! empty($data['url']))
                                    <a href="{{ $data['url'] }}" class="inline-flex items-center px-3 py-2 text-sm font-medium text-indigo-700 bg-indigo-100 rounded-md hover:bg-indigo-200">
                                        Lihat Detail
                                    </a>
                                @endif

                                @if ($notification->read_at === null)
                                    <form method="post" action="{{ route('notifications.read', $notification->id) }}">
                                        @csrf
                                        @method('patch')
                                        <x-secondary-button type="submit">Tandai Dibaca</x-secondary-button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="p-8 text-center">
                        <p class="text-gray-600">Belum ada notifikasi.</p>
                    </div>
                @endforelse
            </div>

            @if ($notifications->hasPages())
                <div class="mt-6">
                    {{ $notifications->links() }}
                </div>
            @endif
        </x-page-container>
    </div>
</x-app-layout>
