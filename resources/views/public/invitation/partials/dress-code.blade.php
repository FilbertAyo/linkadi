@if($event->hasDressCode())
    <section class="invite-section" data-invite-reveal data-delay="1">
        <p class="invite-kicker text-center">Dress code</p>
        <h2 class="mt-2 text-center font-serif text-2xl text-gray-900 sm:text-3xl">Colors of the day</h2>
        <div class="mt-6 grid items-center gap-6 lg:grid-cols-2 lg:gap-10">
            @if($event->dress_code_poster_url)
                <img src="{{ $event->dress_code_poster_url }}" alt="Dress code colors" class="w-full rounded-2xl object-cover max-h-80 lg:max-h-none">
            @endif
            @if($event->dress_code_description)
                <p class="text-sm leading-relaxed text-gray-600 whitespace-pre-line sm:text-base {{ $event->dress_code_poster_url ? '' : 'text-center lg:col-span-2' }}">{{ $event->dress_code_description }}</p>
            @endif
        </div>
    </section>
@endif
