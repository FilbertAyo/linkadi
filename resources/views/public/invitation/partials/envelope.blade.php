@php
    $envelopeAsset = static function (string $name): string {
        $svg = public_path("images/invite-envelope/{$name}.svg");
        $ext = is_file($svg) ? 'svg' : 'png';

        return asset("images/invite-envelope/{$name}.{$ext}");
    };

    $envelopeDate = $event->event_date->format('d . m . Y');
    $isCouple = $event->isCoupleEvent()
        && filled($event->groom_name)
        && filled($event->bride_name);
@endphp
<button type="button"
        class="invite-envelope"
        data-invite-envelope
        aria-label="Gusa kufungua mwaliko · Tap to open your invitation">
    <span class="invite-envelope__stage">
        <span class="invite-envelope__flap invite-envelope__flap--bottom" aria-hidden="true"></span>
        <span class="invite-envelope__flap invite-envelope__flap--top" aria-hidden="true"></span>
        <img class="invite-envelope__pattern invite-envelope__pattern--top"
             src="{{ $envelopeAsset('top-pattern') }}"
             alt=""
             aria-hidden="true"
             decoding="async">
        <img class="invite-envelope__pattern invite-envelope__pattern--bottom"
             src="{{ $envelopeAsset('bottom-pattern') }}"
             alt=""
             aria-hidden="true"
             decoding="async">
        <span class="invite-envelope__names">
            @if($isCouple)
                <span class="invite-envelope__name">{{ $event->groom_name }}</span>
                <span class="invite-envelope__amp">&amp;</span>
                <span class="invite-envelope__name">{{ $event->bride_name }}</span>
            @else
                <span class="invite-envelope__name">{{ $event->honoree_names ?: $event->title }}</span>
            @endif
        </span>
        <span class="invite-envelope__footer">
            <span class="invite-envelope__headline">
                <span class="invite-envelope__headline-save">Save</span>
                <span class="invite-envelope__headline-the">the</span>
                <span class="invite-envelope__headline-date">Date</span>
            </span>
            <span class="invite-envelope__when">{{ $envelopeDate }}</span>
        </span>
        <span class="invite-envelope__hint" aria-hidden="true">
            <span class="invite-envelope__hint-arrow">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M6 13l6 6 6-6"/></svg>
            </span>
            <span class="invite-envelope__hint-primary">GUSA KUFUNGUA</span>
            <span class="invite-envelope__hint-secondary">Tap anywhere to open</span>
        </span>
        <img class="invite-envelope__seal"
             src="{{ $envelopeAsset('wax-seal') }}"
             alt=""
             aria-hidden="true"
             decoding="async"
             fetchpriority="high">
    </span>
</button>
