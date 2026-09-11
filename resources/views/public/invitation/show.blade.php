<!DOCTYPE html>
<html lang="en"
      data-invite-theme="{{ $event->inviteTheme()->value }}"
      data-invite-boot-key="{{ $inviteCode ?? $guest->uuid }}"
      @if(! empty($fastReveal)) data-invite-fast-reveal="1" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $event->title }} — Invitation</title>
    <meta name="description" content="You are invited to {{ $event->title }}">
    <meta name="robots" content="noindex, nofollow">
    <x-favicons />
    {{-- Trimmed to two families + a script for the envelope: 4 faces total (was 38). --}}
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link rel="preload" as="style" href="https://fonts.bunny.net/css?family=cormorant-garamond:600|figtree:400,600|allura:400&display=swap">
    <link href="https://fonts.bunny.net/css?family=cormorant-garamond:600|figtree:400,600|allura:400&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.bunny.net/css?family=cormorant-garamond:600|figtree:400,600|allura:400&display=swap" rel="stylesheet"></noscript>
    @vite(['resources/css/app.css'])
    <script>
        (() => {
            const root = document.documentElement;
            const key = root.getAttribute('data-invite-boot-key');
            const fastReveal = root.hasAttribute('data-invite-fast-reveal');
            const OPENED_KEY = key ? 'linkadi:invite-opened:' + key : '';
            const READY_KEY = key ? 'linkadi:invite-ready:' + key : '';

            // Skip the envelope entirely on return visits (persist across reloads).
            try {
                if (OPENED_KEY && localStorage.getItem(OPENED_KEY) === '1') {
                    root.classList.add('invite-ready');
                    return;
                }
            } catch (_) {}

            // Skip boot when this session already showed it (soft reload / RSVP redirect).
            try {
                if (READY_KEY && sessionStorage.getItem(READY_KEY) === '1') {
                    root.classList.add('invite-sealed');
                    return;
                }
            } catch (_) {}

            if (fastReveal) {
                root.classList.add('invite-sealed');
                return;
            }

            root.classList.add('invite-booting');
        })();
    </script>
    <style>
        html {
            @foreach($event->inviteTheme()->cssVariables() as $name => $value)
                {{ $name }}: {{ $value }};
            @endforeach
        }
        html.invite-booting, html.invite-booting body,
        html.invite-sealed, html.invite-sealed body { overflow: hidden; }
        html.invite-ready .invite-boot,
        html.invite-ready .invite-envelope,
        html.invite-sealed .invite-boot { display: none !important; }
        .invite-boot {
            position: fixed;
            inset: 0;
            z-index: 81;
            background:
                radial-gradient(ellipse at 50% 28%, color-mix(in srgb, var(--invite-accent) 52%, transparent), transparent 58%),
                linear-gradient(180deg,
                    color-mix(in srgb, var(--invite-boot-from) 72%, transparent) 0%,
                    color-mix(in srgb, var(--invite-boot-mid) 68%, transparent) 48%,
                    color-mix(in srgb, var(--invite-boot-to) 75%, transparent) 100%);
            backdrop-filter: blur(2px);
        }
        .invite-envelope { position: fixed; inset: 0; z-index: 80; background: var(--invite-accent-deep); }
        html[data-invite-fast-reveal="1"].invite-sealed .invite-envelope {
            background:
                radial-gradient(ellipse at 50% 46%, color-mix(in srgb, var(--invite-accent) 42%, var(--invite-accent-deep)) 0%, var(--invite-accent-deep) 58%, var(--invite-boot-from) 100%);
        }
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
<body class="invite-page font-sans antialiased" data-invite-theme="{{ $event->inviteTheme()->value }}">
    @include('public.invitation.partials.boot')
    @include('public.invitation.partials.envelope')
    @include('public.invitation.partials.hero')

    <main id="invite-card"
          class="invite-shell space-y-5 pb-6 sm:space-y-6 sm:pb-10 {{ $event->hasImagePoster() ? 'invite-card-overlap' : 'py-6 sm:py-10' }}"
          data-invite-main
          data-status="{{ $guest->checkin_status }}"
          data-party-size="{{ $guest->party_size }}"
          data-arrived-count="{{ $guest->arrived_count }}"
          @isset($inviteCode)
              @unless($event->isSample())
                  data-status-url="{{ route('invitation.short.status', $inviteCode) }}"
              @endunless
          @endisset
          data-checked-in-at="{{ optional($guest->checkIn)->checked_in_at?->toIso8601String() }}">

        @include('public.invitation.partials.intro')
        @include('public.invitation.partials.program')
        @include('public.invitation.partials.seating')
        @include('public.invitation.partials.dress-code')
        @include('public.invitation.partials.committee')
        @include('public.invitation.partials.mcs')
        @include('public.invitation.partials.welcome')
        @include('public.invitation.partials.entry-pass')
        @include('public.invitation.partials.map')
        @include('public.invitation.partials.rsvp')

        @if(session('error'))
            <p class="text-center text-red-600 text-sm" role="alert">{{ session('error') }}</p>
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
    @vite(['resources/js/invite-map.js'])
</body>
</html>
