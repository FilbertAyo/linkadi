<x-event-workspace-layout>
    <div class="pt-6">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'story'])

        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Event Story Page</h1>

        <form method="POST" action="{{ \App\Support\EventWorkspace::route('story.update', $event) }}" class="landing-card p-6 space-y-6">
            @csrf @method('PUT')

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Couple Story</label>
                <textarea name="couple_story" rows="6" class="w-full px-4 py-2 border rounded-lg">{{ old('couple_story', $event->story?->couple_story) }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Timeline (JSON entries)</label>
                @php $timeline = old('timeline', $event->story?->timeline ?? [['year' => '', 'title' => '', 'description' => '']]); @endphp
                @foreach($timeline as $i => $item)
                <div class="grid grid-cols-3 gap-2 mb-2">
                    <input type="text" name="timeline[{{ $i }}][year]" value="{{ $item['year'] ?? '' }}" placeholder="Year" class="px-3 py-2 border rounded-lg text-sm">
                    <input type="text" name="timeline[{{ $i }}][title]" value="{{ $item['title'] ?? '' }}" placeholder="Title" class="px-3 py-2 border rounded-lg text-sm">
                    <input type="text" name="timeline[{{ $i }}][description]" value="{{ $item['description'] ?? '' }}" placeholder="Description" class="px-3 py-2 border rounded-lg text-sm">
                </div>
                @endforeach
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Program Schedule</label>
                @php $schedule = old('program_schedule', $event->story?->program_schedule ?? [['time' => '', 'activity' => '']]); @endphp
                @foreach($schedule as $i => $item)
                <div class="grid grid-cols-2 gap-2 mb-2">
                    <input type="text" name="program_schedule[{{ $i }}][time]" value="{{ $item['time'] ?? '' }}" placeholder="Time" class="px-3 py-2 border rounded-lg text-sm">
                    <input type="text" name="program_schedule[{{ $i }}][activity]" value="{{ $item['activity'] ?? '' }}" placeholder="Activity" class="px-3 py-2 border rounded-lg text-sm">
                </div>
                @endforeach
            </div>

            <button type="submit" class="px-6 py-2 bg-brand-600 text-white rounded-lg">Save Story</button>
        </form>
    </div>
</x-event-workspace-layout>
