@if($event->hasCommittee())
    <section class="invite-section" data-invite-reveal data-delay="2">
        <p class="invite-kicker text-center">Contacts</p>
        <h2 class="mt-2 text-center font-serif text-2xl text-gray-900 sm:text-3xl">{{ $event->committeeLabel() }}</h2>

        @if($heads->isNotEmpty())
            <div class="mt-6 grid gap-3 sm:grid-cols-2">
                @foreach($heads as $member)
                    <div class="invite-head-card rounded-2xl px-4 py-4 text-center">
                        <p class="invite-accent-text text-[10px] font-semibold uppercase tracking-widest">Head contact</p>
                        <p class="mt-1 font-medium text-gray-900">{{ $member->name }}</p>
                        @if($member->phone)
                            <a href="tel:{{ $member->phone }}" class="invite-accent-text mt-2 inline-flex min-h-10 items-center rounded-lg bg-white px-3 py-1.5 text-sm font-medium">{{ $member->phone }}</a>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        @if($members->isNotEmpty())
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($members as $member)
                    <div class="invite-panel rounded-2xl px-4 py-4 text-center">
                        <p class="font-medium text-gray-900">{{ $member->name }}</p>
                        @if($member->phone)
                            <a href="tel:{{ $member->phone }}" class="invite-accent-text mt-2 inline-flex min-h-10 items-center text-sm font-medium">{{ $member->phone }}</a>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endif
