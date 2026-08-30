<div data-welcome-panel
     class="mb-6 {{ ($guest->isCheckedIn() || $guest->isPartiallyCheckedIn()) ? '' : 'hidden' }}"
     role="status">
    @php
        $firstName = trim(explode(' ', trim($guest->full_name ?? ''))[0] ?? '');
        $checkedInAt = optional($guest->checkIn)->checked_in_at;
    @endphp

    @if($guest->isCheckedIn())
        <div class="invite-section text-center" data-invite-reveal data-delay="1">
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
        <div class="invite-section text-center" data-invite-reveal data-delay="1">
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
