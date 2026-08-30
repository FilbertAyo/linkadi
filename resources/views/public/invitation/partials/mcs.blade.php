@if($event->hasMcs())
    <section class="invite-section" data-invite-reveal data-delay="1">
        <p class="invite-kicker text-center">Your host</p>
        <h2 class="mt-2 text-center font-serif text-2xl text-gray-900 sm:text-3xl">{{ $mcs->count() === 1 ? 'Master of ceremonies' : 'Masters of ceremonies' }}</h2>
        @if($mcs->count() === 1)
            @php $mc = $mcs->first(); @endphp
            <article class="mt-6 flex flex-col items-center gap-5 text-center md:flex-row md:items-center md:text-left">
                <div class="invite-soft-fill h-56 w-56 overflow-hidden rounded-full shrink-0 sm:h-64 sm:w-64 md:h-72 md:w-72">
                    @if($mc->photo_url)
                        <img src="{{ $mc->photo_url }}" alt="{{ $mc->name }}" class="h-full w-full object-cover">
                    @else
                        <div class="invite-accent-text flex h-full w-full items-center justify-center font-serif text-3xl md:text-4xl">{{ $mc->initials() }}</div>
                    @endif
                </div>
                <div class="min-w-0">
                    @if($mc->tag)
                        <span class="invite-chip invite-chip--solid inline-flex px-2.5 py-0.5 text-[11px] font-medium">{{ $mc->tag }}</span>
                    @endif
                    <h3 class="mt-2 font-serif text-xl text-gray-900">{{ $mc->name }}</h3>
                    @if($mc->description)
                        <p class="mt-2 text-sm leading-relaxed text-gray-600 whitespace-pre-line">{{ $mc->description }}</p>
                    @endif
                    @include('public.invitation.partials.mc-socials', ['mc' => $mc, 'align' => 'start'])
                </div>
            </article>
        @else
            <div class="mt-6 grid gap-5 sm:grid-cols-2">
                @foreach($mcs as $mc)
                    <article class="invite-panel flex flex-col items-center rounded-2xl p-5 text-center">
                        <div class="invite-soft-fill h-44 w-44 overflow-hidden rounded-full md:h-56 md:w-56">
                            @if($mc->photo_url)
                                <img src="{{ $mc->photo_url }}" alt="{{ $mc->name }}" class="h-full w-full object-cover">
                            @else
                                <div class="invite-accent-text flex h-full w-full items-center justify-center font-serif text-2xl md:text-3xl">{{ $mc->initials() }}</div>
                            @endif
                        </div>
                        @if($mc->tag)
                            <span class="invite-chip invite-chip--solid mt-4 inline-flex px-2.5 py-0.5 text-[11px] font-medium">{{ $mc->tag }}</span>
                        @endif
                        <h3 class="mt-2 font-serif text-xl text-gray-900">{{ $mc->name }}</h3>
                        @if($mc->description)
                            <p class="mt-2 text-sm leading-relaxed text-gray-600 whitespace-pre-line">{{ $mc->description }}</p>
                        @endif
                        @include('public.invitation.partials.mc-socials', ['mc' => $mc, 'align' => 'center'])
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endif
