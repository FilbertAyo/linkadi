<section class="invite-section" data-invite-reveal data-delay="1">
    <div class="mb-6 text-center">
        <div class="mb-3 flex flex-wrap items-center justify-center gap-2">
            @if($event->event_type)
                <span class="invite-chip px-3 py-1 text-[11px] font-medium tracking-wide">
                    {{ $event->typeLabel() }}
                </span>
            @endif
            @if($event->isSample())
                <span class="inline-block rounded-full bg-gray-100 px-3 py-1 text-[11px] font-medium tracking-wide text-gray-600">
                    Sample
                </span>
            @endif
        </div>
        <p class="invite-kicker">You are invited</p>
        <h1 class="mt-2 font-serif text-3xl leading-tight text-gray-900 sm:text-4xl">
            {{ $event->honoree_names ?: $event->title }}
        </h1>
        @if($event->honoree_names && $event->title !== $event->honoree_names)
            <p class="mt-2 text-sm text-gray-500 sm:text-base">{{ $event->title }}</p>
        @endif
        <p class="mt-3 text-base font-medium text-gray-800 sm:text-lg">{{ $guest->full_name }}</p>
        @if($event->hasHostNote())
            <p class="mx-auto mt-4 max-w-xl text-sm leading-relaxed text-gray-600 whitespace-pre-line sm:text-base">{{ $event->host_note }}</p>
        @endif
    </div>

    <p class="invite-kicker text-center">When and where</p>
    <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="invite-panel rounded-2xl px-4 py-4 text-center">
            <p class="text-xs uppercase tracking-widest text-gray-500">Date</p>
            <p class="mt-1 font-medium text-gray-900">{{ $event->event_date->format('l, M d, Y') }}</p>
        </div>
        <div class="invite-panel rounded-2xl px-4 py-4 text-center">
            <p class="text-xs uppercase tracking-widest text-gray-500">Time</p>
            <p class="mt-1 font-medium text-gray-900">{{ $event->event_date->format('h:i A') }}</p>
        </div>
        <div class="invite-panel rounded-2xl px-4 py-4 text-center">
            <p class="text-xs uppercase tracking-widest text-gray-500">Venue</p>
            <p class="mt-1 font-medium text-gray-900">{{ $event->venue }}</p>
        </div>
    </div>

    @if($event->description)
        <div class="mt-6 border-t border-gray-100 pt-6 text-center">
            <img src="{{ $event->invite_icon_url }}" alt="" class="mx-auto h-48 w-auto object-contain sm:h-48">
            <p class="mt-4 text-sm leading-relaxed text-gray-600 whitespace-pre-line sm:text-base">{{ $event->description }}</p>
        </div>
    @endif
</section>
