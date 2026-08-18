<x-event-workspace-layout>
    <div class="pt-6">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'settings'])
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Edit Event</h1>
        <p class="text-gray-600 mb-6">{{ $event->title }}</p>
        @include('admin.events.partials.form', ['event' => $event])
    </div>
</x-event-workspace-layout>
