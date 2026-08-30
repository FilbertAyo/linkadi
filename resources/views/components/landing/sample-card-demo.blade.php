@props([
    'names' => 'Mr. LINKADI & Mrs. LINKADI',
    'type' => 'Wedding',
    'honoreeLabel' => 'Couple',
    'date' => 'Saturday, Jun 20, 2027',
    'time' => '4:00 PM',
    'venue' => 'Hyatt Regency, Dar es Salaam',
    'guest' => 'Honoured Guest',
    'category' => 'Double',
    'guestCode' => null,
    'icon' => null,
    'poster' => null,
    'qr' => null,
    'description' => 'Join us for the ceremony and reception as we begin this new chapter together.',
    'sms' => 'Habari Amina, hii ni mfano wa invitation ya Linkadi.',
])

@php
    $iconUrl = $icon ?: asset('images/events/wedding.svg');
    $guestFirst = explode(' ', trim((string) $guest))[0] ?: 'Guest';
@endphp

<div {{ $attributes->class(['sample-card-demo w-full max-w-[280px] sm:max-w-[300px]']) }} data-sample-card-demo data-stage="idle" aria-hidden="true">
    <div class="sample-phone">
        <div class="sample-phone-notch"></div>
        <div class="sample-phone-screen">
            <div class="sample-demo-lock" data-demo-lock>
                <p class="sample-demo-clock" data-demo-clock>9:41</p>
                <p class="sample-demo-lock-date">Saturday</p>

                <div class="sample-demo-notification" data-demo-notification>
                    <div class="sample-demo-notification-row">
                        <span class="sample-demo-notification-mark">L</span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-[11px] font-semibold text-gray-900">LINKADI</p>
                                <p class="text-[10px] text-gray-400">now</p>
                            </div>
                            <p class="mt-0.5 truncate text-[11px] leading-snug text-gray-600">{{ $sms }}</p>
                        </div>
                    </div>
                    <span class="sample-demo-tap" data-demo-tap></span>
                </div>
            </div>

            <div class="sample-demo-invite" data-demo-invite>
                <div class="sample-demo-invite-scroll" data-demo-invite-scroll>
                    @if ($poster)
                        <img src="{{ $poster }}" alt="" class="h-36 w-full object-cover object-top" width="300" height="144" decoding="async" fetchpriority="high">
                    @else
                        <div class="relative flex h-36 items-center justify-center bg-gradient-to-br from-brand-600 to-brand-900 px-4 text-center">
                            <img src="{{ $iconUrl }}" alt="" class="absolute inset-0 h-full w-full object-contain p-8 opacity-20 brightness-0 invert" width="120" height="120" decoding="async">
                            <div class="relative">
                                <p class="text-[9px] font-semibold uppercase tracking-[0.22em] text-white/80">You are invited</p>
                                <p class="mt-1 font-serif text-lg leading-tight text-white">{{ $names }}</p>
                            </div>
                        </div>
                    @endif

                    <div class="space-y-3 bg-white px-3.5 pb-8 pt-4">
                        <div class="text-center">
                            <span class="inline-block rounded-full bg-brand-100 px-2 py-0.5 text-[9px] font-medium leading-none text-brand-700">{{ $type }}</span>
                            <p class="mt-2 text-[10px] font-semibold uppercase tracking-[0.2em] text-brand-600">You are invited</p>
                            <p class="mt-1 text-sm font-bold leading-snug text-gray-900">{{ $names }}</p>
                            <p class="mt-0.5 text-xs text-gray-600">{{ $guest }}</p>
                            <p class="mt-0.5 text-[11px] font-medium text-brand-600">{{ $category }}</p>
                        </div>

                        <div class="space-y-1.5 border-y border-gray-100 py-3 text-[11px]">
                            <div class="flex justify-between gap-3">
                                <span class="text-gray-500">{{ $honoreeLabel }}</span>
                                <span class="text-right font-medium text-gray-900">{{ $names }}</span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-gray-500">Date</span>
                                <span class="font-medium text-gray-900">{{ $date }}</span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-gray-500">Time</span>
                                <span class="font-medium text-gray-900">{{ $time }}</span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-gray-500">Venue</span>
                                <span class="text-right font-medium text-gray-900">{{ $venue }}</span>
                            </div>
                        </div>

                        <div class="rounded-lg bg-gray-50 px-3 py-3 text-center" data-demo-qr>
                            <p class="text-[10px] font-medium text-gray-700">Your Entry Pass</p>
                            @if ($qr)
                                <img src="{{ $qr }}" alt="" class="sample-demo-qr-img mx-auto mt-2" width="88" height="88" decoding="async">
                            @else
                                <div class="sample-demo-qr mx-auto mt-2" aria-hidden="true"></div>
                            @endif
                            @if ($guestCode)
                                <p class="mt-1.5 text-[10px] font-medium tracking-wide text-gray-500">{{ $guestCode }}</p>
                            @endif
                            <p class="mt-1 text-[10px] text-gray-400">Show this QR at the entrance</p>
                        </div>

                        <p class="sample-demo-description text-center text-[11px] leading-relaxed text-gray-600 whitespace-pre-line">{{ $description }}</p>

                        <div class="rounded-lg bg-brand-600 px-3 py-2 text-center text-[11px] font-medium text-white">
                            Will you attend?
                        </div>
                    </div>
                </div>
            </div>

            <div class="sample-demo-scanner" data-demo-scanner>
                <div class="sample-scanner-phone">
                    <div class="sample-scanner-notch"></div>
                    <div class="sample-scanner-screen">
                        <p class="sample-scanner-label">Scan guest</p>
                        <div class="sample-scanner-finder">
                            @if ($qr)
                                <img src="{{ $qr }}" alt="" class="sample-demo-qr-img sample-scanner-qr" width="88" height="88" decoding="async">
                            @else
                                <div class="sample-demo-qr sample-scanner-qr" aria-hidden="true"></div>
                            @endif
                            <span class="sample-scanner-corner sample-scanner-corner--tl"></span>
                            <span class="sample-scanner-corner sample-scanner-corner--tr"></span>
                            <span class="sample-scanner-corner sample-scanner-corner--bl"></span>
                            <span class="sample-scanner-corner sample-scanner-corner--br"></span>
                            <span class="sample-scanner-beam"></span>
                        </div>
                        <div class="sample-scanner-success">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" width="22" height="22" aria-hidden="true">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <div class="sample-demo-checkin" data-demo-checkin>
                <div class="sample-demo-checkin-card">
                    <div class="sample-demo-checkin-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" width="22" height="22">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                    </div>
                    <p class="sample-demo-checkin-kicker">Karibu!</p>
                    <p class="sample-demo-checkin-name">Welcome, {{ $guestFirst }}</p>
                    <p class="sample-demo-checkin-sub">You're all checked in</p>
                </div>
            </div>

            <div class="sample-demo-events" data-demo-events>
                <div class="sample-demo-events-card">
                    <p class="sample-demo-events-kicker">Events we hold</p>
                    <ul class="sample-demo-events-list">
                        @foreach (['Wedding', 'Kitchen party', 'Send-Offs', 'Corporate', 'All Other'] as $eventType)
                            <li class="sample-demo-events-item">
                                <span class="sample-demo-events-check" aria-hidden="true">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" width="20" height="20">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                </span>
                                <span class="sample-demo-events-name">{{ $eventType }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
