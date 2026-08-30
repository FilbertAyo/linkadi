<div class="invite-boot" data-invite-boot role="status" aria-live="polite" aria-label="Preparing your invitation">
    <div class="invite-boot__stage">
        <img src="{{ asset('images/logo-white.svg') }}" alt="Linkadi" class="invite-boot__logo" width="180" height="68">
        @if($guest->full_name)
            <p class="invite-boot__guest">For {{ $guest->full_name }}</p>
        @endif
        <p class="invite-boot__line">Preparing your invitation</p>
        <p class="invite-boot__sub">Opening it for you</p>
        <span class="invite-boot__bar" aria-hidden="true"><span></span></span>
    </div>
</div>
