@php
    $hasPoster = $event->hasImagePoster();
    $namedPosterUrl = ($hasPoster && filled($inviteCode ?? null) && $event->posterGuestNameLayout())
        ? route('invitation.short.poster', $inviteCode)
        : null;
@endphp
<header class="invite-hero {{ $hasPoster ? 'invite-hero-has-media' : 'invite-hero-empty' }}">
    @if($namedPosterUrl)
        <img src="{{ $namedPosterUrl }}" alt="{{ $event->title }}" class="invite-hero-media" loading="eager" decoding="async">
    @elseif($hasPoster)
        <x-event-poster :event="$event" class="invite-hero-media" loading="eager" decoding="async" />
    @else
        <img src="{{ $event->invite_icon_url }}" alt="" class="invite-hero-fallback" loading="eager" decoding="async">
    @endif
    <div class="invite-hero-overlay"></div>
    <div class="invite-hero-content">
        <div class="invite-shell text-center text-white">
            @unless($hasPoster)
                <p class="invite-hero-title">{{ $event->title }}</p>
            @endunless
            @if($event->status !== \App\Enums\EventStatus::Completed)
                <div id="invite-countdown" data-starts-at="{{ $event->event_date->toIso8601String() }}">
                    <div data-countdown-units class="mx-auto grid max-w-md grid-cols-4 gap-2 sm:gap-4">
                        @foreach (['days' => ['Days','Siku'], 'hours' => ['Hrs','Saa'], 'minutes' => ['Min','Dak'], 'seconds' => ['Sec','Sek']] as $unit => $labels)
                            <div class="rounded-2xl bg-white/10 px-2 py-3 backdrop-blur-sm">
                                <p class="font-serif text-2xl tabular-nums leading-none sm:text-3xl" data-unit="{{ $unit }}">0</p>
                                <p class="mt-1 text-[10px] uppercase tracking-widest text-white/70">{{ $labels[0] }}<span class="mx-1 opacity-60">·</span>{{ $labels[1] }}</p>
                            </div>
                        @endforeach
                    </div>
                    <p data-countdown-live class="hidden text-xs uppercase tracking-widest text-white/80">Happening now · Inaanza sasa</p>
                </div>
            @endif
            @if($hasPoster)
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
