<x-event-workspace-layout>
    <div class="pt-6">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'reports'])

        <div class="mb-6 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Reports</h1>
            <a href="{{ \App\Support\EventWorkspace::route('reports.analytics', $event) }}" class="px-4 py-2 bg-brand-600 text-white rounded-lg">Contribution Analytics</a>
        </div>

        <div class="grid md:grid-cols-2 gap-6">
            @foreach([
                'guest_list' => 'Guest List',
                'attendance' => 'Attendance Report',
                'contributions' => 'Contribution Report',
                'check_ins' => 'Check-in Report',
                'financial_summary' => 'Financial Summary',
                'event_summary' => 'Event Summary',
            ] as $type => $label)
            <div class="landing-card p-6">
                <h3 class="font-semibold text-gray-900 mb-4">{{ $label }}</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach(['pdf', 'excel', 'csv'] as $format)
                    <a href="{{ \App\Support\EventWorkspace::route('reports.download', ['event' => $event, 'type' => $type, 'format' => $format]) }}"
                       class="px-3 py-1.5 text-sm bg-gray-100 hover:bg-gray-200 rounded-lg uppercase">{{ $format }}</a>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>
    </div>
</x-event-workspace-layout>
