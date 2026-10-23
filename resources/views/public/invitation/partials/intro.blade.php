<section class="invite-section" data-invite-reveal data-delay="1">
    <div class="text-center">
        <div class="flex flex-wrap items-center justify-center gap-2">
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

        @if($event->honoree_names && $event->title !== $event->honoree_names)
            <p class="mt-4 text-sm text-gray-500 sm:text-base">{{ $event->title }}</p>
        @endif

        <h1 class="invite-names mt-3">
            {{ $event->honoree_names ?: $event->title }}
        </h1>

        <div class="invite-intro-divider mx-auto mt-6" aria-hidden="true"><span></span></div>

        <p class="invite-guest mt-4">{{ $guest->full_name }}</p>
        <p class="invite-kicker mt-1">You are invited</p>
        @if($guest->isFamilyCard())
            <p class="mt-3 text-sm font-medium text-gray-700">Family card</p>
            <p class="mt-1 text-sm text-gray-600">{{ $guest->party_size }} {{ \Illuminate\Support\Str::plural('guest', $guest->party_size) }}</p>
        @endif

        @if($event->hasHostNote())
            <p class="invite-note mx-auto mt-5 max-w-xl whitespace-pre-line">{{ $event->host_note }}</p>
        @endif
    </div>

    <div class="mt-8 border-t border-gray-100 pt-7">
        <p class="invite-kicker text-center">Lini na wapi · When and where</p>
        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="invite-panel rounded-2xl px-4 py-4 text-center">
                <p class="text-xs uppercase tracking-widest text-gray-500">Tarehe · Date</p>
                <p class="mt-1 font-medium text-gray-900">{{ $event->event_date->format('l, M d, Y') }}</p>
            </div>
            <div class="invite-panel rounded-2xl px-4 py-4 text-center">
                <p class="text-xs uppercase tracking-widest text-gray-500">Muda · Time</p>
                <p class="mt-1 font-medium text-gray-900">{{ $event->event_date->format('h:i A') }}</p>
            </div>
            <div class="invite-panel rounded-2xl px-4 py-4 text-center">
                <p class="text-xs uppercase tracking-widest text-gray-500">Mahali · Venue</p>
                <p class="mt-1 font-medium text-gray-900">{{ $event->venue }}</p>
            </div>
        </div>

        @isset($inviteCode)
            @php
                $googleUrl = 'https://calendar.google.com/calendar/render?'.http_build_query([
                    'action' => 'TEMPLATE',
                    'text' => $event->title,
                    'dates' => $event->event_date->clone()->utc()->format('Ymd\THis\Z').'/'.$event->event_date->clone()->addHours(4)->utc()->format('Ymd\THis\Z'),
                    'details' => $event->description ?: 'You are invited to '.$event->title.'.',
                    'location' => $event->venue,
                ]);
                $icsUrl = route('invitation.short.ics', $inviteCode);
            @endphp
            <div class="mt-5 flex flex-wrap items-center justify-center gap-2">
                <a href="{{ $googleUrl }}" target="_blank" rel="noopener" class="invite-cal-btn" aria-label="Add to Google Calendar">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span>Google Calendar</span>
                </a>
                <a href="{{ $icsUrl }}" class="invite-cal-btn" aria-label="Download Apple / Outlook calendar file">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <span>Apple / Outlook (.ics)</span>
                </a>
            </div>
        @endisset
    </div>
</section>

@if($event->description)
    <section class="invite-section text-center" data-invite-reveal data-delay="2">
        <img src="{{ $event->invite_icon_url }}" alt="" class="mx-auto h-28 w-auto max-w-[70%] object-contain sm:h-32">
        <p class="invite-description mx-auto mt-6 max-w-2xl whitespace-pre-line">{{ $event->description }}</p>
    </section>
@endif
