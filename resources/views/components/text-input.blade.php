@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-md border-gray-300 text-base shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500']) }}>
