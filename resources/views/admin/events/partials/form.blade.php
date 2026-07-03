@php $isEdit = isset($event) && $event; @endphp

@if($errors->any())
<div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg text-sm text-red-700">
    <ul class="list-disc list-inside space-y-1">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
</div>
@endif

<form method="POST" action="{{ $isEdit ? route('admin.events.update', $event) : route('admin.events.store') }}" enctype="multipart/form-data" class="bg-white shadow rounded-lg border border-gray-200 p-6 space-y-6">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Bride Name *</label>
            <input type="text" name="bride_name" value="{{ old('bride_name', $event->bride_name ?? '') }}" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Groom Name *</label>
            <input type="text" name="groom_name" value="{{ old('groom_name', $event->groom_name ?? '') }}" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Event Title *</label>
        <input type="text" name="title" value="{{ old('title', $event->title ?? '') }}" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
        <textarea name="description" rows="4" class="w-full px-4 py-2 border border-gray-300 rounded-lg">{{ old('description', $event->description ?? '') }}</textarea>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Event Date *</label>
            <input type="datetime-local" name="event_date" value="{{ old('event_date', isset($event) ? $event->event_date?->format('Y-m-d\TH:i') : '') }}" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Contribution Deadline</label>
            <input type="date" name="contribution_deadline" value="{{ old('contribution_deadline', isset($event) ? $event->contribution_deadline?->format('Y-m-d') : '') }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Venue *</label>
        <input type="text" name="venue" value="{{ old('venue', $event->venue ?? '') }}" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Location Map URL</label>
        <input type="url" name="location_map_url" value="{{ old('location_map_url', $event->location_map_url ?? '') }}" placeholder="https://maps.google.com/..." class="w-full px-4 py-2 border border-gray-300 rounded-lg">
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Organizer Name</label>
            <input type="text" name="organizer_name" value="{{ old('organizer_name', $event->organizer_name ?? '') }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Contact Numbers</label>
            <textarea name="contact_phones" rows="2" placeholder="One per line or comma-separated" class="w-full px-4 py-2 border border-gray-300 rounded-lg">{{ old('contact_phones', isset($event) ? implode("\n", $event->contact_phones ?? []) : '') }}</textarea>
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Event Poster</label>
        @if($isEdit && $event->poster_url)
            <img src="{{ $event->poster_url }}" alt="Poster" class="h-32 mb-2 rounded-lg object-cover">
        @endif
        <input type="file" name="poster" accept="image/jpeg,image/png,image/webp" class="w-full text-sm">
    </div>

    @if($isEdit)
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
        <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
            @foreach(App\Enums\EventStatus::cases() as $status)
                <option value="{{ $status->value }}" {{ old('status', $event->status->value) === $status->value ? 'selected' : '' }}>{{ $status->label() }}</option>
            @endforeach
        </select>
    </div>
    @endif

    <div class="flex items-center gap-2">
        <input type="checkbox" name="rsvp_enabled" value="1" id="rsvp_enabled" {{ old('rsvp_enabled', $event->settings['rsvp_enabled'] ?? true) ? 'checked' : '' }}>
        <label for="rsvp_enabled" class="text-sm text-gray-700">Enable RSVP on invitations</label>
    </div>

    <div class="flex gap-3">
        <button type="submit" class="px-6 py-2 bg-brand-600 text-white rounded-lg hover:bg-brand-700">{{ $isEdit ? 'Update Event' : 'Create Event' }}</button>
        <a href="{{ $isEdit ? route('admin.events.show', $event) : route('admin.events.index') }}" class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">Cancel</a>
    </div>
</form>
