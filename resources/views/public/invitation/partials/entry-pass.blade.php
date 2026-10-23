@if($guest->qrCode && $guest->qrCode->qr_image_path)
    <div id="invite-entry-pass"
         data-entry-pass
         class="invite-section text-center {{ $guest->isCheckedIn() ? 'hidden' : '' }}"
         data-invite-reveal
         data-delay="2">
        <p class="invite-kicker">Your entry pass</p>
        <div class="relative mx-auto mt-6 inline-block">
            @if($guest->isFamilyCard())
                <span class="invite-chip invite-chip--solid absolute left-1/2 top-0 z-10 -translate-x-1/2 -translate-y-1/2 px-3 py-1 text-xs font-semibold shadow-sm">Family, {{ $guest->party_size }} guests</span>
            @elseif($guest->guest_category)
                <span class="invite-chip invite-chip--solid absolute left-1/2 top-0 z-10 -translate-x-1/2 -translate-y-1/2 px-3 py-1 text-xs font-semibold shadow-sm">{{ $guest->guest_category }}</span>
            @endif
            <img src="{{ asset('storage/' . $guest->qrCode->qr_image_path) }}" alt="QR Code" class="h-44 w-44 rounded-2xl border border-gray-100 bg-white p-2 shadow-sm sm:h-48 sm:w-48">
        </div>
        <p class="mt-3 text-xs tracking-widest text-gray-400">{{ $guest->guest_code }}</p>
        <p class="mt-1 text-sm text-gray-500">Show this QR code at the entrance</p>
    </div>
@endif
