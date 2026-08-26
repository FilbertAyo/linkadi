@php
    use App\Enums\EventType;

    $isEdit = isset($event) && $event;
    $selectedType = old('event_type', $event?->event_type?->value ?? EventType::Wedding->value);
    $typeMeta = collect(EventType::cases())->mapWithKeys(fn (EventType $type) => [
        $type->value => [
            'requiresCouple' => $type->requiresCouple(),
            'requiresPerson' => $type->requiresPerson(),
            'personLabel' => $type->personLabel(),
            'personHint' => $type->personHint(),
        ],
    ]);
    $defaultEmblems = collect(EventType::cases())->mapWithKeys(
        fn (EventType $type) => [$type->value => asset($type->defaultInviteIconAsset())]
    );
    $currentEmblem = $isEdit ? $event->invite_icon_url : null;
    $hasCustomEmblem = $isEdit && $event->hasCustomInviteIcon();
@endphp

@if($errors->any())
<div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg text-sm text-red-700">
    <ul class="list-disc list-inside space-y-1">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
</div>
@endif

<form
    method="POST"
    action="{{ $isEdit ? \App\Support\EventWorkspace::route('update', $event) : route('admin.events.store') }}"
    enctype="multipart/form-data"
    class="landing-card p-6 space-y-6"
    x-data="eventForm(@js($selectedType), @js($typeMeta), @js($defaultEmblems), @js($currentEmblem), @js($hasCustomEmblem))"
