@props([
    'id' => 'packages',
    'title' => 'Packages',
    'subtitle' => null,
    'tiers' => [],
])

<section id="{{ $id }}" class="section-muted py-16 md:py-24" aria-labelledby="{{ $id }}-heading">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mx-auto mb-12 max-w-2xl space-y-4 text-center md:mb-16">
            <h2 id="{{ $id }}-heading" class="text-3xl font-bold leading-tight tracking-tight text-gray-900 dark:text-white md:text-5xl">
                {{ $title }}
            </h2>
            @if ($subtitle)
                <p class="text-lg text-gray-600 dark:text-gray-400">{{ $subtitle }}</p>
            @endif
        </div>

        <div class="grid gap-6 overflow-visible pt-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($tiers as $tier)
                @php
                    $featured = $tier['featured'] ?? $tier['highlighted'] ?? false;
                @endphp
                <div @class([
                    'landing-card relative flex flex-col p-6',
                    'pricing-card-featured' => $featured,
                ])>
                    @if (! empty($tier['badge']))
                        <span class="pricing-badge">{{ $tier['badge'] }}</span>
                    @endif
                    <div class="mb-4">
                        <h3 class="text-xl font-semibold text-gray-900 dark:text-white">{{ $tier['name'] }}</h3>
                        @if (! empty($tier['description']))
                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ $tier['description'] }}</p>
                        @endif
                    </div>
                    <div class="mb-6">
                        <span class="text-4xl font-bold text-gray-900 dark:text-white">{{ $tier['price'] }}</span>
                        @if (! empty($tier['period']))
                            <span class="text-gray-500 dark:text-gray-400">{{ $tier['period'] }}</span>
                        @endif
                    </div>
                    @if (! empty($tier['features']))
                        <ul class="mb-6 flex-1 space-y-2">
                            @foreach ($tier['features'] as $feature)
                                @php
                                    $featureText = is_array($feature) ? (string) ($feature['text'] ?? '') : (string) $feature;
                                    $exampleUrl = is_array($feature) ? ($feature['example_url'] ?? null) : null;
                                @endphp
                                <li class="flex items-start gap-2">
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-gray-900 dark:text-white" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="20 6 9 17 4 12" />
                                    </svg>
                                    <span class="text-sm text-gray-700 dark:text-gray-300">
                                        {{ $featureText }}
                                        @if ($exampleUrl)
                                            (<a href="{{ $exampleUrl }}" target="_blank" rel="noopener noreferrer" class="font-medium text-brand-600 underline decoration-brand-600/40 underline-offset-2 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300">mfano bofya hapa</a>)
                                        @endif
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @php
                        $ctaLabel = $tier['cta']['text'] ?? $tier['cta']['label'] ?? 'Request Package';
                        $ctaClass = $featured ? 'landing-btn-primary w-full text-center' : 'landing-btn-secondary w-full text-center';
                        $ctaHref = $tier['cta']['href'] ?? null;
                        $opensRequest = $ctaHref === null && ($tier['cta']['action'] ?? null) === 'request';
                        $ctaExternal = (bool) ($tier['cta']['external'] ?? false);
                    @endphp
                    @if ($opensRequest)
                        <button
                            type="button"
                            class="{{ $ctaClass }}"
                            data-request-package-open
                            data-package="{{ $tier['name'] }}"
                        >
                            {{ $ctaLabel }}
                        </button>
                    @else
                        <a
                            href="{{ $ctaHref }}"
                            class="{{ $ctaClass }}"
                            @if ($ctaExternal)
                                target="_blank"
                                rel="noopener noreferrer"
                            @endif
                        >
                            {{ $ctaLabel }}
                        </a>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>
