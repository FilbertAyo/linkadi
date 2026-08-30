@props([
    'tagline' => null,
    'title',
    'description',
    'features' => [],
    'image',
    'imageAlt',
    'imageSide' => 'right',
    'imageClass' => 'w-full rounded-2xl object-cover shadow-xl',
])

<section class="py-16 md:py-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div @class([
            'grid items-center gap-12 lg:grid-cols-2 lg:gap-16',
            'lg:grid-flow-dense' => $imageSide === 'left',
        ])>
            <div @class(['space-y-6', 'lg:col-start-2' => $imageSide === 'left'])>
                @if ($tagline)
                    <p class="text-sm font-semibold uppercase tracking-wide text-brand-600">{{ $tagline }}</p>
                @endif
                <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white md:text-4xl">{{ $title }}</h2>
                <p class="text-lg leading-relaxed text-gray-600 dark:text-gray-400">{{ $description }}</p>
                @if (count($features) > 0)
                    <ul class="space-y-3 pt-2">
                        @foreach ($features as $feature)
                            <li class="flex items-start gap-3">
                                <svg class="mt-0.5 h-5 w-5 shrink-0 text-brand-600" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                                <span class="text-gray-700 dark:text-gray-300">{{ $feature }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <div @class(['lg:col-start-1' => $imageSide === 'left'])>
                <img src="{{ $image }}" alt="{{ $imageAlt }}" class="{{ $imageClass }}" width="840" height="710" loading="lazy" decoding="async" />
            </div>
        </div>
    </div>
</section>
