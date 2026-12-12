@props(['status'])

@php
    $statusValue = $status instanceof \App\Enums\LetterRequestStatus
        ? $status->value
        : (string) $status;
    $status = \App\Enums\LetterRequestStatus::tryFrom($statusValue);

    $label = $status?->label() ?? ucfirst($statusValue);
    $class = $status?->badgeClasses() ?? 'bg-gray-100 text-gray-800';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold tracking-normal $class"]) }}>
    {{ $label }}
</span>