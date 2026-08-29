@props([
    'variant' => 'split',
    'badge' => null,
    'label' => null,
    'image' => null,
    'imageAlt' => '',
])

@php
    $isSplit = $variant === 'split';
@endphp

<section id="home" @class([
    'relative flex items-center overflow-hidden py-20 md:py-28',
    'min-h-[70vh]' => $isSplit,
    'min-h-[60vh]' => ! $isSplit,
])>
    <div class="pointer-events-none absolute inset-0 z-0 flex items-center justify-center opacity-[0.07] dark:opacity-[0.12]">
        <svg class="h-[min(80vw,600px)] w-[min(80vw,600px)] text-gray-900 dark:text-gray-100" viewBox="0 0 700 700" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            @for ($y = 0; $y < 20; $y++)
                @for ($x = 0; $x < 20; $x++)
                    @php
                        $cx = 10; $cy = 10;
                        $dx = $x - $cx; $dy = $y - $cy;
                        $dist = sqrt($dx * $dx + $dy * $dy);
                        $opacity = max(0, min(1, (1 - $dist / 14) * 0.8));
                    @endphp
                    @if ($opacity > 0.05)
                        <rect x="{{ $x * 35 }}" y="{{ $y * 35 }}" width="28" height="28" rx="3" fill="currentColor" opacity="{{ number_format($opacity, 2) }}" />
                    @endif
                @endfor
            @endfor
        </svg>
    </div>

    <div @class([
        'relative z-10 mx-auto px-4 sm:px-6 lg:px-8',
        'max-w-7xl' => $isSplit,
        'max-w-5xl' => ! $isSplit,
    ])>
        <div @class([
            'grid items-center gap-12 lg:grid-cols-2 lg:gap-16' => $isSplit,
            'text-center' => ! $isSplit,
        ])>
            <div @class(['text-center lg:text-left' => $isSplit])>
                @if ($badge || $label)
                    <span class="mb-6 inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-4 py-1.5 text-sm font-medium dark:border-neutral-700 dark:bg-neutral-900">
                        @if ($badge)
                            <span class="rounded-md bg-brand-600 px-2 py-0.5 text-xs font-semibold text-white">{{ $badge }}</span>
                        @endif
                        {{ $label }}
                    </span>
                @endif
                <h1 @class([
                    'font-extrabold leading-tight tracking-tight text-gray-900 dark:text-white',
                    'text-4xl md:text-5xl lg:text-6xl' => $isSplit,
                    'text-4xl md:text-6xl lg:text-7xl' => ! $isSplit,
                ])>
                    {{ $title }}
                </h1>
                <p @class([
                    'mt-6 text-lg text-gray-600 dark:text-gray-400 md:text-xl',
                    'max-w-xl' => $isSplit,
                    'mx-auto max-w-2xl' => ! $isSplit,
                ])>
                    {{ $description }}
                </p>
                <div @class([
                    'flex flex-col gap-4 sm:flex-row',
                    'mt-8 sm:justify-center lg:justify-start' => $isSplit,
                    'mt-10 items-center justify-center' => ! $isSplit,
                ])>
                    {{ $actions ?? '' }}
                </div>
            </div>

            @if ($isSplit && ($image || isset($visual)))
                <div class="flex justify-center lg:justify-end">
                    @isset($visual)
                        {{ $visual }}
                    @else
                        <img
                            src="{{ $image }}"
                            alt="{{ $imageAlt }}"
                            class="max-h-[420px] w-full max-w-md rounded-2xl object-contain drop-shadow-2xl"
                            width="480"
                            height="420"
                        />
                    @endisset
                </div>
            @endif
        </div>
    </div>
</section>
