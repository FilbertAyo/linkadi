@props([
    'stats' => [],
])

<section class="bg-black py-16 text-white md:py-24" aria-label="Linkadi statistics">
    <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
        <dl class="grid grid-cols-1 divide-y divide-white/15 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
            @foreach ($stats as $stat)
                <div @class([
                    'flex flex-col items-center px-6 py-8 text-center sm:py-0',
                    'first:pt-0 last:pb-0 sm:first:pl-0 sm:last:pr-0',
                ])>
                    <dd class="text-4xl font-bold tracking-tight text-white">{{ $stat['value'] }}</dd>
                    <dt class="mt-2 text-sm font-semibold text-white">{{ $stat['label'] }}</dt>
                    @if (! empty($stat['description']))
                        <p class="mt-1 text-sm leading-snug text-white/60">{{ $stat['description'] }}</p>
                    @endif
                </div>
            @endforeach
        </dl>
    </div>
</section>
