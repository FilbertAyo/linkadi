<button type="button"
        class="invite-envelope"
        data-invite-envelope
        aria-label="Tap to open invitation">
    <span class="invite-envelope__stage">
        <span class="invite-envelope__pocket" aria-hidden="true"></span>
        <span class="invite-envelope__flap invite-envelope__flap--left" aria-hidden="true"></span>
        <span class="invite-envelope__flap invite-envelope__flap--right" aria-hidden="true"></span>
        <span class="invite-envelope__flap invite-envelope__flap--bottom" aria-hidden="true"></span>
        <span class="invite-envelope__flap invite-envelope__flap--top" aria-hidden="true"></span>
        <span class="invite-envelope__cta">Tap to open</span>
        <span class="invite-envelope__seal" aria-hidden="true">
        <svg viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <radialGradient id="invite-seal-wax" cx="32%" cy="28%" r="78%">
                    <stop offset="0%" stop-color="var(--invite-seal-from)"/>
                    <stop offset="40%" stop-color="var(--invite-accent)"/>
                    <stop offset="76%" stop-color="var(--invite-accent-deep)"/>
                    <stop offset="100%" stop-color="var(--invite-seal-to)"/>
                </radialGradient>
                <radialGradient id="invite-seal-face" cx="48%" cy="40%" r="58%">
                    <stop offset="0%" stop-color="var(--invite-seal-from)"/>
                    <stop offset="100%" stop-color="var(--invite-accent)"/>
                </radialGradient>
            </defs>
            <path fill="url(#invite-seal-wax)" d="M18 40c4-14 18-26 38-28 14-2 26 3 34 12 10-1 20 8 24 20 5 14 1 28-8 38-4 12-16 22-32 26-14 4-30 1-42-8-14-4-24-16-28-30-3-12 2-22 14-30z"/>
            <circle cx="60" cy="61" r="34" fill="url(#invite-seal-face)" stroke="currentColor" stroke-width="1.5"/>
            <circle cx="60" cy="61" r="28.5" fill="none" stroke="currentColor" stroke-width="1.1" opacity=".55"/>
            <circle cx="51.5" cy="63" r="10.5" fill="none" stroke="currentColor" stroke-width="2.5"/>
            <circle cx="68.5" cy="63" r="10.5" fill="none" stroke="currentColor" stroke-width="2.5"/>
            <path fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" d="M46 46c4-6 10-8 14-8s10 2 14 8"/>
            <path fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" d="M38 81c7 5 15 7 22 7s15-2 22-7"/>
            <ellipse cx="46" cy="48" rx="10" ry="6" fill="#fff" opacity=".16"/>
        </svg>
        </span>
    </span>
</button>
