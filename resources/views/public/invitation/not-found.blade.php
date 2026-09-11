<!DOCTYPE html>
<html lang="en" data-invite-theme="burgundy">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Invitation not available — Linkadi</title>
    <meta name="robots" content="noindex, nofollow">
    <x-favicons />
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link href="https://fonts.bunny.net/css?family=cormorant-garamond:600|figtree:400,600&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    @vite(['resources/css/app.css'])
</head>
<body class="invite-not-found">
    <main class="invite-not-found__stage">
        <div class="invite-not-found__logo">
            <img src="{{ asset('images/logo-white.svg') }}" alt="Linkadi" width="180" height="68">
        </div>
        <div class="invite-not-found__card">
            @if(($reason ?? 'invalid') === 'unavailable')
                <p class="invite-not-found__kicker">Mwaliko haujawa tayari</p>
                <h1 class="invite-not-found__title">This invitation is not yet available.</h1>
                <p class="invite-not-found__body">
                    Mwenyeji wa tukio hajakamilisha maandalizi. Tafadhali jaribu tena baadaye au wasiliana naye kwa taarifa zaidi.
                </p>
                <p class="invite-not-found__body-en">
                    The host has not published this invitation yet. Please try again later, or ask them to resend your card.
                </p>
            @else
                <p class="invite-not-found__kicker">Mwaliko haujapatikana</p>
                <h1 class="invite-not-found__title">We couldn't find this invitation.</h1>
                <p class="invite-not-found__body">
                    Kiungo unachokitumia si sahihi au kimekwisha muda. Mwaliko wa Linkadi huanza na <code>/g/</code> ukifuatiwa na herufi na namba (mfano <code>/g/ABC23XYZ45</code>).
                </p>
                <p class="invite-not-found__body-en">
                    The link you followed is not valid or has expired. Ask the host to resend your card on WhatsApp or SMS.
                </p>
            @endif
            <div class="invite-not-found__actions">
                <a href="https://wa.me/255783519451?text={{ urlencode('Habari, sikuweza kufungua mwaliko wangu wa Linkadi. Naomba msaada.') }}" class="invite-not-found__btn invite-not-found__btn--primary" target="_blank" rel="noopener">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                    <span>Wasiliana kwa WhatsApp</span>
                </a>
                <a href="{{ route('welcome') }}" class="invite-not-found__btn invite-not-found__btn--ghost">
                    Rudi Linkadi
                </a>
            </div>
        </div>
    </main>
</body>
</html>
