<x-event-workspace-layout>
    <div class="pt-6">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'overview'])

        @include('admin.events.partials.invite-credentials')

        <div class="mb-6 flex justify-between items-start">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">{{ $event->title }}</h1>
                <p class="text-gray-600 dark:text-gray-400 mt-1">{{ $event->display_name }} · {{ $event->event_date->format('l, M d, Y h:i A') }}</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    <span class="inline-block px-2 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-700 dark:text-gray-300">{{ $event->typeLabel() }}</span>
                    <span class="inline-block px-2 py-1 text-xs font-medium rounded-full {{ $event->status_badge_color }}">{{ $event->status->label() }}</span>
                    @if($event->isSample())
                        <span class="inline-block px-2 py-1 text-xs font-medium rounded-full bg-amber-100 text-amber-800">Sample card</span>
                    @endif
                </div>
            </div>
            @if(in_array($event->status->value, ['published', 'active', 'completed']))
            <a href="{{ route('event.story', $event) }}" target="_blank" class="text-sm text-brand-600 hover:text-brand-800">View Public Page</a>
            @else
            <span class="text-sm text-gray-400 dark:text-gray-500">Publish event to enable public page</span>
            @endif
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <div class="landing-card p-4 border-gray-200 dark:border-neutral-800">
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Guests</p>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['total_guests']) }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ number_format($stats['expected_heads']) }} expected headcount</p>
            </div>
            <div class="landing-card p-4 border-gray-200 dark:border-neutral-800">
                <p class="text-sm text-gray-500 dark:text-gray-400">Invites Sent</p>
                <p class="text-2xl font-bold text-brand-600">{{ number_format($stats['invites_sent']) }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ $stats['invite_rate'] }}% received · {{ number_format($stats['invites_pending']) }} pending</p>
            </div>
            <div class="landing-card p-4 border-gray-200 dark:border-neutral-800">
                <p class="text-sm text-gray-500 dark:text-gray-400">RSVP Attending</p>
                <p class="text-2xl font-bold text-blue-600">{{ number_format($stats['rsvp_attending']) }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ $stats['rsvp_rate'] }}% responded</p>
            </div>
            <div class="landing-card p-4 border-gray-200 dark:border-neutral-800">
                <p class="text-sm text-gray-500 dark:text-gray-400">Arrived</p>
                <p class="text-2xl font-bold text-green-600">{{ number_format($stats['totalArrived']) }} <span class="text-sm text-gray-400 font-normal">/ {{ number_format($stats['expectedHeads'] ?? $stats['expected_heads'] ?? 0) }}</span></p>
                <p class="text-xs text-gray-400 mt-1">
                    {{ $stats['arrival_rate'] }}% arrival rate
                    @if(($stats['totalPartiallyCheckedIn'] ?? 0) > 0)
                        · {{ number_format($stats['totalPartiallyCheckedIn']) }} partial
                    @endif
                </p>
            </div>
            <div class="landing-card p-4 border-gray-200 dark:border-neutral-800">
                <p class="text-sm text-gray-500 dark:text-gray-400">Contributions</p>
                <p class="text-2xl font-bold text-brand-600">TZS {{ number_format($stats['totalContributions'], 0) }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ number_format($stats['contributor_count']) }} contributor(s)</p>
            </div>
            <div class="landing-card p-4 border-gray-200 dark:border-neutral-800">
                <p class="text-sm text-gray-500 dark:text-gray-400">With Phone</p>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['with_phone']) }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ number_format($stats['without_phone']) }} without phone</p>
            </div>
            <div class="landing-card p-4 border-gray-200 dark:border-neutral-800">
                <p class="text-sm text-gray-500 dark:text-gray-400">Seated Guests</p>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['seated_guests']) }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ number_format($stats['unseated_guests']) }} unassigned</p>
            </div>
            <div class="landing-card p-4 border-gray-200 dark:border-neutral-800">
                <p class="text-sm text-gray-500 dark:text-gray-400">QR Codes</p>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['with_qr']) }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ number_format($stats['vip_guests']) }} VIP guest(s)</p>
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4 mb-8">
            <div class="landing-card p-4">
                <p class="text-xs text-gray-500 dark:text-gray-400">Not Attending</p>
                <p class="text-lg font-semibold text-red-600">{{ number_format($stats['rsvp_not_attending']) }}</p>
            </div>
            <div class="landing-card p-4">
                <p class="text-xs text-gray-500 dark:text-gray-400">RSVP Maybe</p>
                <p class="text-lg font-semibold text-amber-600">{{ number_format($stats['rsvp_maybe']) }}</p>
            </div>
            <div class="landing-card p-4">
                <p class="text-xs text-gray-500 dark:text-gray-400">RSVP Pending</p>
                <p class="text-lg font-semibold text-gray-700 dark:text-gray-300">{{ number_format($stats['rsvp_pending']) }}</p>
            </div>
            <div class="landing-card p-4">
                <p class="text-xs text-gray-500 dark:text-gray-400">Single / Double</p>
                <p class="text-lg font-semibold text-gray-900 dark:text-white">{{ number_format($stats['single_guests']) }} / {{ number_format($stats['double_guests']) }}</p>
            </div>
            <div class="landing-card p-4">
                <p class="text-xs text-gray-500 dark:text-gray-400">Avg Contribution</p>
                <p class="text-lg font-semibold text-gray-900 dark:text-white">TZS {{ number_format($stats['average_contribution'], 0) }}</p>
            </div>
            <div class="landing-card p-4">
                <p class="text-xs text-gray-500 dark:text-gray-400">Tables / Capacity</p>
                <p class="text-lg font-semibold text-gray-900 dark:text-white">{{ number_format($stats['tables_count']) }} / {{ number_format($stats['table_capacity']) }}</p>
            </div>
        </div>

        <div class="grid md:grid-cols-3 gap-6 mb-8">
            <div class="landing-card p-6">
                <h2 class="font-semibold text-gray-900 mb-4">RSVP Status</h2>
                <div class="h-56"><canvas id="rsvpChart"></canvas></div>
            </div>
            <div class="landing-card p-6">
                <h2 class="font-semibold text-gray-900 mb-4">Attendance</h2>
                <div class="h-56"><canvas id="attendanceChart"></canvas></div>
            </div>
            <div class="landing-card p-6">
                <h2 class="font-semibold text-gray-900 mb-4">Invites Received</h2>
                <div class="h-56"><canvas id="invitesChart"></canvas></div>
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-6 mb-8">
            <div class="landing-card p-6">
                <h2 class="font-semibold text-gray-900 mb-1">Check-ins</h2>
                <p class="text-xs text-gray-400 mb-4">Last 14 days</p>
                <div class="h-64"><canvas id="checkInsChart"></canvas></div>
            </div>
            <div class="landing-card p-6">
                <h2 class="font-semibold text-gray-900 mb-1">Contributions</h2>
                <p class="text-xs text-gray-400 mb-4">Last 14 days (TZS)</p>
                <div class="h-64"><canvas id="contributionsChart"></canvas></div>
            </div>
            <div class="landing-card p-6">
                <h2 class="font-semibold text-gray-900 mb-1">Invites Sent</h2>
                <p class="text-xs text-gray-400 mb-4">Last 14 days</p>
                <div class="h-64"><canvas id="invitesTrendChart"></canvas></div>
            </div>
            <div class="landing-card p-6">
                <h2 class="font-semibold text-gray-900 mb-4">Guest Category</h2>
                <div class="h-64"><canvas id="categoryChart"></canvas></div>
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-6 mb-8">
            <div class="landing-card p-6">
                <h2 class="font-semibold text-gray-900 mb-4">Event Details</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-gray-500">Type</dt><dd class="text-gray-900">{{ $event->typeLabel() }}</dd></div>
                    @if($event->isCoupleEvent())
                    <div class="flex justify-between"><dt class="text-gray-500">Groom</dt><dd class="text-gray-900">{{ $event->groom_name }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Bride</dt><dd class="text-gray-900">{{ $event->bride_name }}</dd></div>
                    @elseif($event->person_name)
                    <div class="flex justify-between"><dt class="text-gray-500">{{ $event->typePersonLabel() }}</dt><dd class="text-gray-900">{{ $event->person_name }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-gray-500">Venue</dt><dd class="text-gray-900">{{ $event->venue }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Owner</dt><dd class="text-gray-900 text-right ml-4">
                        @if($event->hasClientOwner())
                            {{ $event->owner->name }} · {{ $event->owner->email }}
                        @else
                            <span class="text-amber-700">Not assigned yet</span>
                            @can('manageStaff', $event)
                                · <a href="{{ \App\Support\EventWorkspace::route('staff.index', $event) }}" class="text-brand-600 hover:underline">Assign in Staff</a>
                            @endcan
                        @endif
                    </dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">{{ $event->committeeLabel() }}</dt>
                        <dd class="text-gray-900 text-right ml-4">
                            @if($event->committeeMembers->isNotEmpty())
                                {{ $event->committeeMembers->map(fn ($member) => $member->name.($member->is_head ? ' (head)' : ''))->join(', ') }}
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="flex justify-between"><dt class="text-gray-500">Staff</dt><dd class="text-gray-900">{{ number_format($stats['staff_count']) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Paid Guests</dt><dd class="text-gray-900">{{ number_format($stats['paid_guests']) }}</dd></div>
                    @if($event->location_map_url)
                    <div><a href="{{ $event->location_map_url }}" target="_blank" class="text-brand-600 hover:underline">View on Map</a></div>
                    @endif
                </dl>
            </div>
            @if($event->poster_url)
            <div class="landing-card overflow-hidden">
                <x-event-poster :event="$event" alt="Event poster" class="w-full h-64 object-cover" />
            </div>
            @elseif(! empty($stats['charts']['vip']['data']))
            <div class="landing-card p-6">
                <h2 class="font-semibold text-gray-900 mb-4">VIP Categories</h2>
                <div class="h-64"><canvas id="vipChart"></canvas></div>
            </div>
            @endif
        </div>

        @if($event->poster_url && ! empty($stats['charts']['vip']['data']))
        <div class="landing-card p-6 mb-8">
            <h2 class="font-semibold text-gray-900 mb-4">VIP Categories</h2>
            <div class="h-64 max-w-xl mx-auto"><canvas id="vipChart"></canvas></div>
        </div>
        @endif
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script>
        (() => {
            if (typeof Chart === 'undefined') return;

            const brand = '#7d0a0a';
            const doughnutOptions = {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
            };
            const lineOptions = {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
            };

            const doughnut = (id, labels, data, colors) => {
                const el = document.getElementById(id);
                if (!el) return;
                new Chart(el, {
                    type: 'doughnut',
                    data: { labels, datasets: [{ data, backgroundColor: colors }] },
                    options: doughnutOptions,
                });
            };

            doughnut('rsvpChart', @json($stats['charts']['rsvp']['labels']), @json($stats['charts']['rsvp']['data']), ['#16a34a', '#dc2626', '#d97706', '#9ca3af']);
            doughnut('attendanceChart', @json($stats['charts']['attendance']['labels']), @json($stats['charts']['attendance']['data']), ['#16a34a', '#e5e7eb']);
            doughnut('invitesChart', @json($stats['charts']['invites']['labels']), @json($stats['charts']['invites']['data']), [brand, '#e5e7eb']);

            const categoryLabels = @json($stats['charts']['category']['labels']);
            const categoryData = @json($stats['charts']['category']['data']);
            const categoryEl = document.getElementById('categoryChart');
            if (categoryEl) {
                new Chart(categoryEl, {
                    type: 'bar',
                    data: {
                        labels: categoryLabels,
                        datasets: [{ data: categoryData, backgroundColor: brand, borderRadius: 6 }],
                    },
                    options: { ...lineOptions, plugins: { legend: { display: false } } },
                });
            }

            doughnut('vipChart', @json($stats['charts']['vip']['labels']), @json($stats['charts']['vip']['data']), [brand, '#c44', '#d97706', '#2563eb', '#0d9488']);

            const line = (id, labels, data, color, fill) => {
                const el = document.getElementById(id);
                if (!el) return;
                new Chart(el, {
                    type: 'line',
                    data: {
                        labels,
                        datasets: [{
                            data,
                            borderColor: color,
                            backgroundColor: fill,
                            fill: true,
                            tension: 0.3,
                            pointRadius: 3,
                        }],
                    },
                    options: lineOptions,
                });
            };

            line('checkInsChart', @json($stats['charts']['check_ins']['labels']), @json($stats['charts']['check_ins']['data']), '#16a34a', 'rgba(22,163,74,0.12)');
            line('invitesTrendChart', @json($stats['charts']['invites_trend']['labels']), @json($stats['charts']['invites_trend']['data']), brand, 'rgba(142,22,22,0.12)');

            const contribEl = document.getElementById('contributionsChart');
            if (contribEl) {
                new Chart(contribEl, {
                    type: 'bar',
                    data: {
                        labels: @json($stats['charts']['contributions']['labels']),
                        datasets: [{
                            data: @json($stats['charts']['contributions']['data']),
                            backgroundColor: brand,
                            borderRadius: 6,
                        }],
                    },
                    options: {
                        ...lineOptions,
                        scales: { y: { beginAtZero: true } },
                    },
                });
            }
        })();
    </script>
</x-event-workspace-layout>
