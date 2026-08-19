<x-event-workspace-layout>
    <div class="pt-6">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'gift-registry'])

        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Gift Registry</h1>

        <form method="POST" action="{{ \App\Support\EventWorkspace::route('gift-registry.store', $event) }}" class="landing-card p-6 mb-8 space-y-4">
            @csrf
            <div class="grid md:grid-cols-2 gap-4">
                <input type="text" name="name" required placeholder="Gift name" class="w-full px-4 py-2 border rounded-lg">
                <input type="number" name="price" step="0.01" placeholder="Price (TZS)" class="w-full px-4 py-2 border rounded-lg">
                <textarea name="description" placeholder="Description" class="w-full px-4 py-2 border rounded-lg md:col-span-2" rows="2"></textarea>
                <input type="url" name="url" placeholder="Purchase URL" class="w-full px-4 py-2 border rounded-lg md:col-span-2">
            </div>
            <button type="submit" class="px-4 py-2 bg-brand-600 text-white rounded-lg">Add Gift</button>
        </form>

        <div class="grid md:grid-cols-2 gap-4">
            @foreach($items as $item)
            <div class="landing-card p-4 flex justify-between">
                <div>
                    <h3 class="font-semibold">{{ $item->name }}</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ $item->description }}</p>
                    @if($item->price)<p class="text-sm font-medium mt-1">TZS {{ number_format($item->price, 0) }}</p>@endif
                    @if($item->is_purchased)<span class="text-xs text-green-600">Purchased</span>@endif
                </div>
                <form method="POST" action="{{ \App\Support\EventWorkspace::route('gift-registry.destroy', [$event, $item]) }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-red-600 text-sm">Remove</button>
                </form>
            </div>
            @endforeach
        </div>
    </div>
</x-event-workspace-layout>
