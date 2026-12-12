@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'block h-12 min-w-0 rounded-xl border-[#bdcac5] px-3.5 text-base leading-6 text-ink shadow-sm disabled:cursor-not-allowed disabled:bg-[#edf2ef]']) }}>
