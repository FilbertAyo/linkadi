<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $event->title }} — Invitation</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="max-w-lg mx-auto">
        @if($event->poster_url)
            <img src="{{ $event->poster_url }}" alt="{{ $event->title }}" class="w-full h-64 object-cover">
        @else
            <div class="h-48 bg-gradient-to-br from-brand-600 to-brand-800 flex items-center justify-center">
                <h1 class="text-white text-2xl font-serif text-center px-4">{{ $event->display_name }}</h1>
            </div>
        @endif

        <div class="bg-white -mt-6 mx-4 shadow-none border p-6 relative">
            <p class="text-center text-brand-600 text-sm uppercase tracking-widest mb-2">You are invited</p>
            <h1 class="text-2xl font-bold text-center text-gray-900 mb-1">{{ $event->title }}</h1>
            <p class="text-center text-gray-600 mb-2">{{ $guest->full_name }}</p>
            @if($guest->guest_category)
            <p class="text-center text-sm text-brand-600 font-medium mb-4">{{ $guest->guest_category }}</p>
            @endif

            <div class="space-y-3 text-sm border-t border-b border-gray-100 py-4 mb-6">
                <div class="flex justify-between"><span class="text-gray-500">Date</span><span>{{ $event->event_date->format('l, M d, Y') }}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Time</span><span>{{ $event->event_date->format('h:i A') }}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Venue</span><span>{{ $event->venue }}</span></div>
                @if($guest->contribution?->amount > 0)
                <div class="flex justify-between"><span class="text-gray-500">Contribution</span><span>TZS {{ number_format($guest->contribution->amount, 0) }}</span></div>
                @endif
            </div>

         

            @if($event->location_map_url)
                <a href="{{ $event->location_map_url }}" target="_blank" class="block w-full text-center py-3 mb-4 bg-gray-100 rounded-lg text-brand-600 font-medium">View Venue on Map</a>
            @endif

            @if($event->contact_phones && count($event->contact_phones) > 0)
            <div class="mb-6">
                <div class="flex flex-wrap gap-2">
                    @foreach($event->contact_phones as $phone)
                    <a href="tel:{{ $phone }}" class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-brand-600 bg-brand-50 rounded-lg hover:bg-brand-100 transition-colors">
                        <svg class="w-3 h-3 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                        </svg>
                        {{ $phone }}
                    </a>
                    @endforeach
                </div>
            </div>
            @endif

            @if($event->isRsvpEnabled())
                @if($guest->rsvp && $guest->rsvp->responded_at)
                    <div class="text-center py-4 bg-gray-50 rounded-lg">
                        <p class="text-sm font-medium text-gray-700 mb-2">Your Response</p>
                        <span class="inline-block px-4 py-2 text-sm font-medium rounded-full {{ $guest->rsvp->status->badgeColor() }}">
                            {{ $guest->rsvp->status->label() }}
                        </span>
                        @if($guest->rsvp->message)
                            <p class="mt-3 text-sm text-gray-600 italic">"{{ $guest->rsvp->message }}"</p>
                        @endif
                        <p class="mt-2 text-xs text-gray-400">Responded on {{ $guest->rsvp->responded_at->format('M d, Y') }}</p>
                        
                        @if($guest->rsvp->status->value === 'attending' && $guest->qrCode && $guest->qrCode->qr_image_path)
                        <div class="mt-4 pt-4 border-t border-gray-200">
                            <button onclick="document.getElementById('qr-modal').classList.remove('hidden')" class="inline-flex items-center px-4 py-2 text-sm font-medium text-brand-600 bg-brand-50 rounded-lg hover:bg-brand-100 transition-colors">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path>
                                </svg>
                                View Your QR Code
                            </button>
                        </div>
                        @endif
                    </div>
                @else
                    <form method="POST" action="{{ URL::signedRoute('invitation.rsvp', ['event' => $event->slug, 'guest' => $guest->uuid, 'token' => $token], now()->addYear()) }}">
                        @csrf
                        <input type="hidden" name="guest" value="{{ $guest->uuid }}">
                        <input type="hidden" name="token" value="{{ $token }}">
                        <p class="text-sm font-medium text-gray-700 mb-3">Will you attend?</p>
                        <div class="grid grid-cols-3 gap-2 mb-4">
                            @foreach(App\Enums\RsvpStatus::cases() as $status)
                            <label class="cursor-pointer block">
                                <input type="radio" name="status" value="{{ $status->value }}" class="peer sr-only" {{ $guest->rsvp?->status === $status ? 'checked' : '' }}>
                                <span class="block text-center py-2 px-2 text-xs rounded-lg border border-gray-200 hover:border-brand-300 peer-checked:bg-brand-600 peer-checked:text-white peer-checked:border-brand-600 transition-colors">{{ $status->label() }}</span>
                            </label>
                            @endforeach
                        </div>
                        <textarea name="message" rows="2" placeholder="Optional message..." class="w-full px-3 py-2 border rounded-lg text-sm mb-3 focus:ring-2 focus:ring-brand-500 focus:border-brand-500">{{ $guest->rsvp?->message }}</textarea>
                        <button type="submit" class="w-full py-3 bg-brand-600 text-white rounded-lg font-medium hover:bg-brand-700 transition-colors">Submit RSVP</button>
                    </form>
                @endif
            @endif

            @if(session('success'))
                <p class="mt-4 text-center text-green-600 text-sm">{{ session('success') }}</p>
            @endif
        </div>

        <p class="text-center text-xs text-gray-400 py-6">Powered by LinkCard</p>
    </div>

    @if($guest->qrCode && $guest->qrCode->qr_image_path)
    <div id="qr-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black bg-opacity-50">
        <div class="bg-white rounded-xl shadow-2xl max-w-sm w-full p-6 relative">
            <button onclick="document.getElementById('qr-modal').classList.add('hidden')" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 transition-colors">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
            <div class="text-center">
                <h3 class="text-lg font-bold text-gray-900 mb-2">Your Entry QR Code</h3>
                <p class="text-sm text-gray-500 mb-4">Show this code when you arrive at the venue</p>
                <div class="bg-white p-4 rounded-lg border border-gray-200 inline-block mb-4">
                    <img src="{{ asset('storage/' . $guest->qrCode->qr_image_path) }}" alt="Your QR Code" class="w-48 h-48 mx-auto">
                </div>
                <p class="text-xs text-gray-400">Guest: {{ $guest->full_name }}</p>
                <p class="text-xs text-gray-400">Code: {{ $guest->guest_code }}</p>
            </div>
        </div>
    </div>
    @endif
</body>
</html>
