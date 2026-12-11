<div {{ $attributes->merge(['class' => 'overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2']) }} tabindex="0">
    <table class="min-w-full text-base divide-y divide-gray-200">
        {{ $slot }}
    </table>
</div>
