@props([
    'heading' => "You're invited",
    'names' => 'Amani & Neema',
    'type' => 'Wedding celebration',
    'date' => 'Saturday, 12 Sep',
    'venue' => 'Dar es Salaam',
    'icon' => 'images/events/wedding.svg',
    'compact' => false,
    'variant' => 'mock',
    'event' => null,
    'number' => 1,
])

@if ($variant === 'sample')
    @php
        $previewEvent = $event;
        $previewNames = $previewEvent?->display_name ?: $names;
        $previewType = $previewEvent?->typeLabel() ?: $type;
        $previewIcon = $previewEvent?->invite_icon_url ?: asset($icon);
        $downloadName = 'linkadi_'.max(1, (int) $number);
    @endphp
    <div {{ $attributes->class(['h-full w-full']) }}>
        <div class="landing-card sample-invite-card">
            <div class="sample-invite-image">
                @if($previewEvent?->poster_url)
                    <x-event-poster :event="$previewEvent" loading="lazy" decoding="async" />
                @else
                    <img src="{{ $previewIcon }}" alt="" class="sample-invite-fallback" width="400" height="320" loading="lazy" decoding="async" />
                @endif
            </div>
            <div class="sample-invite-caption">
                <div class="text-center">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-brand-600">{{ $heading }}</p>
                    <p class="sample-invite-caption-names font-serif text-xl leading-tight text-gray-900 dark:text-white">{{ $previewNames }}</p>
                </div>
                <div class="sample-invite-caption-bar">
                    <p class="sample-invite-caption-type text-sm text-gray-500 dark:text-gray-400">{{ $previewType }}</p>
                    <div class="sample-invite-actions">
                        <button
                            type="button"
                            class="sample-invite-action"
                            data-invite-share
                            data-share-title="{{ $previewNames }}"
                            data-share-text="You're invited to {{ $previewNames }} — {{ $previewType }}"
                            data-share-url="{{ url()->current() }}"
                            data-media-url="{{ $previewEvent?->poster_url ?: $previewIcon }}"
                            data-download-name="{{ $downloadName }}"
                            aria-label="Share {{ $previewNames }}"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="18" cy="5" r="3"></circle>
                                <circle cx="6" cy="12" r="3"></circle>
                                <circle cx="18" cy="19" r="3"></circle>
                                <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>
                                <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
                            </svg>
                        </button>
                        <button
                            type="button"
                            class="sample-invite-action"
                            data-invite-download
                            data-media-url="{{ $previewEvent?->poster_url ?: $previewIcon }}"
                            data-download-name="{{ $downloadName }}"
                            aria-label="Download {{ $previewNames }}"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                <polyline points="7 10 12 15 17 10"></polyline>
                                <line x1="12" y1="15" x2="12" y2="3"></line>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@else
    <div {{ $attributes->class(['relative w-full', 'max-w-sm' => ! $compact]) }} aria-hidden="true">
        <div class="overflow-hidden rounded-[1.75rem] border border-gray-200 bg-white shadow-2xl shadow-brand-600/10 dark:border-neutral-800 dark:bg-neutral-950">
            <div class="relative flex h-40 items-center justify-center bg-gradient-to-br from-brand-600 to-brand-900 px-6 text-center">
                <div class="absolute inset-0 opacity-20">
                    <img src="{{ asset($icon) }}" alt="" class="h-full w-full object-contain p-8 brightness-0 invert" width="160" height="160" loading="lazy" decoding="async" />
                </div>
                <div class="relative">
                    <p class="text-xs font-semibold uppercase tracking-[0.25em] text-white/80">{{ $heading }}</p>
                    <p class="mt-2 font-serif text-2xl text-white">{{ $names }}</p>
                    <p class="mt-1 text-sm text-white/80">{{ $type }}</p>
                </div>
            </div>
            <div class="space-y-4 p-5">
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between gap-4">
                        <span class="text-gray-500 dark:text-gray-400">Date</span>
                        <span class="font-medium text-gray-900 dark:text-white">{{ $date }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-gray-500 dark:text-gray-400">Venue</span>
                        <span class="font-medium text-gray-900 dark:text-white">{{ $venue }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-gray-500 dark:text-gray-400">RSVP</span>
                        <span class="font-medium text-brand-600">Open</span>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <span class="rounded-lg bg-brand-600 px-3 py-2.5 text-center text-sm font-medium text-white">RSVP</span>
                    <span class="rounded-lg border border-gray-200 px-3 py-2.5 text-center text-sm font-medium text-gray-700 dark:border-neutral-700 dark:text-gray-200">View details</span>
                </div>
            </div>
        </div>
    </div>
@endif
