@props(['title' => null, 'subtitle' => null, 'columns' => 'grid-cols-2 md:grid-cols-4'])

<div {{ $attributes }}>
    @if($title || $subtitle)
        <div class="mb-8 text-center">
            @if($title)
                <h2 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">{{ $title }}</h2>
            @endif
            @if($subtitle)
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">{{ $subtitle }}</p>
            @endif
        </div>
    @endif

    <dl class="grid {{ $columns }} divide-y border-y border-gray-200 dark:divide-neutral-800 dark:border-neutral-800 md:divide-x md:divide-y-0">
        {{ $slot }}
    </dl>
</div>
