<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $event->title }} — Invitation</title>
    <meta name="description" content="You are invited to {{ $event->title }}">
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

        <div class="bg-white -mt-6 mx-4 rounded-xl shadow-lg p-6 relative">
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

            {{-- Entry QR - always show if available --}}
            @if($guest->qrCode && $guest->qrCode->qr_image_path)
            <div class="mb-6 text-center p-4 bg-gray-50 rounded-xl border border-gray-100">
                <p class="text-sm font-medium text-gray-700 mb-3">Your Entry Pass</p>
                <img src="{{ asset('storage/' . $guest->qrCode->qr_image_path) }}" alt="QR Code" class="w-40 h-40 mx-auto rounded-lg border border-white shadow-sm">
                <p class="text-xs text-gray-400 mt-2">{{ $guest->guest_code }}</p>
                <p class="text-xs text-gray-500 mt-1">Show this QR code at the entrance</p>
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
</body>
</html>
