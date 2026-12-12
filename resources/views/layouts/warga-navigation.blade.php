@php
    $unreadNotificationCount = auth()->user()->unreadNotifications()->count();
@endphp

<nav x-data="{ open: false }"
     data-site-header
     class="sticky top-0 z-50 border-b border-[#dbe5e1] bg-white/95 backdrop-blur-xl"
     aria-label="Navigasi area warga">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between gap-3">
            <a href="{{ route('dashboard') }}"
               class="flex min-h-11 min-w-0 items-center gap-2.5 text-ink"
               aria-label="Beranda Surat RT/RW">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-500 text-white shadow-[var(--shadow-sm)]">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                </span>
                <span class="truncate text-base font-medium tracking-normal">{{ config('app.name', 'Surat RT/RW') }}</span>
            </a>

            <div class="hidden items-center gap-1 lg:flex">
                <a href="{{ route('dashboard') }}"
                   @if (request()->routeIs('dashboard')) aria-current="page" @endif
                   class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold transition {{ request()->routeIs('dashboard') ? 'bg-brand-50 text-brand-700' : 'text-[#495651] hover:bg-[#eef3f1] hover:text-brand-700' }}">
                    Beranda
                </a>
                <a href="{{ route('warga.letter-requests.index') }}"
                   @if (request()->routeIs('warga.letter-requests.index', 'warga.letter-requests.show')) aria-current="page" @endif
                   class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold transition {{ request()->routeIs('warga.letter-requests.index', 'warga.letter-requests.show') ? 'bg-brand-50 text-brand-700' : 'text-[#495651] hover:bg-[#eef3f1] hover:text-brand-700' }}">
                    Pengajuan Saya
                </a>
                @can('create', \App\Models\LetterRequest::class)
                    <a href="{{ route('warga.letter-requests.create') }}"
                       @if (request()->routeIs('warga.letter-requests.create', 'warga.letter-requests.edit')) aria-current="page" @endif
                       class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold transition {{ request()->routeIs('warga.letter-requests.create', 'warga.letter-requests.edit') ? 'bg-brand-50 text-brand-700' : 'text-[#495651] hover:bg-[#eef3f1] hover:text-brand-700' }}">
                        Ajukan Surat
                    </a>
                @else
                    <span aria-disabled="true"
                          tabindex="-1"
                          class="inline-flex min-h-11 cursor-not-allowed items-center gap-2 rounded-xl bg-gray-100 px-3 text-sm font-semibold text-gray-500">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6-6V9a6 6 0 1112 0v2m-11 0h10a1 1 0 011 1v7H6v-7a1 1 0 011-1z"/>
                        </svg>
                        Ajukan Surat
                    </span>
                @endcan
            </div>

            <div class="hidden items-center gap-2 lg:flex">
                <a href="{{ route('notifications.index') }}"
                   class="relative inline-flex h-11 w-11 items-center justify-center rounded-xl text-[#495651] hover:bg-brand-50 hover:text-brand-700"
                   aria-label="Notifikasi{{ $unreadNotificationCount > 0 ? ', '.$unreadNotificationCount.' belum dibaca' : '' }}">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    @if ($unreadNotificationCount > 0)
                        <span class="absolute -right-1 -top-1 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-xs font-semibold text-white">
                            {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
                        </span>
                    @endif
                </a>

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button type="button"
                                class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-transparent px-3 text-sm font-medium text-[#495651] hover:bg-brand-50 hover:text-brand-700"
                                aria-label="Menu profil {{ auth()->user()->name }}">
                            <span class="max-w-36 truncate">{{ auth()->user()->name }}</span>
                            <span class="rounded-full bg-brand-50 px-2 py-1 text-xs font-semibold text-brand-700">Warga</span>
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/>
                            </svg>
                        </button>
                    </x-slot>
                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">Profil Saya</x-dropdown-link>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')"
                                             onclick="event.preventDefault(); this.closest('form').submit();">
                                Keluar
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <button type="button"
                    @click="open = ! open"
                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-[#cbd8d3] bg-white text-brand-700 lg:hidden"
                    x-bind:aria-expanded="open.toString()"
                    aria-controls="warga-mobile-navigation"
                    aria-label="Buka menu navigasi">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path :class="{'hidden': open, 'inline-flex': ! open}" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    <path :class="{'hidden': ! open, 'inline-flex': open}" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    <div id="warga-mobile-navigation"
         x-show="open"
         x-cloak
         x-on:click.away="open = false"
         class="border-t border-[#dbe5e1] bg-white lg:hidden">
        <div class="mx-auto grid max-w-7xl gap-1 px-4 py-3 sm:px-6">
            <a href="{{ route('dashboard') }}"
               class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold {{ request()->routeIs('dashboard') ? 'bg-brand-50 text-brand-700' : 'text-[#495651]' }}">
                Beranda
            </a>
            <a href="{{ route('warga.letter-requests.index') }}"
               class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold {{ request()->routeIs('warga.letter-requests.index', 'warga.letter-requests.show') ? 'bg-brand-50 text-brand-700' : 'text-[#495651]' }}">
                Pengajuan Saya
            </a>
            @can('create', \App\Models\LetterRequest::class)
                <a href="{{ route('warga.letter-requests.create') }}"
                   class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold {{ request()->routeIs('warga.letter-requests.create', 'warga.letter-requests.edit') ? 'bg-brand-50 text-brand-700' : 'text-[#495651]' }}">
                    Ajukan Surat
                </a>
            @else
                <span aria-disabled="true"
                      tabindex="-1"
                      class="inline-flex min-h-11 cursor-not-allowed items-center gap-2 rounded-xl bg-gray-100 px-3 text-sm font-semibold text-gray-500">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6-6V9a6 6 0 1112 0v2m-11 0h10a1 1 0 011 1v7H6v-7a1 1 0 011-1z"/>
                    </svg>
                    Ajukan Surat
                </span>
            @endcan
            <a href="{{ route('notifications.index') }}"
               class="inline-flex min-h-11 items-center justify-between rounded-xl px-3 text-sm font-semibold text-[#495651]">
                <span>Notifikasi</span>
                @if ($unreadNotificationCount > 0)
                    <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-xs font-semibold text-white">
                        {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
                    </span>
                @endif
            </a>
            <a href="{{ route('profile.edit') }}"
               class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-[#495651]">
                Profil Saya
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="inline-flex min-h-11 w-full items-center rounded-xl px-3 text-sm font-semibold text-[#495651]">
                    Keluar
                </button>
            </form>
        </div>
    </div>
</nav>
