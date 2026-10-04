<div class="invite-boot" data-invite-boot role="status" aria-live="polite" aria-label="Inatayarisha mwaliko wako · Preparing your invitation">
    <div class="invite-boot__stage">
        <img src="{{ asset('images/logo-white.svg') }}" alt="Linkadi" class="invite-boot__logo" width="180" height="68">
        @if($guest->full_name)
            <p class="invite-boot__guest">Hello, {{ $guest->full_name }}</p>
        @endif
        <p class="invite-boot__line">Tunatayarisha mwaliko wako</p>
        <p class="invite-boot__sub">Wait while we prepare your invitation</p>
        <span class="invite-boot__bar" aria-hidden="true"><span></span></span>
    </div>
</div>
