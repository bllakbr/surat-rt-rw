@props(['status'])

@php
    $map = [
        'diajukan'    => ['Diajukan',    'bg-yellow-100 text-yellow-800'],
        'diverifikasi' => ['Diverifikasi', 'bg-blue-100 text-blue-800'],
        'disetujui'   => ['Disetujui',   'bg-green-100 text-green-800'],
        'ditolak'     => ['Ditolak',     'bg-red-100 text-red-800'],
    ];
    [$label, $class] = $map[$status] ?? [ucfirst($status), 'bg-gray-100 text-gray-800'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold $class"]) }}>
    {{ $label }}
</span>