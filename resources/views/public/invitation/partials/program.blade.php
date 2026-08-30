@if($event->hasProgramSchedule())
    @php
        $programItems = $event->story->programItems();
        $programImageUrl = $event->story->program_image_url;
    @endphp
    <section class="invite-section" data-invite-reveal data-delay="2">
        <p class="invite-kicker text-center">The day</p>
        <h2 class="mt-2 text-center font-serif text-2xl text-gray-900 sm:text-3xl">Program</h2>
        <div class="invite-program-layout {{ $programImageUrl ? 'invite-program-layout--with-media' : '' }} mt-8">
            <div class="invite-program">
                <div class="invite-program__line" aria-hidden="true"></div>
                @foreach($programItems as $index => $item)
                    <article class="invite-program__item" data-invite-reveal data-delay="{{ min($index + 1, 5) }}">
                        <div class="invite-program__dot {{ $index === 0 ? 'invite-program__dot--lead' : '' }}" aria-hidden="true"></div>
                        @if(filled($item['time']))
                            <p class="invite-kicker">{{ $item['time'] }}</p>
                        @endif
                        @if(filled($item['activity']))
                            <p class="mt-1 font-serif text-xl leading-snug text-gray-900">{{ $item['activity'] }}</p>
                        @endif
                    </article>
                @endforeach
            </div>
            @if($programImageUrl)
                <img src="{{ $programImageUrl }}" alt="" class="invite-program__media">
            @endif
        </div>
    </section>
@endif
