@php $vipCategories = $vipCategories ?? App\Enums\VipCategory::cases(); @endphp
<x-event-workspace-layout>
    <div class="pt-6">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'guests'])
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Add Guest</h1>
        <form method="POST" action="{{ \App\Support\EventWorkspace::route('guests.store', $event) }}" class="landing-card p-6 space-y-4">
            @csrf
            @include('admin.events.guests.partials.fields')
            <button type="submit" class="px-6 py-2 bg-brand-600 text-white rounded-lg">Save Guest</button>
        </form>
    </div>
</x-event-workspace-layout>
