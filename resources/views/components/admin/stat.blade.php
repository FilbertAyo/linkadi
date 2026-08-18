@props(['value', 'label', 'description' => null, 'valueClass' => 'text-gray-900 dark:text-white'])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center px-4 py-6 text-center md:py-0']) }}>
    <dd class="text-2xl font-bold tracking-tight tabular-nums sm:text-3xl {{ $valueClass }}">{{ $value }}</dd>
    <dt class="mt-2 text-sm font-semibold text-gray-900 dark:text-white">{{ $label }}</dt>
    @if($description)
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $description }}</p>
    @endif
</div>
