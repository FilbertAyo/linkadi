<x-event-workspace-layout>
    <div class="pt-6">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'reports'])

        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Contribution Analytics</h1>

        <div class="grid md:grid-cols-3 gap-4 mb-8">
            <div class="bg-white p-6 rounded-lg shadow border">
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Contributions</p>
                <p class="text-3xl font-bold text-brand-600">TZS {{ number_format($analytics['total'], 0) }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ $analytics['contributor_count'] }} contributor(s)</p>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border">
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Invited</p>
                <p class="text-3xl font-bold">{{ $stats['totalInvited'] }}</p>
            </div>
            <div class="bg-white p-6 rounded-lg shadow border">
                <p class="text-sm text-gray-500 dark:text-gray-400">Arrival Rate</p>
                <p class="text-3xl font-bold text-green-600">
                    {{ $stats['totalInvited'] > 0 ? round(($stats['totalArrived'] / $stats['totalInvited']) * 100) : 0 }}%
                </p>
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-6">
            <div class="landing-card p-6">
                <h2 class="font-semibold mb-4">By Category</h2>
                <canvas id="categoryChart" height="200"></canvas>
            </div>
            <div class="landing-card p-6">
                <h2 class="font-semibold mb-4">Top Contributors</h2>
                <ul class="space-y-2">
                    @foreach($analytics['top_contributors'] as $guest)
                    <li class="flex justify-between text-sm">
                        <span>{{ $guest->full_name }}</span>
                        <span class="font-medium">TZS {{ number_format($guest->contribution?->amount ?? 0, 0) }}</span>
                    </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        new Chart(document.getElementById('categoryChart'), {
            type: 'doughnut',
            data: {
                labels: @json($analytics['by_category']->pluck('category')),
                datasets: [{ data: @json($analytics['by_category']->pluck('total')), backgroundColor: ['#7d0a0a','#c44','#e88','#fbb','#ddd'] }]
            }
        });
    </script>
</x-event-workspace-layout>
