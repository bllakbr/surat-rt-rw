@props(['href' => null, 'label', 'sortDirection' => null])

@php
    $ariaSort = match ($sortDirection) {
        'asc' => 'ascending',
        'desc' => 'descending',
        default => null,
    };
@endphp

<th
    @if ($ariaSort)
        aria-sort="{{ $ariaSort }}"
    @endif
    {{ $attributes->merge(['class' => 'bg-gray-50 px-4 py-3 text-left text-xs font-semibold uppercase leading-5 tracking-[0.05em] text-gray-700']) }}
>
    @if ($href)
        <a href="{{ $href }}" class="inline-flex items-center gap-1 rounded-sm hover:text-indigo-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
            {{ $label }}
            @if ($sortDirection === 'asc')
                <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                </svg>
            @elseif ($sortDirection === 'desc')
                <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
            @endif
        </a>
    @else
        {{ $label }}
    @endif
</th>
