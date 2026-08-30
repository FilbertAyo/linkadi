<!DOCTYPE html>
<html lang="en" data-invite-boot-key="{{ $inviteCode ?? $guest->uuid }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $event->title }} — Invitation</title>
    <meta name="description" content="You are invited to {{ $event->title }}">
    <meta name="robots" content="noindex, nofollow">
    <x-favicons />
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=cormorant-garamond:500,600,700|figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/invite-map.js'])
    <script>
        (() => {
            const key = document.documentElement.getAttribute('data-invite-boot-key');
            try {
                if (key && sessionStorage.getItem('linkadi:invite-ready:' + key) === '1') {
                    document.documentElement.classList.add('invite-sealed');
                    return;
                }
            } catch (_) {}
            document.documentElement.classList.add('invite-booting');
        })();
    </script>
    <style>
        html.invite-booting, html.invite-booting body,
        html.invite-sealed, html.invite-sealed body { overflow: hidden; }
        html.invite-ready .invite-boot,
        html.invite-ready .invite-envelope,
        html.invite-sealed .invite-boot { display: none !important; }
        .invite-boot { position: fixed; inset: 0; z-index: 81; background: #1a0a0a; }
        .invite-envelope { position: fixed; inset: 0; z-index: 80; background: #f2efe9; }
    </style>
    <noscript>
        <style>
            html { overflow: auto !important; }
            .invite-boot,
            .invite-envelope { display: none !important; }
        </style>
    </noscript>
</head>
@php
    $committee = $event->committeeMembers;
    $heads = $committee->where('is_head', true);
    $members = $committee->where('is_head', false);
    $mcs = $event->mcs;
@endphp
<body class="invite-page font-sans antialiased">
    @include('public.invitation.partials.boot')
    @include('public.invitation.partials.envelope')

    <header class="invite-hero {{ $event->poster_url ? 'invite-hero-has-media' : 'invite-hero-empty' }}">
        @if($event->poster_url)
            <x-event-poster :event="$event" class="invite-hero-media" />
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

    <main id="invite-card"
          class="invite-shell space-y-5 pb-6 sm:space-y-6 sm:pb-10 {{ $event->poster_url ? 'invite-card-overlap' : 'py-6 sm:py-10' }}"
          data-status="{{ $guest->checkin_status }}"
          data-party-size="{{ $guest->party_size }}"
          data-arrived-count="{{ $guest->arrived_count }}"
          @isset($inviteCode)
              @unless($event->isSample())
                  data-status-url="{{ route('invitation.short.status', $inviteCode) }}"
              @endunless
          @endisset
          data-checked-in-at="{{ optional($guest->checkIn)->checked_in_at?->toIso8601String() }}">

        <section class="invite-section">
            <div class="mb-6 text-center">
                <div class="mb-3 flex flex-wrap items-center justify-center gap-2">
                    @if($event->event_type)
                        <span class="inline-block rounded-full bg-brand-100 px-3 py-1 text-[11px] font-medium tracking-wide text-brand-700">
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
            </div>

            <p class="invite-kicker text-center">When and where</p>
            <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="rounded-2xl bg-[#f6f1ea] px-4 py-4 text-center">
                    <p class="text-xs uppercase tracking-widest text-gray-500">Date</p>
                    <p class="mt-1 font-medium text-gray-900">{{ $event->event_date->format('l, M d, Y') }}</p>
                </div>
                <div class="rounded-2xl bg-[#f6f1ea] px-4 py-4 text-center">
                    <p class="text-xs uppercase tracking-widest text-gray-500">Time</p>
                    <p class="mt-1 font-medium text-gray-900">{{ $event->event_date->format('h:i A') }}</p>
                </div>
                <div class="rounded-2xl bg-[#f6f1ea] px-4 py-4 text-center">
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

        @if($event->hasDressCode())
        <section class="invite-section">
            <p class="invite-kicker text-center">Dress code</p>
            <h2 class="mt-2 text-center font-serif text-2xl text-gray-900 sm:text-3xl">Colors of the day</h2>
            <div class="mt-6 grid items-center gap-6 lg:grid-cols-2 lg:gap-10">
                @if($event->dress_code_poster_url)
                    <img src="{{ $event->dress_code_poster_url }}" alt="Dress code colors" class="w-full rounded-2xl object-cover max-h-80 lg:max-h-none">
                @endif
                @if($event->dress_code_description)
                    <p class="text-sm leading-relaxed text-gray-600 whitespace-pre-line sm:text-base {{ $event->dress_code_poster_url ? '' : 'text-center lg:col-span-2' }}">{{ $event->dress_code_description }}</p>
                @endif
            </div>
        </section>
        @endif

        @if($event->hasCommittee())
        <section class="invite-section">
            <p class="invite-kicker text-center">Contacts</p>
            <h2 class="mt-2 text-center font-serif text-2xl text-gray-900 sm:text-3xl">{{ $event->committeeLabel() }}</h2>

            @if($heads->isNotEmpty())
                <div class="mt-6 grid gap-3 sm:grid-cols-2">
                    @foreach($heads as $member)
                        <div class="rounded-2xl border border-brand-100 bg-brand-50/60 px-4 py-4 text-center">
                            <p class="text-[10px] font-semibold uppercase tracking-widest text-brand-700">Head contact</p>
                            <p class="mt-1 font-medium text-gray-900">{{ $member->name }}</p>
                            @if($member->phone)
                                <a href="tel:{{ $member->phone }}" class="mt-2 inline-flex min-h-10 items-center rounded-lg bg-white px-3 py-1.5 text-sm font-medium text-brand-700">{{ $member->phone }}</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            @if($members->isNotEmpty())
                <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($members as $member)
                        <div class="rounded-2xl bg-[#f6f1ea] px-4 py-4 text-center">
                            <p class="font-medium text-gray-900">{{ $member->name }}</p>
                            @if($member->phone)
                                <a href="tel:{{ $member->phone }}" class="mt-2 inline-flex min-h-10 items-center text-sm font-medium text-brand-700">{{ $member->phone }}</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
        @endif

        @if($event->hasMcs())
        <section class="invite-section">
            <p class="invite-kicker text-center">Your host</p>
            <h2 class="mt-2 text-center font-serif text-2xl text-gray-900 sm:text-3xl">{{ $mcs->count() === 1 ? 'Master of ceremonies' : 'Masters of ceremonies' }}</h2>
            @if($mcs->count() === 1)
                @php $mc = $mcs->first(); @endphp
                <article class="mt-6 flex flex-col items-center gap-5 text-center md:flex-row md:items-center md:text-left">
                    <div class="h-56 w-56 overflow-hidden rounded-full bg-brand-600/10 shrink-0 sm:h-64 sm:w-64 md:h-72 md:w-72">
                        @if($mc->photo_url)
                            <img src="{{ $mc->photo_url }}" alt="{{ $mc->name }}" class="h-full w-full object-cover">
                        @else
                            <div class="flex h-full w-full items-center justify-center font-serif text-3xl text-brand-700 md:text-4xl">{{ $mc->initials() }}</div>
                        @endif
                    </div>
                    <div class="min-w-0">
                        @if($mc->tag)
                            <span class="inline-flex rounded-full bg-brand-600 px-2.5 py-0.5 text-[11px] font-medium text-white">{{ $mc->tag }}</span>
                        @endif
                        <h3 class="mt-2 font-serif text-xl text-gray-900">{{ $mc->name }}</h3>
                        @if($mc->description)
                            <p class="mt-2 text-sm leading-relaxed text-gray-600 whitespace-pre-line">{{ $mc->description }}</p>
                        @endif
                        @include('public.invitation.partials.mc-socials', ['mc' => $mc, 'align' => 'start'])
                    </div>
                </article>
            @else
                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    @foreach($mcs as $mc)
                        <article class="flex flex-col items-center rounded-2xl bg-[#f6f1ea] p-5 text-center">
                            <div class="h-44 w-44 overflow-hidden rounded-full bg-brand-600/10 md:h-56 md:w-56">
                                @if($mc->photo_url)
                                    <img src="{{ $mc->photo_url }}" alt="{{ $mc->name }}" class="h-full w-full object-cover">
                                @else
                                    <div class="flex h-full w-full items-center justify-center font-serif text-2xl text-brand-700 md:text-3xl">{{ $mc->initials() }}</div>
                                @endif
                            </div>
                            @if($mc->tag)
                                <span class="mt-4 inline-flex rounded-full bg-brand-600 px-2.5 py-0.5 text-[11px] font-medium text-white">{{ $mc->tag }}</span>
                            @endif
                            <h3 class="mt-2 font-serif text-xl text-gray-900">{{ $mc->name }}</h3>
                            @if($mc->description)
                                <p class="mt-2 text-sm leading-relaxed text-gray-600 whitespace-pre-line">{{ $mc->description }}</p>
                            @endif
                            @include('public.invitation.partials.mc-socials', ['mc' => $mc, 'align' => 'center'])
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
        @endif

        <div data-welcome-panel
             class="{{ ($guest->isCheckedIn() || $guest->isPartiallyCheckedIn()) ? '' : 'hidden' }}"
             role="status">
            @php
                $firstName = trim(explode(' ', trim($guest->full_name ?? ''))[0] ?? '');
                $checkedInAt = optional($guest->checkIn)->checked_in_at;
            @endphp

            @if($guest->isCheckedIn())
                <div class="invite-section text-center">
                    <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-emerald-600 text-white mb-2 shadow-sm" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                    </div>
                    <p class="text-sm uppercase tracking-widest text-emerald-700">You're in</p>
                    <p class="mt-1 text-xl font-semibold text-gray-900">
                        @if($firstName !== '')Karibu, {{ $firstName }}!@else Karibu!@endif
                    </p>
                    <p class="mt-1 text-xs text-gray-500">
                        @if($checkedInAt)
                            Checked in at <time data-checked-in-time datetime="{{ $checkedInAt->toIso8601String() }}">{{ $checkedInAt->timezone(config('app.timezone'))->format('h:i A') }}</time>
                        @else
                            Enjoy the event
                        @endif
                    </p>
                </div>
            @elseif($guest->isPartiallyCheckedIn())
                <div class="invite-section text-center">
                    <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-amber-500 text-white mb-2 shadow-sm" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M22 11h-6"></path>
                        </svg>
                    </div>
                    <p class="text-sm uppercase tracking-widest text-amber-700">Partial check-in</p>
                    <p class="mt-1 text-xl font-semibold text-gray-900">
                        {{ $guest->arrived_count }} of {{ $guest->party_size }} arrived
                    </p>
                    <p class="mt-1 text-xs text-gray-600">
                        {{ $guest->remaining_count }} remaining — the same QR can still be scanned for the rest of your party.
                    </p>
                </div>
            @endif
        </div>

        @if($guest->qrCode && $guest->qrCode->qr_image_path)
        <div id="invite-entry-pass"
             data-entry-pass
             class="invite-section text-center {{ $guest->isCheckedIn() ? 'hidden' : '' }}">
            <p class="invite-kicker">Your entry pass</p>
            <div class="relative mx-auto mt-6 inline-block">
                @if($guest->guest_category)
                    <span class="absolute left-1/2 top-0 z-10 -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-600 px-3 py-1 text-xs font-semibold text-white shadow-sm">{{ $guest->guest_category }}</span>
                @endif
                <img src="{{ asset('storage/' . $guest->qrCode->qr_image_path) }}" alt="QR Code" class="h-44 w-44 rounded-2xl border border-gray-100 bg-white p-2 shadow-sm sm:h-48 sm:w-48">
            </div>
            <p class="mt-3 text-xs tracking-widest text-gray-400">{{ $guest->guest_code }}</p>
            <p class="mt-1 text-sm text-gray-500">Show this QR code at the entrance</p>
        </div>
        @endif

        @if($event->hasLocationMap() && $event->locationMapQuery())
        <section class="invite-section invite-section-flush">
            <div
                id="invite-venue-map"
                class="invite-map"
                data-query="{{ $event->locationMapQuery() }}"
                role="img"
                aria-label="Map of {{ $event->venue }}"
            ></div>
            <div class="p-4 sm:p-5">
                <a href="{{ $event->location_map_url ?: $event->locationMapEmbedUrl() }}" target="_blank" rel="noopener" class="flex min-h-12 w-full items-center justify-center rounded-xl bg-brand-600 px-4 py-3 text-center text-sm font-semibold text-white transition-colors hover:bg-brand-700">
                    View venue on map
                </a>
            </div>
        </section>
        @endif

        @if($event->isRsvpEnabled())
        <section class="invite-section">
            @if($guest->rsvp && $guest->rsvp->responded_at)
                <p class="invite-kicker text-center">Your RSVP</p>
                <div class="mt-4 text-center">
                    <span class="inline-block px-4 py-2 text-sm font-medium rounded-full {{ $guest->rsvp->status->badgeColor() }}">
                        {{ $guest->rsvp->status->label() }}
                    </span>
                    @if($guest->rsvp->message)
                        <p class="mt-3 text-sm text-gray-600 italic">"{{ $guest->rsvp->message }}"</p>
                    @endif
                    <p class="mt-3 text-xs text-gray-400">Thank you — your response has been recorded.</p>
                </div>
            @else
                @php
                    $rsvpAction = isset($inviteCode)
                        ? route('invitation.short.rsvp', $inviteCode)
                        : URL::signedRoute('invitation.rsvp', ['event' => $event->slug, 'guest' => $guest->uuid, 'token' => $token], now()->addYear());
                @endphp

                <form method="POST" action="{{ $rsvpAction }}">
                    @csrf
                    @if(!isset($inviteCode))
                        <input type="hidden" name="guest" value="{{ $guest->uuid }}">
                        <input type="hidden" name="token" value="{{ $token }}">
                    @endif
                    <p class="text-sm font-medium text-gray-700 mb-3 text-center">Will you attend?</p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 mb-4">
                        @foreach(App\Enums\RsvpStatus::cases() as $status)
                        <label class="rsvp-option cursor-pointer block relative">
                            <input type="radio" name="status" value="{{ $status->value }}" @checked(old('status') === $status->value) required>
                            <span class="rsvp-label">{{ $status->label() }}</span>
                        </label>
                        @endforeach
                    </div>
                    @error('status')<p class="text-red-500 text-xs mb-2 text-center">{{ $message }}</p>@enderror
                    <textarea name="message" rows="2" placeholder="Optional message..." class="w-full px-3 py-2 border rounded-lg text-sm mb-3">{{ old('message') }}</textarea>
                    <button type="submit" class="w-full min-h-12 py-3 bg-brand-600 text-white rounded-xl font-medium hover:bg-brand-700 transition-colors">
                        Submit RSVP
                    </button>
                </form>
            @endif
        </section>
        @endif

        @if(session('success'))
            <p class="text-center text-green-600 text-sm font-medium">{{ session('success') }}</p>
        @endif
        @if(session('error'))
            <p class="text-center text-red-600 text-sm">{{ session('error') }}</p>
        @endif
    </main>

    <p class="text-center text-xs text-gray-400 px-4 pb-8">
        <span class="mb-1 block font-semibold uppercase tracking-[0.18em] text-brand-600/80">{{ config('seo.motto') }}</span>
        Powered by <a href="https://linkadi.co.tz" target="_blank" class="underline text-brand-600 hover:text-brand-800">Linkadi</a>
    </p>

    @if($guest->qrCode && $guest->qrCode->qr_image_path && ! $guest->isCheckedIn())
        <a href="#invite-entry-pass" class="invite-pass-jump" data-invite-pass-jump aria-label="Jump to your entry pass">
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                <path d="M14 14h3v3h-3zM20 14v6M14 20h3"></path>
            </svg>
            <span>Entry<br>pass</span>
        </a>
    @endif

    @include('public.invitation.partials.scripts')
</body>
</html>
