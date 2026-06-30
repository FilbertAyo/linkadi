<x-admin-layout>
    <div class="pt-6">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'gallery'])

        <h1 class="text-2xl font-bold text-gray-900 mb-6">Photo Gallery</h1>

        <form method="POST" action="{{ route('admin.events.gallery.store', $event) }}" enctype="multipart/form-data" class="bg-white rounded-lg shadow border p-6 mb-8 max-w-6xl space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Photos</label>
                <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" required class="w-full text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Phase</label>
                <select name="phase" class="w-full px-4 py-2 border rounded-lg">
                    <option value="before">Before Event</option>
                    <option value="during">During Event</option>
                    <option value="after">After Event</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Caption</label>
                <input type="text" name="caption" class="w-full px-4 py-2 border rounded-lg">
            </div>
            <button type="submit" class="px-4 py-2 bg-brand-600 text-white rounded-lg">Upload</button>
        </form>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            @foreach($galleries as $photo)
            <div class="relative group">
                <img src="{{ $photo->image_url }}" alt="{{ $photo->caption }}" class="w-full h-40 object-cover rounded-lg">
                <span class="absolute top-2 left-2 px-2 py-0.5 text-xs bg-black/50 text-white rounded capitalize">{{ $photo->phase }}</span>
                <form method="POST" action="{{ route('admin.events.gallery.destroy', [$event, $photo]) }}" class="absolute top-2 right-2 opacity-0 group-hover:opacity-100">
                    @csrf @method('DELETE')
                    <button type="submit" class="px-2 py-1 bg-red-600 text-white text-xs rounded">Delete</button>
                </form>
            </div>
            @endforeach
        </div>
    </div>
</x-admin-layout>
