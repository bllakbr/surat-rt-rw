<div x-data="{ visible: false }" class="relative">
    <input
        type="password"
        x-bind:type="visible ? 'text' : 'password'"
        x-ref="password"
        {{ $attributes->merge(['class' => 'block h-12 w-full min-w-0 rounded-xl border-[#bdcac5] px-3.5 pr-12 text-base leading-6 text-ink shadow-sm']) }}
    >

    <button
        type="button"
        class="absolute inset-y-0 right-0 flex min-h-11 min-w-11 items-center justify-center px-3 text-[#56635f] hover:text-ink focus:outline-none rounded-r-lg"
        aria-label="Tampilkan kata sandi"
        x-bind:aria-pressed="visible"
        x-bind:aria-label="visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
        x-on:mousedown.prevent
        x-on:click="visible = ! visible; $refs.password.focus()"
    >
        <svg x-show="! visible" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178Z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
        </svg>

        <svg x-show="visible" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.585 10.587a2 2 0 0 0 2.828 2.828" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M9.88 5.09A10.7 10.7 0 0 1 12 4.875c4.638 0 8.573 3.007 9.963 7.178a1.012 1.012 0 0 1 0 .639 10.72 10.72 0 0 1-3.147 4.622M6.228 6.228a10.75 10.75 0 0 0-4.192 5.456 1.012 1.012 0 0 0 0 .639C3.423 16.49 7.36 19.5 12 19.5c1.664 0 3.23-.43 4.59-1.185" />
        </svg>
    </button>
</div>
