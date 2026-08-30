@if($event->hasLocationMap() && $event->locationMapQuery())
    <section class="invite-section invite-section-flush" data-invite-reveal data-delay="1">
        <div
            id="invite-venue-map"
            class="invite-map"
            data-query="{{ $event->locationMapQuery() }}"
            role="img"
            aria-label="Map of {{ $event->venue }}"
        ></div>
        <div class="p-4 sm:p-5">
            <a href="{{ $event->location_map_url ?: $event->locationMapEmbedUrl() }}" target="_blank" rel="noopener" class="invite-btn flex min-h-12 w-full items-center justify-center rounded-xl px-4 py-3 text-center text-sm font-semibold">
                View venue on map
            </a>
        </div>
    </section>
@endif
