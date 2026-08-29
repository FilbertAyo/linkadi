<x-admin-layout>
    <div class="pt-6 max-w-6xl">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-6">Create Event</h1>
        @include('admin.events.partials.form', ['event' => null, 'eventTypes' => $eventTypes ?? null])
    </div>
</x-admin-layout>
