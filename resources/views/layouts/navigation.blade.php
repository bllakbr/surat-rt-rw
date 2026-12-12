@php
    $unreadNotificationCount = auth()->user()->unreadNotifications()->count();
@endphp

<nav x-data="{ open: false }" @class([
    'sticky top-0 z-40 border-b border-[#dbe5e1] bg-white/95 backdrop-blur',
    'admin-area-nav' => auth()->user()->isAdmin(),
])>
    <!-- Menu utama -->
    <div class="px-4 mx-auto max-w-7xl sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Nama aplikasi -->
                <div class="flex items-center shrink-0">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 text-lg font-semibold text-gray-900">
                        <div class="flex items-center justify-center w-8 h-8 text-white bg-brand-600 rounded-md shadow-xs">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                        <span>{{ config('app.name') }}</span>
                    </a>
                </div>

                <!-- Link menu (layar lebar) -->
                <div class="hidden space-x-8 lg:-my-px lg:ms-10 lg:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        Beranda
                    </x-nav-link>

                    @if (auth()->user()->isAdmin())
                        {{-- Menu pengurus --}}
                        <x-nav-link :href="route('admin.letter-types.index')" :active="request()->routeIs('admin.letter-types.*')">
                            Jenis Surat
                        </x-nav-link>
                        <x-nav-link :href="route('admin.letter-requests.index')" :active="request()->routeIs('admin.letter-requests.*')">
                            Pengajuan
                        </x-nav-link>
                        <x-nav-link :href="route('admin.warga.index')" :active="request()->routeIs('admin.warga.*')">
                            Warga
                        </x-nav-link>
                        <x-nav-link :href="route('admin.staff.index')" :active="request()->routeIs('admin.staff.*')">
                            Pengurus
                        </x-nav-link>
                        <x-nav-link :href="route('admin.settings.edit')" :active="request()->routeIs('admin.settings.*')">
                            Pengaturan RT/RW
                        </x-nav-link>
                    @else
                        {{-- [MENU WARGA] link khusus warga ditambahkan di bawah ini --}}
                        <x-nav-link :href="route('warga.letter-requests.index')" :active="request()->routeIs('warga.letter-requests.index', 'warga.letter-requests.show')">
                            Pengajuan Saya
                        </x-nav-link>
                        @can('create', \App\Models\LetterRequest::class)
                            <x-nav-link :href="route('warga.letter-requests.create')" :active="request()->routeIs('warga.letter-requests.create')">
                                Ajukan Surat
                            </x-nav-link>
                        @else
                            <span aria-disabled="true"
                                  tabindex="-1"
                                  class="inline-flex items-center gap-1 px-1 pt-1 text-sm font-medium text-gray-400 border-b-2 border-transparent cursor-not-allowed">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6-6V9a6 6 0 1112 0v2m-11 0h10a1 1 0 011 1v7H6v-7a1 1 0 011-1z"/>
                                </svg>
                                Ajukan Surat
                                <span class="ms-1 text-xs">
                                    (Verifikasi profil diperlukan)
                                </span>
                            </span>
                        @endcan
                    @endif
                </div>
            </div>

            <!-- Menu pengguna (layar lebar) -->
            <div class="hidden lg:flex lg:items-center lg:ms-6">
                <a href="{{ route('notifications.index') }}"
                   class="relative inline-flex items-center justify-center p-2 text-gray-500 rounded-md hover:bg-brand-50 hover:text-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                   aria-label="Notifikasi{{ $unreadNotificationCount > 0 ? ', '.$unreadNotificationCount.' belum dibaca' : '' }}">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    @if ($unreadNotificationCount > 0)
                        <span class="absolute -top-1 -end-1 inline-flex items-center justify-center min-w-5 h-5 px-1 text-xs font-semibold text-white bg-red-600 rounded-full">
                            {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
                        </span>
                    @endif
                </a>

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 text-sm font-medium leading-4 text-gray-500 transition duration-150 ease-in-out bg-white border border-transparent rounded-md hover:text-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                            <div>{{ auth()->user()->name }}</div>

                            @if (auth()->user()->isAdmin())
                                <span class="ms-2 rounded-full bg-brand-100 px-2 py-0.5 text-xs font-semibold text-brand-700">Pengurus</span>
                            @else
                                <span class="ms-2 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700">Warga</span>
                            @endif

                            <div class="ms-1">
                                <svg class="w-4 h-4 fill-current" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            Profil Saya
                        </x-dropdown-link>

                        <!-- Keluar -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                Keluar
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Tombol hamburger (layar kecil) -->
            <div class="flex items-center -me-2 lg:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 text-gray-400 transition duration-150 ease-in-out rounded-md hover:text-brand-700 hover:bg-brand-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus:bg-brand-50 focus:text-brand-700">
                    <svg class="w-6 h-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Menu layar kecil -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden lg:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                Beranda
            </x-responsive-nav-link>

            @if (auth()->user()->isAdmin())
                {{-- Menu pengurus di layar kecil --}}
                <x-responsive-nav-link :href="route('admin.letter-types.index')" :active="request()->routeIs('admin.letter-types.*')">
                    Jenis Surat
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.letter-requests.index')" :active="request()->routeIs('admin.letter-requests.*')">
                    Pengajuan
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.warga.index')" :active="request()->routeIs('admin.warga.*')">
                    Warga
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.staff.index')" :active="request()->routeIs('admin.staff.*')">
                    Pengurus
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.settings.edit')" :active="request()->routeIs('admin.settings.*')">
                    Pengaturan RT/RW
                </x-responsive-nav-link>
            @else
                {{-- [MENU WARGA - LAYAR KECIL] link khusus warga ditambahkan di bawah ini --}}
                <x-responsive-nav-link :href="route('warga.letter-requests.index')" :active="request()->routeIs('warga.letter-requests.index', 'warga.letter-requests.show')">
                    Pengajuan Saya
                </x-responsive-nav-link>
                @can('create', \App\Models\LetterRequest::class)
                    <x-responsive-nav-link :href="route('warga.letter-requests.create')" :active="request()->routeIs('warga.letter-requests.create')">
                        Ajukan Surat
                    </x-responsive-nav-link>
                @else
                    <span aria-disabled="true"
                          tabindex="-1"
                          class="block py-2 ps-3 pe-4 text-base font-medium text-gray-400 border-l-4 border-transparent cursor-not-allowed">
                        <svg class="inline w-3 h-3 me-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6-6V9a6 6 0 1112 0v2m-11 0h10a1 1 0 011 1v7H6v-7a1 1 0 011-1z"/>
                        </svg>
                        Ajukan Surat
                        <span class="block text-xs">Verifikasi profil diperlukan</span>
                    </span>
                @endcan
            @endif
        </div>

        <!-- Info pengguna (layar kecil) -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="text-base font-medium text-gray-800">
                    {{ auth()->user()->name }}
                    <span class="text-xs font-semibold text-gray-500 ms-1">
                        ({{ auth()->user()->isAdmin() ? 'Pengurus' : 'Warga' }})
                    </span>
                </div>
                <div class="text-sm font-medium text-gray-500">{{ auth()->user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('notifications.index')">
                    Notifikasi
                    @if ($unreadNotificationCount > 0)
                        <span class="inline-flex items-center justify-center min-w-5 h-5 px-1 text-xs font-semibold text-white bg-red-600 rounded-full ms-2">
                            {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
                        </span>
                    @endif
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('profile.edit')">
                    Profil Saya
                </x-responsive-nav-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        Keluar
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>