>
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Event Type *</label>
        <select name="event_type" x-model="eventType" required class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
            @foreach(EventType::cases() as $type)
                <option value="{{ $type->value }}">{{ $type->label() }}</option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Weddings ask for bride &amp; groom. Most other types ask for one person. Social gatherings can skip that — they are for a group.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4" x-show="requiresCouple" x-cloak>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Bride Name *</label>
            <input type="text" name="bride_name" value="{{ old('bride_name', $event?->bride_name ?? '') }}" :required="requiresCouple" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Groom Name *</label>
            <input type="text" name="groom_name" value="{{ old('groom_name', $event?->groom_name ?? '') }}" :required="requiresCouple" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
        </div>
    </div>

    <div x-show="!requiresCouple" x-cloak>
        <label class="block text-sm font-medium text-gray-700 mb-1">
            <span x-text="personLabel"></span>
            <span x-show="requiresPerson"> *</span>
        </label>
        <input type="text" name="person_name" value="{{ old('person_name', $event?->person_name ?? '') }}" :required="requiresPerson" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400" x-show="personHint" x-text="personHint"></p>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Event Title *</label>
        <input type="text" name="title" value="{{ old('title', $event?->title ?? '') }}" required class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
        <textarea name="description" rows="4" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">{{ old('description', $event?->description ?? '') }}</textarea>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Event Date *</label>
            <input type="datetime-local" name="event_date" value="{{ old('event_date', $event?->event_date?->format('Y-m-d\TH:i') ?? '') }}" required class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Contribution Deadline</label>
            <input type="date" name="contribution_deadline" value="{{ old('contribution_deadline', $event?->contribution_deadline?->format('Y-m-d') ?? '') }}" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Venue *</label>
        <input type="text" name="venue" value="{{ old('venue', $event?->venue ?? '') }}" required class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Location Map URL</label>
        <input type="url" name="location_map_url" value="{{ old('location_map_url', $event?->location_map_url ?? '') }}" placeholder="https://maps.google.com/..." class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
    </div>

    @if(auth()->user()?->isPlatformStaff())
    <div class="rounded-lg border border-brand-100 bg-brand-50/40 p-4 space-y-4">
        <div>
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Event owner</h2>
            <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">This person receives a client account and manages the event from their dashboard.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Owner Name *</label>
                <input type="text" name="owner_name" value="{{ old('owner_name', $event?->owner?->name ?? '') }}" required class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
                @error('owner_name')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Owner Email *</label>
                <input type="email" name="owner_email" value="{{ old('owner_email', $event?->owner?->email ?? '') }}" required class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
                @error('owner_email')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Organizer Name</label>
            <input type="text" name="organizer_name" value="{{ old('organizer_name', $event?->organizer_name ?? '') }}" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Contact Numbers</label>
            <textarea name="contact_phones" rows="2" placeholder="One per line or comma-separated" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">{{ old('contact_phones', $isEdit ? implode("\n", $event->contact_phones ?? []) : '') }}</textarea>
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Event Poster</label>
        <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">Still image (JPG, PNG, WebP) or a video (MP4, WebM, MOV) for a moving poster. Videos play silently on repeat with no controls. Max 20 MB.</p>
        @if($isEdit && $event->poster_url)
            <x-event-poster :event="$event" alt="Poster" class="h-32 mb-2 rounded-lg object-cover" />
        @endif
        <input type="file" name="poster" accept="image/*,video/mp4,video/webm,video/quicktime" class="w-full text-sm">
        @error('poster')
            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Invitation emblem</label>
        <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">SVG with a transparent background. Shown above the description on the invitation. New events use a default for the event type until you upload one.</p>
        <img src="{{ $currentEmblem ?? $defaultEmblems[$selectedType] }}" alt="Invitation emblem preview" class="h-16 w-16 mb-2 object-contain" x-bind:src="emblemPreview">
        <input type="file" name="invite_icon" accept=".svg,image/svg+xml" class="w-full text-sm" @change="onEmblemSelected($event)">
        @error('invite_icon')
            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
        @enderror
        @if($isEdit && $event->hasCustomInviteIcon())
            <label class="mt-2 flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <input type="checkbox" name="remove_invite_icon" value="1" {{ old('remove_invite_icon') ? 'checked' : '' }}>
                Remove custom icon (use default)
            </label>
        @endif
    </div>

    @if($isEdit)
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
        <select name="status" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
            @foreach(App\Enums\EventStatus::cases() as $status)
                <option value="{{ $status->value }}" {{ old('status', $event->status->value) === $status->value ? 'selected' : '' }}>{{ $status->label() }}</option>
            @endforeach
        </select>
    </div>
    @endif

    <div class="flex items-center gap-2">
        <input type="checkbox" name="rsvp_enabled" value="1" id="rsvp_enabled" {{ old('rsvp_enabled', $event?->settings['rsvp_enabled'] ?? true) ? 'checked' : '' }}>
        <label for="rsvp_enabled" class="text-sm text-gray-700 dark:text-gray-300">Enable RSVP on invitations</label>
    </div>

    <div class="flex gap-3">
        <button type="submit" class="px-6 py-2 bg-brand-600 text-white rounded-lg hover:bg-brand-700">{{ $isEdit ? 'Update Event' : 'Create Event' }}</button>
        <a href="{{ $isEdit ? \App\Support\EventWorkspace::route('show', $event) : route('admin.events.index') }}" class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">Cancel</a>
    </div>
</form>

<script>
function eventForm(initialType, typeMeta, defaultEmblems, currentEmblem, hasCustom) {
    return {
        eventType: initialType,
        typeMeta,
        defaultEmblems,
        hasCustom,
        selectedFileUrl: null,
        get meta() {
            return this.typeMeta[this.eventType] || { requiresCouple: false, requiresPerson: true, personLabel: 'Honoree Name', personHint: null };
        },
        get requiresCouple() {
            return !!this.meta.requiresCouple;
        },
        get requiresPerson() {
            return !!this.meta.requiresPerson;
        },
        get personLabel() {
            return this.meta.personLabel;
        },
        get personHint() {
            return this.meta.personHint;
        },
        get emblemPreview() {
            if (this.selectedFileUrl) {
                return this.selectedFileUrl;
            }
            if (this.hasCustom && currentEmblem) {
                return currentEmblem;
            }
            return this.defaultEmblems[this.eventType] || this.defaultEmblems.wedding;
        },
        onEmblemSelected(event) {
            const file = event.target.files && event.target.files[0];
            if (this.selectedFileUrl) {
                URL.revokeObjectURL(this.selectedFileUrl);
            }
            this.selectedFileUrl = file ? URL.createObjectURL(file) : null;
        },
    };
}
</script>
