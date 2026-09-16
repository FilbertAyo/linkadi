<x-admin-layout>
    <div class="pt-6">
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Sample Cards</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-400">
                The permanent sample invitation sent when someone requests a test card. Update names, photos, and details using the event editor.
            </p>
        </div>

        <div class="space-y-6">
            @forelse($sampleInvitations as $sample)
                @php
                    $event = $sample->event;
                    $inviteCode = $sample->inviteCode();
                    $previewUrl = $inviteCode ? route('invitation.short', $inviteCode) : null;
                @endphp
                <div class="landing-card p-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                                    {{ $event?->display_name ?: $event?->title ?: ucfirst(str_replace('_', ' ', $sample->slug)) }}
                                </h2>
                                <span class="inline-block rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">Sample</span>
                                @if(! $sample->is_active)
                                    <span class="inline-block rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">Inactive</span>
                                @endif
                            </div>
                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                {{ $event?->typeLabel() }}
                                @if($event?->event_date)
                                    · {{ $event->event_date->format('M d, Y') }}
                                @endif
                                @if($event?->venue)
                                    · {{ $event->venue }}
                                @endif
                            </p>
                            <p class="mt-2 text-sm text-gray-500">
                                {{ number_format($sample->requests_count) }} test card {{ \Illuminate\Support\Str::plural('request', $sample->requests_count) }}
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if($previewUrl)
                                <a href="{{ $previewUrl }}" target="_blank" rel="noopener" class="landing-btn-secondary px-4 py-2 text-sm">Preview</a>
                            @endif
                            @if($event)
                                <a href="{{ route('admin.events.guests.index', $event) }}" class="landing-btn-secondary px-4 py-2 text-sm">View guests</a>
                                <a href="{{ route('admin.events.edit', $event) }}" class="landing-btn-primary px-4 py-2 text-sm">Edit invitation</a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="landing-card p-8 text-center text-gray-500 dark:text-gray-400">
                    No sample invitations yet. Run the sample wedding seeder.
                </div>
            @endforelse
        </div>

        <div class="mt-10">
            <h2 class="mb-4 text-xl font-semibold text-gray-900 dark:text-white">Recent test card requests</h2>
            <div class="landing-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-neutral-800">
                        <thead class="bg-gray-50 dark:bg-neutral-900">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Phone</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Sent via</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Sent</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-neutral-800">
                            @forelse($requests as $request)
                                <tr class="hover:bg-gray-50 dark:hover:bg-neutral-900">
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900 dark:text-white">{{ $request->name }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">{{ $request->phone }}</td>
                                    <td class="px-6 py-4 text-sm capitalize text-gray-600 dark:text-gray-400">{{ $request->status }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">
                                        {{ $request->sentViaLabels() !== [] ? implode(' · ', $request->sentViaLabels()) : '—' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">
                                        {{ $request->sent_at?->timezone(config('app.timezone'))->format('M d, Y h:i A') ?: '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-gray-500">No test card requests yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($requests->total() > 0)
                <div class="mt-4">{{ $requests->links() }}</div>
            @endif
        </div>
    </div>
</x-admin-layout>
