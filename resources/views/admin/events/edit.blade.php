<x-event-workspace-layout>
    <div class="pt-6">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'settings'])
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Edit Event</h1>
        <p class="text-gray-600 mb-6">
            {{ $event->title }}
            @if($event->isSample())
                <span class="ml-2 inline-block rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">Sample card</span>
            @endif
        </p>
        @include('admin.events.partials.form', ['event' => $event, 'eventTypes' => $eventTypes ?? null])
    </div>
</x-event-workspace-layout>
