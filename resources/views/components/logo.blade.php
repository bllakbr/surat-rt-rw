@props([
    'variant' => 'full',
    'tone' => 'default',
    'size' => 'h-10 w-10',
])

@php
    $houseFill = match ($tone) {
        'light' => 'var(--color-canvas)',
        'mono' => 'currentColor',
        default => 'var(--color-brand-600)',
    };
    $foldStroke = match ($tone) {
        'light' => 'var(--color-brand-600)',
        'mono' => 'var(--color-canvas)',
        default => 'var(--color-canvas)',
    };
    $capFill = $tone === 'mono' ? 'var(--color-canvas)' : 'var(--color-accent)';
    $checkStroke = $tone === 'mono' ? 'currentColor' : 'var(--color-brand-600)';
    $wordmarkColor = match ($tone) {
        'light' => 'text-canvas',
        'mono' => 'text-current',
        default => 'text-brand-600',
    };
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-2.5 font-sans tracking-[-0.03em]', $wordmarkColor]) }}
    @if ($variant === 'symbol') role="img" aria-label="Surat RT/RW" @endif>
    <svg class="{{ $size }} shrink-0"
         xmlns="http://www.w3.org/2000/svg"
         viewBox="0 0 64 64"
         fill="none"
         aria-hidden="true">
        <path d="M32 5L58 28V54Q58 59 53 59H11Q6 59 6 54V28Z"
              fill="{{ $houseFill }}"
              stroke="{{ $houseFill }}"
              stroke-width="4"
              stroke-linejoin="round"/>
        <path d="M17 38L32 50L47 38"
              fill="none"
              stroke="{{ $foldStroke }}"
              stroke-width="5"
              stroke-linecap="round"
              stroke-linejoin="round"/>
        <circle cx="32" cy="27" r="8" fill="{{ $capFill }}"/>
        <path d="M28.2 27.4l2.9 2.9l5-5.4"
              fill="none"
              stroke="{{ $checkStroke }}"
              stroke-width="2.8"
              stroke-linecap="round"
              stroke-linejoin="round"/>
    </svg>

    @if ($variant === 'full')
        <span class="inline-flex min-w-0 items-baseline gap-1 whitespace-nowrap">
            <span class="font-medium">Surat</span>
            <span class="font-extrabold">RT/RW</span>
        </span>
    @endif
</span>
