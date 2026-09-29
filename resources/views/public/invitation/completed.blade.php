<!DOCTYPE html>
<html lang="en" data-invite-theme="{{ $event->inviteTheme()->value }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $event->title }} — Thank you</title>
    <meta name="robots" content="noindex, nofollow">
    <x-favicons />
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link href="https://fonts.bunny.net/css?family=cormorant-garamond:600|figtree:400,600|allura:400|pinyon-script:400&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    @vite(['resources/css/app.css'])
    <style>
        html { @foreach($event->inviteTheme()->cssVariables() as $name => $value) {{ $name }}: {{ $value }}; @endforeach }
    </style>
</head>
<body class="invite-completed">
    <main class="invite-completed__stage">
        <div class="invite-completed__card">
            <p class="invite-completed__kicker">Asante · Thank you</p>
            @if($event->isCoupleEvent() && filled($event->groom_name) && filled($event->bride_name))
                <h1 class="invite-completed__names">{{ $event->groom_name }}<span> &amp; </span>{{ $event->bride_name }}</h1>
            @else
                <h1 class="invite-completed__names">{{ $event->honoree_names ?: $event->title }}</h1>
            @endif
            <p class="invite-completed__date">{{ $event->event_date->format('l, F d, Y') }}</p>
            <div class="invite-completed__divider" aria-hidden="true"></div>
            <p class="invite-completed__message">
                Sherehe hii imekamilika. Asante kwa kuwa nasi na kumbukumbu mzuri kwenu.
            </p>
            <p class="invite-completed__message invite-completed__message--en">
                This celebration has ended. Thank you for being part of it and carry the joy with you.
            </p>
            <div class="invite-completed__actions">
                <a href="{{ route('welcome') }}" class="invite-completed__btn">Rudi Linkadi</a>
            </div>
        </div>
        <p class="text-center text-xs text-gray-400 py-6">
            <span class="mb-1 block font-semibold uppercase tracking-[0.18em] text-brand-600/80">{{ config('seo.motto') }}</span>
            Powered by <a href="https://linkadi.co.tz" target="_blank" class="underline text-brand-600 hover:text-brand-800">Linkadi</a>
        </p>
    </main>
</body>
</html>
