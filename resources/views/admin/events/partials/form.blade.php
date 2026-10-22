@php
    $eventTypes = $eventTypes ?? \App\Models\EventType::query()->active()->ordered()->get();
    $isEdit = isset($event) && $event;
    $selectedType = old('event_type', $event?->event_type?->value ?? $eventTypes->first()?->slug);
    $typeMeta = $eventTypes->mapWithKeys(fn (\App\Models\EventType $type) => [
        $type->slug => $type->formMeta(),
    ]);
    $defaultEmblems = $eventTypes->mapWithKeys(
        fn (\App\Models\EventType $type) => [$type->slug => $type->invite_icon_url]
    );
    $currentEmblem = $isEdit ? $event->invite_icon_url : null;
    $hasCustomEmblem = $isEdit && $event->hasCustomInviteIcon();

    $normalizeCommittee = static function (array $rows): array {
        return array_values(array_map(static function ($row, $index) {
            $row = is_array($row) ? $row : [];

            return [
                'key' => 'c-'.$index.'-'.($row['id'] ?? uniqid()),
                'id' => $row['id'] ?? null,
                'name' => $row['name'] ?? '',
                'phone' => $row['phone'] ?? '',
                'is_head' => filter_var($row['is_head'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];
        }, $rows, array_keys($rows)));
    };

    if (is_array(old('committee'))) {
        $initialCommittee = $normalizeCommittee(old('committee'));
    } elseif ($isEdit) {
        $initialCommittee = $normalizeCommittee($event->committeeMembers->map(fn ($member) => [
            'id' => $member->id,
            'name' => $member->name,
            'phone' => $member->phone,
            'is_head' => $member->is_head,
        ])->all());
    } else {
        $initialCommittee = $normalizeCommittee([['name' => '', 'phone' => '', 'is_head' => true]]);
    }

    if ($initialCommittee === []) {
        $initialCommittee = $normalizeCommittee([['name' => '', 'phone' => '', 'is_head' => true]]);
    }

    $existingMcs = $isEdit
        ? $event->mcs->keyBy('id')
        : collect();

    $normalizeMcs = static function (array $rows) use ($existingMcs): array {
        return array_values(array_map(static function ($row, $index) use ($existingMcs) {
            $row = is_array($row) ? $row : [];
            $existing = isset($row['id']) ? $existingMcs->get((int) $row['id']) : null;

            return [
                'key' => 'mc-'.$index.'-'.($row['id'] ?? uniqid()),
                'id' => $row['id'] ?? null,
                'name' => $row['name'] ?? '',
                'tag' => $row['tag'] ?? '',
                'description' => $row['description'] ?? '',
                'instagram' => $row['instagram'] ?? '',
                'facebook' => $row['facebook'] ?? '',
                'whatsapp' => $row['whatsapp'] ?? '',
                'photo_url' => $existing?->photo_url,
                'remove_photo' => filter_var($row['remove_photo'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];
        }, $rows, array_keys($rows)));
    };

    if (is_array(old('mcs'))) {
        $initialMcs = $normalizeMcs(old('mcs'));
    } elseif ($isEdit) {
        $initialMcs = $normalizeMcs($event->mcs->map(fn ($mc) => [
            'id' => $mc->id,
            'name' => $mc->name,
            'tag' => $mc->tag,
            'description' => $mc->description,
            'instagram' => $mc->instagram,
            'facebook' => $mc->facebook,
            'whatsapp' => $mc->whatsapp,
        ])->all());
    } else {
        $initialMcs = [];
    }

    $savedGuestName = is_array($event?->settings['poster_guest_name'] ?? null)
        ? $event->settings['poster_guest_name']
        : [];
    $posterNameLayout = [
        'enabled' => filter_var(old('poster_guest_name_enabled', $savedGuestName['enabled'] ?? false), FILTER_VALIDATE_BOOLEAN),
        'x' => (float) old('poster_guest_name_x', $savedGuestName['x'] ?? 50),
        'y' => (float) old('poster_guest_name_y', $savedGuestName['y'] ?? 50),
        'size' => (float) old('poster_guest_name_size', $savedGuestName['size'] ?? 5),
        'color' => old('poster_guest_name_color', $savedGuestName['color'] ?? '#5C4033'),
    ];
    $existingPosterUrl = ($isEdit && $event->hasImagePoster()) ? $event->poster_url : null;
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
    class="space-y-6"
    x-data="eventForm(@js($selectedType), @js($typeMeta), @js($defaultEmblems), @js($currentEmblem), @js($hasCustomEmblem), @js($initialCommittee), @js($initialMcs), @js($existingPosterUrl), @js($posterNameLayout))"
>
    @csrf
    @if($isEdit) @method('PUT') @endif

    <section class="landing-card p-6 space-y-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">1. Type</p>
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Who is this celebration for</h2>
            <p class="mt-1 text-sm text-gray-500">The type controls names on the invitation and the committee label guests will see.</p>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Event Type *</label>
            <select name="event_type" x-model="eventType" required class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
                @foreach($eventTypes as $type)
                    <option value="{{ $type->slug }}">{{ $type->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4" x-show="requiresCouple" x-cloak>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Groom Name *</label>
                <input type="text" name="groom_name" value="{{ old('groom_name', $event?->groom_name ?? '') }}" :required="requiresCouple" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Bride Name *</label>
                <input type="text" name="bride_name" value="{{ old('bride_name', $event?->bride_name ?? '') }}" :required="requiresCouple" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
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
    </section>

    <section class="landing-card p-6 space-y-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">2. Event details</p>
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">When and where</h2>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Event Title *</label>
            <input type="text" name="title" value="{{ old('title', $event?->title ?? '') }}" required class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Shown on the guest invitation page.</p>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">SMS &amp; WhatsApp title</label>
            <input type="text" name="message_title" value="{{ old('message_title', $event?->settings['message_title'] ?? '') }}" maxlength="120" placeholder="e.g. Harusi ya Juma na Amina" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Replaces <code>{event_title}</code> in SMS and WhatsApp messages. Leave empty to use the event title.</p>
            @error('message_title')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Family name</label>
            <input type="text" name="family_name" value="{{ old('family_name', $event?->family_name ?? '') }}" maxlength="255" placeholder="e.g. DAVID MDOKE" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Fills <span class="font-medium">Familia ya …</span> in contribution WhatsApp messages.</p>
            @error('family_name')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
            <textarea name="description" rows="4" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">{{ old('description', $event?->description ?? '') }}</textarea>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Host note</label>
            <p class="mb-2 text-xs text-gray-500 dark:text-gray-400">Two to four sentences shown to every guest on the invitation.</p>
            <textarea name="host_note" rows="4" maxlength="1000" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">{{ old('host_note', $event?->host_note ?? '') }}</textarea>
            @error('host_note')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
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
    </section>

    <section class="landing-card p-6 space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">3. Committee</p>
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white" x-text="committeeLabel"></h2>
                <p class="mt-1 text-sm text-gray-500">Head contacts appear first on the invitation. You can mark more than one person as a head contact.</p>
            </div>
            <button type="button" class="landing-btn-secondary px-4 py-2 text-sm shrink-0" @click="addCommittee()">Add person</button>
        </div>

        <div class="space-y-4">
            <template x-for="(member, index) in committee" :key="member.key">
                <div class="rounded-xl border border-gray-200 dark:border-neutral-800 p-4 space-y-3">
                    <input type="hidden" :name="'committee['+index+'][id]'" :value="member.id || ''">
                    <div class="flex items-center justify-between gap-3">
                        <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                            <input type="checkbox" x-model="member.is_head" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                            <span>Head contact</span>
                        </label>
                        <input type="hidden" :name="'committee['+index+'][is_head]'" :value="member.is_head ? 1 : 0">
                        <button type="button" class="text-sm text-red-600 hover:text-red-800" @click="removeCommittee(index)" x-show="committee.length > 1">Remove</button>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                            <input type="text" :name="'committee['+index+'][name]'" x-model="member.name" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                            <input type="text" :name="'committee['+index+'][phone]'" x-model="member.phone" inputmode="tel" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </section>

    <section class="landing-card p-6 space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">4. Master of ceremonies</p>
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">MC</h2>
                <p class="mt-1 text-sm text-gray-500">Leave this empty if there is no MC. The invitation will hide the section until someone is added.</p>
            </div>
            <button type="button" class="landing-btn-secondary px-4 py-2 text-sm shrink-0" @click="addMc()">Add MC</button>
        </div>

        <p x-show="mcs.length === 0" class="text-sm text-gray-500 rounded-lg bg-gray-50 dark:bg-neutral-900 px-4 py-3">No MC added yet.</p>

        <div class="space-y-4">
            <template x-for="(mc, index) in mcs" :key="mc.key">
                <div class="rounded-xl border border-gray-200 dark:border-neutral-800 p-4 space-y-3">
                    <input type="hidden" :name="'mcs['+index+'][id]'" :value="mc.id || ''">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-gray-900 dark:text-white">MC details</p>
                        <button type="button" class="text-sm text-red-600 hover:text-red-800" @click="removeMc(index)">Remove</button>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                            <input type="text" :name="'mcs['+index+'][name]'" x-model="mc.name" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Badge tag</label>
                            <input type="text" :name="'mcs['+index+'][tag]'" x-model="mc.tag" maxlength="60" placeholder="Host, Hostess, Main MC" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">About the MC</label>
                        <textarea :name="'mcs['+index+'][description]'" x-model="mc.description" rows="3" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg"></textarea>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Instagram</label>
                            <input type="text" :name="'mcs['+index+'][instagram]'" x-model="mc.instagram" maxlength="255" placeholder="@username or URL" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Facebook</label>
                            <input type="text" :name="'mcs['+index+'][facebook]'" x-model="mc.facebook" maxlength="255" placeholder="username or URL" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">WhatsApp</label>
                            <input type="text" :name="'mcs['+index+'][whatsapp]'" x-model="mc.whatsapp" maxlength="40" placeholder="0755 000 000" class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">
                        </div>
                    </div>
                    <p class="text-xs text-gray-500">Leave a social field empty to hide it on the invitation.</p>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Photo</label>
                        <div class="flex items-start gap-4">
                            <div class="h-20 w-20 rounded-xl overflow-hidden bg-gray-100 dark:bg-neutral-800 shrink-0 flex items-center justify-center">
                                <img x-show="mc.preview || (mc.photo_url && !mc.remove_photo)" :src="mc.preview || mc.photo_url" alt="" class="h-full w-full object-cover">
                                <span x-show="!mc.preview && (!mc.photo_url || mc.remove_photo)" class="text-xs text-gray-400">No photo</span>
                            </div>
                            <div class="min-w-0 flex-1 space-y-2">
                                <input type="file" :name="'mcs['+index+'][photo]'" accept="image/jpeg,image/png,image/webp" class="w-full text-sm" @change="previewMc($event, index)">
                                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300" x-show="mc.photo_url && !mc.preview">
                                    <input type="checkbox" x-model="mc.remove_photo" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                                    <span>Remove current photo</span>
                                </label>
                                <input type="hidden" :name="'mcs['+index+'][remove_photo]'" :value="mc.remove_photo ? 1 : 0">
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </section>

    <section class="landing-card p-6 space-y-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">5. Dress code</p>
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Colors and attire</h2>
            <p class="mt-1 text-sm text-gray-500">Upload a simple poster of the event colors and add a short note. This section stays off the invitation until you add it.</p>
        </div>

        @if($isEdit && $event->dress_code_poster_url)
            <img src="{{ $event->dress_code_poster_url }}" alt="Dress code poster" class="h-40 rounded-xl object-cover">
            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <input type="checkbox" name="remove_dress_code_poster" value="1" {{ old('remove_dress_code_poster') ? 'checked' : '' }}>
                Remove current poster
            </label>
        @endif

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Color poster</label>
            <input type="file" name="dress_code_poster" accept="image/jpeg,image/png,image/webp" class="w-full text-sm">
            @error('dress_code_poster')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">About the colors</label>
            <textarea name="dress_code_description" rows="4" placeholder="Guests are invited to wear ivory, gold, and deep burgundy." class="w-full px-4 py-2 border border-gray-200 dark:border-neutral-700 rounded-lg">{{ old('dress_code_description', $event?->dress_code_description ?? '') }}</textarea>
        </div>
    </section>

    <section class="landing-card p-6 space-y-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">6. Invitation media</p>
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Poster and emblem</h2>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Event Poster</label>
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">Still image only (JPG, PNG, WebP). Max 20 MB. Create the poster at <strong>1350 × 1080 px</strong> (landscape 5:4) so it fills the invitation from edge to edge. Keep faces and text in the center; phones crop a little from the left and right.</p>
            @if($isEdit && $event->poster_path && $event->posterIsVideo())
                <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-md px-3 py-2 mb-2">
                    Video posters are no longer supported. Upload a new still image to replace the current video.
                </p>
            @endif
            <input type="file" name="poster" accept="image/jpeg,image/png,image/webp" class="w-full text-sm" @change="onPosterChosen($event)">
            @error('poster')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror

            <div class="mt-4 space-y-3">
                <div>
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Guest name on the share poster</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Turn this on, then drag the poster to drop the name. Each guest’s own name is printed there. The QR code stays at the bottom right.</p>
                </div>
                <input type="hidden" name="poster_guest_name_enabled" value="0">
                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" name="poster_guest_name_enabled" value="1" x-model="nameEnabled" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                    Print each guest’s name
                </label>
                <div class="flex flex-wrap items-end gap-5">
                    <label class="text-sm text-gray-700 dark:text-gray-300">
                        Size
                        <input type="range" name="poster_guest_name_size" min="2" max="14" step="0.5" x-model.number="nameSize" class="mt-1 block w-40">
                    </label>
                    <label class="text-sm text-gray-700 dark:text-gray-300">
                        Color
                        <input type="color" name="poster_guest_name_color" x-model="nameColor" class="mt-1 block h-9 w-14 cursor-pointer bg-transparent">
                    </label>
                </div>
                @error('poster_guest_name_color')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
                <div x-show="posterPreviewUrl" x-cloak>
                    <div
                        x-ref="posterFrame"
                        class="relative inline-block max-w-full cursor-crosshair select-none touch-none"
                        @pointerdown="startNameDrag($event)"
                    >
                        <img :src="posterPreviewUrl" alt="Poster placement" class="pointer-events-none block h-auto max-h-[28rem] w-auto max-w-full rounded-lg border border-gray-200 dark:border-neutral-700">
                        <span
                            x-show="nameEnabled"
                            class="pointer-events-none absolute -translate-x-1/2 -translate-y-1/2 whitespace-nowrap rounded bg-white/85 px-2 py-0.5 font-serif leading-none shadow"
                            :style="nameChipStyle"
                        >Guest name</span>
                    </div>
                </div>
                <p x-show="!posterPreviewUrl" class="text-xs text-gray-500 dark:text-gray-400">Upload a still poster to choose where the name sits.</p>
                <input type="hidden" name="poster_guest_name_x" :value="Number(nameX).toFixed(2)">
                <input type="hidden" name="poster_guest_name_y" :value="Number(nameY).toFixed(2)">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Invitation emblem</label>
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">By default the emblem comes from Event Settings for the selected type. Upload one here to use a custom emblem for this event only (SVG, PNG, JPG or WebP, max 2 MB; transparent background works best).</p>
            <img src="{{ $currentEmblem ?? ($selectedType ? $defaultEmblems[$selectedType] ?? null : null) }}" alt="Invitation emblem preview" class="h-24 w-24 mb-2 object-contain" x-bind:src="emblemPreview">
            <input type="file" name="invite_icon" accept=".svg,image/svg+xml,image/png,image/jpeg,image/webp" class="w-full text-sm" @change="previewEmblem($event)">
            @error('invite_icon')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
            @if($isEdit && $event->hasCustomInviteIcon())
                <label class="mt-2 flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" name="remove_invite_icon" value="1" {{ old('remove_invite_icon') ? 'checked' : '' }}>
                    Remove custom icon (use event type emblem)
                </label>
            @endif
        </div>
    </section>

    <section class="landing-card p-6 space-y-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">7. Settings</p>
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Publishing</h2>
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

        @php
            $selectedTheme = old('invite_theme', $event?->inviteTheme()->value ?? \App\Enums\InviteTheme::default()->value);
        @endphp
        <div>
            <p class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Invitation mood</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-3">This changes paper, ink, and the envelope on the guest link.</p>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5">
                @foreach(\App\Enums\InviteTheme::cases() as $theme)
                    <label class="relative cursor-pointer">
                        <input type="radio" name="invite_theme" value="{{ $theme->value }}" class="peer sr-only" {{ $selectedTheme === $theme->value ? 'checked' : '' }}>
                        <span class="flex h-full flex-col gap-2 rounded-xl border border-gray-200 p-3 transition peer-checked:border-brand-600 peer-checked:ring-2 peer-checked:ring-brand-600/20 dark:border-neutral-700">
                            <span class="flex gap-1">
                                @foreach($theme->swatches() as $hex)
                                    <span class="h-6 w-6 rounded-full ring-1 ring-black/10" style="background: {{ $hex }}"></span>
                                @endforeach
                            </span>
                            <span class="text-xs font-medium text-gray-800 dark:text-gray-200">{{ $theme->label() }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="flex items-center gap-2">
            <input type="checkbox" name="rsvp_enabled" value="1" id="rsvp_enabled" {{ old('rsvp_enabled', $event?->settings['rsvp_enabled'] ?? true) ? 'checked' : '' }}>
            <label for="rsvp_enabled" class="text-sm text-gray-700 dark:text-gray-300">Enable RSVP on invitations</label>
        </div>

        @if(auth()->user()?->isPlatformStaff())
        <div class="flex items-start gap-2">
            <input type="checkbox" name="show_on_website" value="1" id="show_on_website" class="mt-0.5" {{ old('show_on_website', $event?->show_on_website ?? false) ? 'checked' : '' }}>
            <label for="show_on_website" class="text-sm text-gray-700 dark:text-gray-300">
                Show this event on the public events page
                <span class="block text-xs text-gray-500">Only selected events appear in the event gallery on the website.</span>
            </label>
        </div>
        @endif
    </section>

    <div class="flex gap-3">
        <button type="submit" class="px-6 py-2 bg-brand-600 text-white rounded-lg hover:bg-brand-700">{{ $isEdit ? 'Update Event' : 'Create Event' }}</button>
        <a href="{{ $isEdit ? \App\Support\EventWorkspace::route('show', $event) : route('admin.events.index') }}" class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">Cancel</a>
    </div>
</form>

<script>
function eventForm(initialType, typeMeta, defaultEmblems, currentEmblem, hasCustom, initialCommittee, initialMcs, posterUrl, nameLayout) {
    const layout = nameLayout || {};
    return {
        eventType: initialType,
        typeMeta,
        defaultEmblems,
        hasCustom,
        selectedFileUrl: null,
        committee: initialCommittee || [],
        mcs: initialMcs || [],
        posterPreviewUrl: posterUrl || null,
        posterObjectUrl: null,
        savedPosterUrl: posterUrl || null,
        nameEnabled: !!layout.enabled,
        nameX: Number(layout.x ?? 50),
        nameY: Number(layout.y ?? 50),
        nameSize: Number(layout.size ?? 5),
        nameColor: layout.color || '#5C4033',
        get meta() {
            return this.typeMeta[this.eventType] || { requiresCouple: false, requiresPerson: true, personLabel: 'Honoree Name', personHint: null, committeeLabel: 'Committee' };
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
        get committeeLabel() {
            return this.meta.committeeLabel || 'Committee';
        },
        get emblemPreview() {
            if (this.selectedFileUrl) {
                return this.selectedFileUrl;
            }
            if (this.hasCustom && currentEmblem) {
                return currentEmblem;
            }
            return this.defaultEmblems[this.eventType] || Object.values(this.defaultEmblems)[0];
        },
        previewEmblem(event) {
            const file = event.target.files && event.target.files[0];
            if (this.selectedFileUrl) {
                URL.revokeObjectURL(this.selectedFileUrl);
            }
            this.selectedFileUrl = file ? URL.createObjectURL(file) : null;
        },
        addCommittee() {
            this.committee.push({
                key: 'c-' + Date.now() + '-' + this.committee.length,
                id: null,
                name: '',
                phone: '',
                is_head: this.committee.length === 0,
            });
        },
        removeCommittee(index) {
            this.committee.splice(index, 1);
            if (this.committee.length === 0) {
                this.addCommittee();
            }
        },
        addMc() {
            this.mcs.push({
                key: 'mc-' + Date.now() + '-' + this.mcs.length,
                id: null,
                name: '',
                tag: '',
                description: '',
                instagram: '',
                facebook: '',
                whatsapp: '',
                photo_url: null,
                preview: null,
                remove_photo: false,
            });
        },
        removeMc(index) {
            const row = this.mcs[index];
            if (row && row.preview) {
                URL.revokeObjectURL(row.preview);
            }
            this.mcs.splice(index, 1);
        },
        previewMc(event, index) {
            const file = event.target.files && event.target.files[0];
            const row = this.mcs[index];
            if (!row) return;
            if (row.preview) {
                URL.revokeObjectURL(row.preview);
            }
            row.preview = file ? URL.createObjectURL(file) : null;
            if (file) {
                row.remove_photo = false;
            }
        },
        get nameChipStyle() {
            const scale = (0.65 + (Number(this.nameSize) || 5) / 12).toFixed(2);
            return `left:${this.nameX}%;top:${this.nameY}%;color:${this.nameColor};font-size:${scale}rem;`;
        },
        onPosterChosen(event) {
            const file = event.target.files && event.target.files[0];
            if (this.posterObjectUrl) {
                URL.revokeObjectURL(this.posterObjectUrl);
                this.posterObjectUrl = null;
            }
            if (file) {
                this.posterObjectUrl = URL.createObjectURL(file);
                this.posterPreviewUrl = this.posterObjectUrl;
            } else {
                this.posterPreviewUrl = this.savedPosterUrl;
            }
        },
        startNameDrag(event) {
            if (!this.nameEnabled || !this.posterPreviewUrl) return;
            event.preventDefault();
            const move = (e) => this.moveGuestName(e);
            const stop = () => {
                window.removeEventListener('pointermove', move);
                window.removeEventListener('pointerup', stop);
                window.removeEventListener('pointercancel', stop);
            };
            this.moveGuestName(event);
            window.addEventListener('pointermove', move);
            window.addEventListener('pointerup', stop);
            window.addEventListener('pointercancel', stop);
        },
        moveGuestName(event) {
            const frame = this.$refs.posterFrame;
            if (!frame) return;
            const rect = frame.getBoundingClientRect();
            if (!rect.width || !rect.height) return;
            const x = ((event.clientX - rect.left) / rect.width) * 100;
            const y = ((event.clientY - rect.top) / rect.height) * 100;
            this.nameX = Math.round(Math.min(98, Math.max(2, x)) * 100) / 100;
            this.nameY = Math.round(Math.min(98, Math.max(2, y)) * 100) / 100;
        },
    };
}
</script>
