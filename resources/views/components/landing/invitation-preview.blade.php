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
])

@if ($variant === 'sample')
    @php
        $previewEvent = $event;
        $previewNames = $previewEvent?->display_name ?: $names;
        $previewType = $previewEvent?->typeLabel() ?: $type;
        $previewIcon = $previewEvent?->invite_icon_url ?: asset($icon);
    @endphp
    <div {{ $attributes->class(['w-full']) }}>
        <div class="landing-card overflow-hidden">
            <div class="sample-invite-image">
                @if($previewEvent?->poster_url)
                    <x-event-poster :event="$previewEvent" class="absolute inset-0 h-full w-full object-cover" />
                @else
                    <img src="{{ $previewIcon }}" alt="" class="absolute inset-0 h-full w-full object-contain p-10 opacity-25 brightness-0 invert" />
                @endif
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent"></div>
                <div class="absolute inset-x-0 bottom-0 p-6 text-center">
                    <p class="text-xs font-semibold uppercase tracking-[0.25em] text-white/80">{{ $heading }}</p>
                    <p class="mt-2 font-serif text-2xl text-white">{{ $previewNames }}</p>
                    <p class="mt-1 text-sm text-white/80">{{ $previewType }}</p>
                </div>
            </div>
        </div>
    </div>
@else
    <div {{ $attributes->class(['relative w-full', 'max-w-sm' => ! $compact]) }} aria-hidden="true">
        <div class="overflow-hidden rounded-[1.75rem] border border-gray-200 bg-white shadow-2xl shadow-brand-600/10 dark:border-neutral-800 dark:bg-neutral-950">
            <div class="relative flex h-40 items-center justify-center bg-gradient-to-br from-brand-600 to-brand-900 px-6 text-center">
                <div class="absolute inset-0 opacity-20">
                    <img src="{{ asset($icon) }}" alt="" class="h-full w-full object-contain p-8 brightness-0 invert" />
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
