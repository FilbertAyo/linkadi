<header class="invite-hero {{ $event->poster_url ? 'invite-hero-has-media' : 'invite-hero-empty' }}">
    @if($event->poster_url)
        <x-event-poster :event="$event" class="invite-hero-media" preload="metadata" />
    @else
        <img src="{{ $event->invite_icon_url }}" alt="" class="invite-hero-fallback">
    @endif
    <div class="invite-hero-overlay"></div>
    <div class="invite-hero-content">
        <div class="invite-shell text-center text-white">
            @unless($event->poster_url)
                <p class="invite-hero-title">{{ $event->title }}</p>
            @endunless
            @if($event->status !== \App\Enums\EventStatus::Completed)
                <div id="invite-countdown" data-starts-at="{{ $event->event_date->toIso8601String() }}">
                    <div data-countdown-units class="mx-auto grid max-w-md grid-cols-4 gap-2 sm:gap-4">
                        @foreach (['days' => 'Days', 'hours' => 'Hrs', 'minutes' => 'Min', 'seconds' => 'Sec'] as $unit => $label)
                            <div class="rounded-2xl bg-white/10 px-2 py-3 backdrop-blur-sm">
                                <p class="font-serif text-2xl tabular-nums leading-none sm:text-3xl" data-unit="{{ $unit }}">0</p>
                                <p class="mt-1 text-[10px] uppercase tracking-widest text-white/70">{{ $label }}</p>
                            </div>
                        @endforeach
                    </div>
                    <p data-countdown-live class="hidden text-xs uppercase tracking-widest text-white/80">Happening now</p>
                </div>
            @endif
            @if($event->poster_url)
                <a href="#invite-card" class="invite-scroll-hint" data-invite-scroll-hint>
                    <span class="invite-scroll-mouse" aria-hidden="true">
                        <span class="invite-scroll-wheel"></span>
                    </span>
                    <span>Scroll</span>
                </a>
            @endif
        </div>
    </div>
</header>
