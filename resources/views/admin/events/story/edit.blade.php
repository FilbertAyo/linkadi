<x-event-workspace-layout>
    <div class="pt-6">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'story'])

        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Event Story Page</h1>

        <form method="POST" action="{{ \App\Support\EventWorkspace::route('story.update', $event) }}" class="landing-card p-6 space-y-6" enctype="multipart/form-data">
            @csrf @method('PUT')

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Couple Story</label>
                <textarea name="couple_story" rows="6" class="w-full px-4 py-2 border rounded-lg">{{ old('couple_story', $event->story?->couple_story) }}</textarea>
            </div>

            @php
                $timeline = array_values(old('timeline', $event->story?->timeline ?: []) ?: [['year' => '', 'title' => '', 'description' => '']]);
                $schedule = array_values(old('program_schedule', $event->story?->program_schedule ?: []) ?: [['time' => '', 'activity' => '']]);
            @endphp

            <div x-data="{ items: @js($timeline) }">
                <label class="block text-sm font-medium text-gray-700 mb-2">Timeline</label>
                <input type="hidden" name="timeline" value="">
                <template x-for="(item, i) in items" :key="i">
                    <div class="grid grid-cols-[1fr_1fr_1fr_auto] gap-2 mb-2">
                        <input type="text" :name="`timeline[${i}][year]`" x-model="item.year" placeholder="Year" class="px-3 py-2 border rounded-lg text-sm">
                        <input type="text" :name="`timeline[${i}][title]`" x-model="item.title" placeholder="Title" class="px-3 py-2 border rounded-lg text-sm">
                        <input type="text" :name="`timeline[${i}][description]`" x-model="item.description" placeholder="Description" class="px-3 py-2 border rounded-lg text-sm">
                        <button type="button" @click="items.splice(i, 1)" class="px-3 text-sm text-red-600 hover:text-red-800" aria-label="Remove timeline entry">Remove</button>
                    </div>
                </template>
                <button type="button" @click="items.push({ year: '', title: '', description: '' })" class="mt-1 text-sm font-medium text-brand-600 hover:text-brand-800">+ Add timeline entry</button>
            </div>

            <div x-data="{ items: @js($schedule) }">
                <label class="block text-sm font-medium text-gray-700 mb-2">Program Schedule</label>
                <p class="mb-2 text-xs text-gray-500">The program of the day also appears on each guest invitation.</p>
                <input type="hidden" name="program_schedule" value="">
                <template x-for="(item, i) in items" :key="i">
                    <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,2fr)_auto] gap-2 mb-2">
                        <input type="text" :name="`program_schedule[${i}][time]`" x-model="item.time" placeholder="Time (e.g. 18:00)" class="px-3 py-2 border rounded-lg text-sm">
                        <input type="text" :name="`program_schedule[${i}][activity]`" x-model="item.activity" placeholder="Activity" class="px-3 py-2 border rounded-lg text-sm">
                        <button type="button" @click="items.splice(i, 1)" class="px-3 text-sm text-red-600 hover:text-red-800" aria-label="Remove schedule item">Remove</button>
                    </div>
                </template>
                <button type="button" @click="items.push({ time: '', activity: '' })" class="mt-1 text-sm font-medium text-brand-600 hover:text-brand-800">+ Add schedule item</button>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Program image</label>
                <p class="mb-2 text-xs text-gray-500">One photo shown on the right of the invitation program card. The card appears only when a timetable exists.</p>
                @if($event->story?->program_image_url)
                    <img src="{{ $event->story->program_image_url }}" alt="Program image" class="h-40 rounded-xl object-cover mb-2">
                    <label class="mb-2 flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="remove_program_image" value="1" {{ old('remove_program_image') ? 'checked' : '' }}>
                        Remove program image
                    </label>
                @endif
                <input type="file" name="program_image" accept="image/jpeg,image/png,image/webp" class="w-full text-sm">
                @error('program_image')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="px-6 py-2 bg-brand-600 text-white rounded-lg">Save Story</button>
        </form>
    </div>
</x-event-workspace-layout>
