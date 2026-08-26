<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $event->title }} — Invitation</title>
    <meta name="description" content="You are invited to {{ $event->title }}">
    <meta name="robots" content="noindex, nofollow">
    <x-favicons />
    @vite(['resources/css/app.css'])
    <style>
        .rsvp-option input {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        .rsvp-option .rsvp-label {
            display: block;
            text-align: center;
            padding: 0.75rem 0.5rem;
            font-size: 0.875rem;
            font-weight: 500;
            line-height: 1.25rem;
            border-radius: 0.5rem;
            border: 2px solid #e5e7eb;
            color: #374151;
            background: #fff;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
            user-select: none;
            -webkit-tap-highlight-color: transparent;
        }

        .rsvp-option .rsvp-label:hover {
            border-color: #fca5a5;
        }

        .rsvp-option input:focus-visible + .rsvp-label {
            box-shadow: 0 0 0 3px rgba(142, 22, 22, 0.25);
        }

        .rsvp-option input:checked + .rsvp-label {
            background-color: #8e1616;
            border-color: #8e1616;
            color: #fff;
            box-shadow: 0 4px 10px rgba(142, 22, 22, 0.25);
        }

        /* Scan celebration — a soft overlay + confetti pieces that fire once
           when the guest is scanned in at the venue. Purely presentational,
           lives only on the invitation card page. */
        @keyframes scan-fade-in { from { opacity: 0; transform: scale(0.94); } to { opacity: 1; transform: scale(1); } }
        @keyframes scan-fade-out { from { opacity: 1; } to { opacity: 0; } }
        @keyframes scan-confetti { to { transform: translate3d(var(--tx), 100vh, 0) rotate(var(--tr)); opacity: 0; } }
        @keyframes scan-pulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.06); } }

        .scan-celebration {
            position: fixed; inset: 0; z-index: 60;
            display: flex; align-items: center; justify-content: center;
            pointer-events: none;
        }
        .scan-celebration__backdrop {
            position: absolute; inset: 0;
            background: radial-gradient(circle at 50% 40%, rgba(255,255,255,0.85), rgba(255,255,255,0.4) 55%, transparent 80%);
            animation: scan-fade-in .35s ease-out both;
        }
        .scan-celebration__card {
            position: relative; z-index: 1;
            background: #fff;
            border: 1px solid rgba(16,185,129,0.25);
            box-shadow: 0 20px 40px -20px rgba(16,185,129,0.35), 0 6px 12px -6px rgba(0,0,0,0.1);
            border-radius: 1rem;
            padding: 1.5rem 1.75rem;
            max-width: 20rem;
            text-align: center;
            animation: scan-fade-in .4s cubic-bezier(0.2, 0.9, 0.25, 1.15) both;
        }
        .scan-celebration__icon {
            width: 3rem; height: 3rem;
            border-radius: 9999px;
            background: #059669;
            color: #fff;
            display: inline-flex; align-items: center; justify-content: center;
            margin-bottom: 0.5rem;
            animation: scan-pulse 1.4s ease-in-out infinite;
        }
        .scan-celebration.dismissing .scan-celebration__backdrop,
        .scan-celebration.dismissing .scan-celebration__card { animation: scan-fade-out .4s ease-in both; }

        .scan-confetti {
            position: fixed;
            top: -20px;
            width: 8px; height: 14px;
            border-radius: 2px;
            z-index: 61;
            pointer-events: none;
            animation: scan-confetti linear forwards;
        }

        @media (prefers-reduced-motion: reduce) {
            .scan-celebration__icon { animation: none; }
            .scan-confetti { display: none; }
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="max-w-lg mx-auto pb-8">
        @if($event->poster_url)
            <img src="{{ $event->poster_url }}" alt="{{ $event->title }}" class="w-full h-64 object-cover">
        @else
            <div class="h-48 bg-gradient-to-br from-brand-600 to-brand-800 flex items-center justify-center">
                <h1 class="text-white text-2xl font-serif text-center px-4">{{ $event->display_name }}</h1>
            </div>
        @endif

        <div id="invite-card"
             class="bg-white -mt-6 mx-4 rounded-xl shadow-lg p-6 relative"
             data-status="{{ $guest->checkin_status }}"
             data-party-size="{{ $guest->party_size }}"
             data-arrived-count="{{ $guest->arrived_count }}"
             @isset($inviteCode) data-status-url="{{ route('invitation.short.status', $inviteCode) }}" @endisset
             data-checked-in-at="{{ optional($guest->checkIn)->checked_in_at?->toIso8601String() }}">
            <span data-scanned-badge
                  class="absolute top-1.5 right-1.5 inline-flex items-center gap-1 rounded-full text-[7px] font-medium uppercase tracking-wider leading-none px-1.5 py-[3px] {{ $guest->isCheckedIn() ? 'bg-emerald-600 text-white' : ($guest->isPartiallyCheckedIn() ? 'bg-amber-500 text-white' : 'hidden') }}">
                <span class="w-1 h-1 rounded-full bg-white/90"></span>
                <span data-scanned-badge-text>{{ $guest->isCheckedIn() ? 'Scanned' : ($guest->isPartiallyCheckedIn() ? $guest->arrived_count.'/'.$guest->party_size : '') }}</span>
            </span>

            @if($event->status !== \App\Enums\EventStatus::Completed)
            <div id="invite-countdown" class="mb-5 text-center" data-starts-at="{{ $event->event_date->toIso8601String() }}">
                <div data-countdown-units class="flex justify-center gap-4">
                    <div>
                        <p class="text-lg font-semibold text-brand-600 tabular-nums leading-none" data-unit="days">0</p>
                        <p class="mt-1 text-[10px] uppercase tracking-widest text-gray-400">Days</p>
                    </div>
                    <div>
                        <p class="text-lg font-semibold text-brand-600 tabular-nums leading-none" data-unit="hours">0</p>
                        <p class="mt-1 text-[10px] uppercase tracking-widest text-gray-400">Hrs</p>
                    </div>
                    <div>
                        <p class="text-lg font-semibold text-brand-600 tabular-nums leading-none" data-unit="minutes">0</p>
                        <p class="mt-1 text-[10px] uppercase tracking-widest text-gray-400">Min</p>
                    </div>
                    <div>
                        <p class="text-lg font-semibold text-brand-600 tabular-nums leading-none" data-unit="seconds">0</p>
                        <p class="mt-1 text-[10px] uppercase tracking-widest text-gray-400">Sec</p>
                    </div>
                </div>
                <p data-countdown-live class="hidden text-xs uppercase tracking-widest text-brand-600">Happening now</p>
            </div>
            @endif

            @if($event->event_type)
            <div class="flex justify-center mb-3">
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-medium uppercase tracking-wider {{ $event->event_type->badgeClass() }}">
                    <x-event-type-icon :type="$event->event_type" class="w-3.5 h-3.5" />
                    {{ $event->event_type->label() }}
                </span>
            </div>
            @endif
            <p class="text-center text-brand-600 text-sm uppercase tracking-widest mb-2">You are invited</p>
            <h1 class="text-2xl font-bold text-center text-gray-900 mb-1">{{ $event->title }}</h1>
            <p class="text-center text-gray-600 mb-2">{{ $guest->full_name }}</p>
            @if($guest->guest_category)
            <p class="text-center text-sm text-brand-600 font-medium mb-4">{{ $guest->guest_category }}</p>
            @endif

            <div class="space-y-3 text-sm border-t border-b border-gray-100 py-4 mb-6">
                <div class="flex justify-between"><span class="text-gray-500">Date</span><span class="font-medium">{{ $event->event_date->format('l, M d, Y') }}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Time</span><span class="font-medium">{{ $event->event_date->format('h:i A') }}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Venue</span><span class="font-medium text-right ml-4">{{ $event->venue }}</span></div>
            </div>

            @if($event->location_map_url)
                <a href="{{ $event->location_map_url }}" target="_blank" class="block w-full text-center py-3 mb-4 bg-gray-100 rounded-lg text-brand-600 font-medium hover:bg-gray-200 transition-colors">View Venue on Map</a>
            @endif

            <!-- <a href="{{ route('event.story', $event) }}" class="block w-full text-center py-3 mb-4 border border-brand-200 rounded-lg text-brand-600 font-medium hover:bg-brand-50 transition-colors">View Event Details</a> -->

            @if($event->contact_phones && count($event->contact_phones) > 0)
            <div class="mb-6 flex flex-wrap gap-2 justify-center">
                @foreach($event->contact_phones as $phone)
                <a href="tel:{{ $phone }}" class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-brand-600 bg-brand-50 rounded-lg">{{ $phone }}</a>
                @endforeach
            </div>
            @endif

            {{-- Welcome panel: shown when the guest has been scanned in at the venue.
                 The JS layer replaces this in real time on live polling transitions. --}}
            <div data-welcome-panel
                 class="mb-6 {{ ($guest->isCheckedIn() || $guest->isPartiallyCheckedIn()) ? '' : 'hidden' }}"
                 role="status">
                @php
                    $firstName = trim(explode(' ', trim($guest->full_name ?? ''))[0] ?? '');
                    $checkedInAt = optional($guest->checkIn)->checked_in_at;
                @endphp

                @if($guest->isCheckedIn())
                    <div class="rounded-xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-5 text-center">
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
                    <div class="rounded-xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-5 text-center">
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

            {{-- Entry QR - always show if available. Hidden only when fully checked in. --}}
            @if($guest->qrCode && $guest->qrCode->qr_image_path)
            <div data-entry-pass
                 class="mb-6 text-center p-4 bg-gray-50 rounded-xl border border-gray-100 {{ $guest->isCheckedIn() ? 'hidden' : '' }}">
                <p class="text-sm font-medium text-gray-700 mb-3">Your Entry Pass</p>
                <img src="{{ asset('storage/' . $guest->qrCode->qr_image_path) }}" alt="QR Code" class="w-40 h-40 mx-auto rounded-lg border border-white shadow-sm">
                <p class="text-xs text-gray-400 mt-2">{{ $guest->guest_code }}</p>
                <p class="text-xs text-gray-500 mt-1">Show this QR code at the entrance</p>
            </div>
            @endif

            @if($event->description)
            <div class="mb-6 border-t border-gray-100 pt-6">
                @if($event->event_type)
                <div class="flex justify-center mb-3">
                    <x-event-type-icon :type="$event->event_type" class="w-8 h-8 {{ $event->event_type->iconClass() }}" />
                </div>
                @endif
                <p class="text-sm text-gray-600 whitespace-pre-line text-center">{{ $event->description }}</p>
            </div>
            @endif

            @if($event->isRsvpEnabled())
            <div class="border-t border-gray-100 pt-6">
                @if($guest->rsvp && $guest->rsvp->responded_at)
                    <p class="text-sm font-medium text-gray-700 mb-2 text-center">Your RSVP</p>
                    <div class="text-center">
                        <span class="inline-block px-4 py-2 text-sm font-medium rounded-full {{ $guest->rsvp->status->badgeColor() }}">
                            {{ $guest->rsvp->status->label() }}
                        </span>
                        @if($guest->rsvp->message)
                            <p class="mt-2 text-sm text-gray-600 italic">"{{ $guest->rsvp->message }}"</p>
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
                        <p class="text-sm font-medium text-gray-700 mb-3">Will you attend?</p>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 mb-4">
                            @foreach(App\Enums\RsvpStatus::cases() as $status)
                            <label class="rsvp-option cursor-pointer block relative">
                                <input type="radio" name="status" value="{{ $status->value }}" @checked(old('status') === $status->value) required>
                                <span class="rsvp-label">{{ $status->label() }}</span>
                            </label>
                            @endforeach
                        </div>
                        @error('status')<p class="text-red-500 text-xs mb-2">{{ $message }}</p>@enderror
                        <textarea name="message" rows="2" placeholder="Optional message..." class="w-full px-3 py-2 border rounded-lg text-sm mb-3">{{ old('message') }}</textarea>
                        <button type="submit" class="w-full py-3 bg-brand-600 text-white rounded-lg font-medium hover:bg-brand-700 transition-colors">
                            Submit RSVP
                        </button>
                    </form>
                @endif
            </div>
            @endif

            @if(session('success'))
                <p class="mt-4 text-center text-green-600 text-sm font-medium">{{ session('success') }}</p>
            @endif
            @if(session('error'))
                <p class="mt-4 text-center text-red-600 text-sm">{{ session('error') }}</p>
            @endif
        </div>

        <p class="text-center text-xs text-gray-400 py-6">Powered by <a href="https://linkadi.co.tz" target="_blank" class="underline text-brand-600 hover:text-brand-800">Linkadi</a></p>
    </div>
    <script>
        (() => {
            const root = document.getElementById('invite-countdown');
            if (!root) return;

            const startsAt = Date.parse(root.dataset.startsAt);
            const unitsEl = root.querySelector('[data-countdown-units]');
            const liveEl = root.querySelector('[data-countdown-live]');
            const daysEl = root.querySelector('[data-unit="days"]');
            const hoursEl = root.querySelector('[data-unit="hours"]');
            const minutesEl = root.querySelector('[data-unit="minutes"]');
            const secondsEl = root.querySelector('[data-unit="seconds"]');

            const pad = (value) => String(Math.max(0, value)).padStart(2, '0');

            const tick = () => {
                const remaining = startsAt - Date.now();

                if (!Number.isFinite(startsAt) || remaining <= 0) {
                    unitsEl.classList.add('hidden');
                    liveEl.classList.remove('hidden');
                    return false;
                }

                const totalSeconds = Math.floor(remaining / 1000);
                daysEl.textContent = String(Math.floor(totalSeconds / 86400));
                hoursEl.textContent = pad(Math.floor((totalSeconds % 86400) / 3600));
                minutesEl.textContent = pad(Math.floor((totalSeconds % 3600) / 60));
                secondsEl.textContent = pad(totalSeconds % 60);

                return true;
            };

            if (tick()) {
                setInterval(tick, 1000);
            }
        })();
    </script>

    <script>
        // Scan-triggered welcome moment.
        //  - Fires confetti + a soft overlay when the guest is successfully
        //    scanned in at the venue (once per session per guest).
        //  - Polls the read-only status endpoint every ~5s while the tab is
        //    visible so the guest sees the transition in real time even if
        //    they already had the card open when staff scanned them.
        //  - Purely additive: it never mutates check-in data, only reflects it.
        (() => {
            const card = document.getElementById('invite-card');
            if (!card) return;

            const statusUrl = card.dataset.statusUrl;
            const CELEBRATED_KEY = statusUrl ? 'linkadi:celebrated:' + statusUrl : null;

            const initialStatus = card.dataset.status || 'invited';
            const initialCheckedAt = card.dataset.checkedInAt || '';
            let currentStatus = initialStatus;
            let currentCheckedAt = initialCheckedAt;

            const isArrived = (s) => s === 'arrived';
            const isPartial = (s) => s === 'partial';

            const alreadyCelebrated = () => {
                if (!CELEBRATED_KEY) return false;
                try { return sessionStorage.getItem(CELEBRATED_KEY) === '1'; }
                catch (_) { return false; }
            };

            const markCelebrated = () => {
                if (!CELEBRATED_KEY) return;
                try { sessionStorage.setItem(CELEBRATED_KEY, '1'); } catch (_) {}
            };

            // Fire confetti + overlay. Never called more than once per session.
            const celebrate = (statusJustBecame) => {
                if (alreadyCelebrated()) return;
                markCelebrated();

                const overlay = document.createElement('div');
                overlay.className = 'scan-celebration';
                overlay.setAttribute('aria-live', 'polite');
                overlay.innerHTML = `
                    <div class="scan-celebration__backdrop"></div>
                    <div class="scan-celebration__card">
                        <div class="scan-celebration__icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" width="26" height="26">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                        </div>
                        <p class="text-sm uppercase tracking-widest text-emerald-700 font-medium">Karibu!</p>
                        <p class="mt-1 text-lg font-semibold text-gray-900" data-celebration-name></p>
                        <p class="mt-1 text-xs text-gray-500" data-celebration-sub></p>
                    </div>
                `;

                const firstName = (function () {
                    const full = @json($guest->full_name ?? '');
                    return (full || '').trim().split(/\s+/)[0] || '';
                })();

                overlay.querySelector('[data-celebration-name]').textContent =
                    firstName ? `Welcome, ${firstName}` : 'Welcome to the event';
                overlay.querySelector('[data-celebration-sub]').textContent =
                    statusJustBecame === 'partial'
                        ? 'You have been checked in — enjoy the event.'
                        : "You're all checked in — enjoy the event.";

                document.body.appendChild(overlay);

                // Confetti pieces
                const colors = ['#8e1616', '#059669', '#f59e0b', '#3b82f6', '#ec4899', '#a855f7'];
                const pieces = 32;
                const startX = window.innerWidth / 2;
                for (let i = 0; i < pieces; i++) {
                    const piece = document.createElement('span');
                    piece.className = 'scan-confetti';
                    const angle = (Math.random() - 0.5) * Math.PI;
                    const distance = 120 + Math.random() * 180;
                    piece.style.left = (startX + Math.cos(angle) * distance * 0.6) + 'px';
                    piece.style.background = colors[i % colors.length];
                    piece.style.setProperty('--tx', ((Math.random() - 0.5) * 240) + 'px');
                    piece.style.setProperty('--tr', ((Math.random() * 720) - 360) + 'deg');
                    piece.style.animationDuration = (2.2 + Math.random() * 1.4) + 's';
                    piece.style.animationDelay = (Math.random() * 0.25) + 's';
                    document.body.appendChild(piece);
                    setTimeout(() => piece.remove(), 4000);
                }

                setTimeout(() => {
                    overlay.classList.add('dismissing');
                    setTimeout(() => overlay.remove(), 420);
                }, 3200);
            };

            // Update the card DOM to match the new status without a page reload.
            const applyStatusToDom = (data) => {
                const badge = card.querySelector('[data-scanned-badge]');
                const badgeText = card.querySelector('[data-scanned-badge-text]');
                const welcome = card.querySelector('[data-welcome-panel]');
                const entryPass = card.querySelector('[data-entry-pass]');

                if (isArrived(data.checkin_status)) {
                    if (badge) {
                        badge.classList.remove('hidden', 'bg-amber-500');
                        badge.classList.add('bg-emerald-600', 'text-white');
                    }
                    if (badgeText) badgeText.textContent = 'Scanned';
                    if (entryPass) entryPass.classList.add('hidden');
                    if (welcome) {
                        welcome.classList.remove('hidden');
                        welcome.innerHTML = arrivedPanelHtml(data);
                    }
                } else if (isPartial(data.checkin_status)) {
                    if (badge) {
                        badge.classList.remove('hidden', 'bg-emerald-600');
                        badge.classList.add('bg-amber-500', 'text-white');
                    }
                    if (badgeText) badgeText.textContent = `${data.arrived_count}/${data.party_size}`;
                    if (entryPass) entryPass.classList.remove('hidden');
                    if (welcome) {
                        welcome.classList.remove('hidden');
                        welcome.innerHTML = partialPanelHtml(data);
                    }
                }
            };

            const escapeHtml = (s) => String(s ?? '').replace(/[&<>"']/g, (m) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[m]));

            const formatTime = (iso) => {
                if (!iso) return '';
                const d = new Date(iso);
                if (isNaN(d)) return '';
                return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            };

            const firstNameForPanel = (function () {
                const full = @json($guest->full_name ?? '');
                return escapeHtml((full || '').trim().split(/\s+/)[0] || '');
            })();

            const arrivedPanelHtml = (data) => {
                const timeStr = formatTime(data.checked_in_at);
                const timeMarkup = timeStr
                    ? `Checked in at <time datetime="${escapeHtml(data.checked_in_at)}">${escapeHtml(timeStr)}</time>`
                    : 'Enjoy the event';
                return `
                    <div class="rounded-xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-5 text-center">
                        <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-emerald-600 text-white mb-2 shadow-sm" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                        </div>
                        <p class="text-sm uppercase tracking-widest text-emerald-700">You're in</p>
                        <p class="mt-1 text-xl font-semibold text-gray-900">${firstNameForPanel ? 'Karibu, ' + firstNameForPanel + '!' : 'Karibu!'}</p>
                        <p class="mt-1 text-xs text-gray-500">${timeMarkup}</p>
                    </div>
                `;
            };

            const partialPanelHtml = (data) => `
                <div class="rounded-xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-5 text-center">
                    <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-amber-500 text-white mb-2 shadow-sm" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M22 11h-6"></path>
                        </svg>
                    </div>
                    <p class="text-sm uppercase tracking-widest text-amber-700">Partial check-in</p>
                    <p class="mt-1 text-xl font-semibold text-gray-900">${data.arrived_count} of ${data.party_size} arrived</p>
                    <p class="mt-1 text-xs text-gray-600">${data.remaining_count} remaining — the same QR can still be scanned for the rest of your party.</p>
                </div>
            `;

            // Server-rendered path: if the guest arrived on their card AFTER being
            // scanned within the last ~2 minutes, still fire the celebration once.
            const wasRecentlyScanned = () => {
                if (!currentCheckedAt) return false;
                const at = new Date(currentCheckedAt).getTime();
                if (isNaN(at)) return false;
                return (Date.now() - at) < 2 * 60 * 1000;
            };

            if ((isArrived(currentStatus) || isPartial(currentStatus)) && wasRecentlyScanned()) {
                setTimeout(() => celebrate(currentStatus), 300);
            }

            // Live-poll path (only if we have a status URL — i.e. short-link visits).
            if (!statusUrl) return;

            let pollTimer = null;
            let inFlight = false;

            const pollOnce = async () => {
                if (inFlight) return;
                inFlight = true;
                try {
                    const res = await fetch(statusUrl, {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' },
                        cache: 'no-store',
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    const newStatus = data.checkin_status;

                    // Detect a fresh transition into arrived/partial.
                    const becameArrived = !isArrived(currentStatus) && isArrived(newStatus);
                    const becamePartial = !isPartial(currentStatus) && !isArrived(currentStatus) && isPartial(newStatus);
                    const gainedArrival =
                        isPartial(currentStatus) && isPartial(newStatus)
                        && (data.arrived_count | 0) > (parseInt(card.dataset.arrivedCount, 10) || 0);

                    if (becameArrived || becamePartial || gainedArrival) {
                        applyStatusToDom(data);
                        celebrate(newStatus);
                    } else if (newStatus !== currentStatus) {
                        applyStatusToDom(data);
                    }

                    currentStatus = newStatus;
                    currentCheckedAt = data.checked_in_at || currentCheckedAt;
                    card.dataset.status = newStatus;
                    card.dataset.arrivedCount = String(data.arrived_count | 0);
                } catch (_) {
                    // Silent — we're just polling in the background.
                } finally {
                    inFlight = false;
                }
            };

            const startPolling = () => {
                stopPolling();
                pollOnce();
                pollTimer = setInterval(pollOnce, 5000);
            };
            const stopPolling = () => {
                if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
            };

            // Only poll while the tab is visible to save data & battery.
            if (document.visibilityState === 'visible') startPolling();
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') startPolling();
                else stopPolling();
            });
            window.addEventListener('pagehide', stopPolling);
        })();
    </script>
</body>
</html>
