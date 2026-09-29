<x-admin-layout>
    <div class="pt-6">
        <div class="mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Events</h1>
                <p class="text-gray-600 dark:text-gray-400 mt-2">Manage weddings, celebrations, and guest verification</p>
            </div>
            @can('create', App\Models\Event::class)
            <a href="{{ route('admin.events.create') }}" class="landing-btn-primary px-4 py-2">Create Event</a>
            @endcan
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @forelse($events as $event)
                @php
                    $canView = auth()->user()->can('view', $event);
                    $cardClass = 'group flex flex-col overflow-hidden landing-card transition-all duration-200';
                    if ($canView) {
                        $cardClass .= ' hover:-translate-y-0.5 hover:border-brand-500/40 hover:shadow-lg';
                    }
                @endphp
                @if($canView)
                    <a href="{{ route('admin.events.show', $event) }}" class="{{ $cardClass }}">
                @else
                    <div class="{{ $cardClass }}">
                @endif
                    <div class="relative aspect-video overflow-hidden border-b border-gray-200 bg-gray-50 dark:border-neutral-800 dark:bg-neutral-900">
                        @if($event->poster_url)
                            <x-event-poster :event="$event" class="h-full w-full object-cover object-top transition-transform duration-500 group-hover:scale-105" />
                        @else
                            <div class="flex h-full w-full items-center justify-center">
                                <img src="{{ $event->invite_icon_url }}" alt="" class="h-16 w-16 object-contain opacity-80">
                            </div>
                        @endif
                    </div>
                    <div class="flex flex-1 flex-col p-5">
                        <div class="mb-2 flex items-start justify-between gap-3">
                            <h3 class="min-w-0 line-clamp-2 text-base font-semibold text-gray-900 transition-colors dark:text-white {{ $canView ? 'group-hover:text-brand-600 dark:group-hover:text-brand-400' : '' }}">
                                {{ $event->title }}
                            </h3>
                            @if($canView)
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mt-0.5 h-4 w-4 shrink-0 text-gray-400 transition-transform group-hover:translate-x-0.5 group-hover:text-brand-600 dark:group-hover:text-brand-400" aria-hidden="true">
                                    <path d="M5 12h14M12 5l7 7-7 7" />
                                </svg>
                            @endif
                        </div>
                        <p class="line-clamp-1 text-sm leading-relaxed text-gray-500 dark:text-gray-400">
                            {{ $event->typeLabel() }} · {{ $event->event_date->format('M d, Y') }} · {{ $event->status->label() }}
                            @if($event->show_on_website)
                                · On website
                            @endif
                        </p>
                    </div>
                @if($canView)
                    </a>
                @else
                    </div>
                @endif
            @empty
                <div class="col-span-full text-center py-12 text-gray-500 dark:text-gray-400">No events found. Create your first event to get started.</div>
            @endforelse
        </div>

        <div class="mt-6">{{ $events->links() }}</div>
    </div>
</x-admin-layout>
