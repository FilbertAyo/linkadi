<x-admin-layout>
    <div class="pt-6">
        <div class="mb-6">
            <a href="{{ route('admin.staff-monitoring.index') }}" class="text-sm text-gray-600 hover:text-gray-900">← Back to staff monitoring</a>
            <h1 class="text-3xl font-bold text-gray-900 mt-2">{{ $staff->name }}</h1>
            <p class="text-gray-600 mt-1">{{ $staff->email }}</p>
        </div>

        <div class="grid grid-cols-1 gap-4 mb-6 sm:grid-cols-2 lg:grid-cols-4">
            <div class="bg-white shadow rounded-lg p-4 border border-gray-200">
                <div class="text-sm font-medium text-gray-500">Cards assigned</div>
                <div class="text-2xl font-bold text-gray-900">{{ $assigned }}</div>
            </div>
            <div class="bg-white shadow rounded-lg p-4 border border-gray-200">
                <div class="text-sm font-medium text-gray-500">Sold</div>
                <div class="text-2xl font-bold text-emerald-600">{{ $sold }}</div>
            </div>
            <div class="bg-white shadow rounded-lg p-4 border border-gray-200">
                <div class="text-sm font-medium text-gray-500">Remaining stock</div>
                <div class="text-2xl font-bold text-amber-600">{{ $remaining }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="bg-white shadow rounded-lg border border-gray-200">
                <div class="p-6">
                    <h2 class="text-lg font-bold text-gray-900 mb-4">Current stock by type</h2>
                    @if($stockByType->isNotEmpty())
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50"><tr><th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Type</th><th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Qty</th></tr></thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach($stockByType as $typeName => $count)
                                    <tr><td class="px-4 py-2 text-sm text-gray-900">{{ $typeName }}</td><td class="px-4 py-2 text-sm text-right font-medium">{{ $count }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="text-sm text-gray-500">No cards currently in stock.</p>
                    @endif
                </div>
            </div>
            <div class="bg-white shadow rounded-lg border border-gray-200">
                <div class="p-6">
                    <h2 class="text-lg font-bold text-gray-900 mb-4">Recent sales</h2>
                    @if($recentSales->isNotEmpty())
                        <ul class="space-y-2">
                            @foreach($recentSales as $sale)
                                <li class="flex justify-between text-sm">
                                    <a href="{{ route('admin.nfc-cards.show', $sale->nfcCard) }}" class="text-indigo-600 hover:text-indigo-900">{{ $sale->nfcCard->card_number ?? '—' }}</a>
                                    <span class="text-gray-500">{{ $sale->sold_at->format('M d, H:i') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-sm text-gray-500">No sales yet.</p>
                    @endif
                    <a href="{{ route('admin.sales.index', ['staff_id' => $staff->id]) }}" class="mt-2 inline-block text-sm text-indigo-600 hover:text-indigo-900">View all sales →</a>
                </div>
            </div>
        </div>

        <div class="mt-6 bg-white shadow rounded-lg border border-gray-200">
            <div class="p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Recent activity</h2>
                @if($recentActivity->isNotEmpty())
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50"><tr><th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Time</th><th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Action</th><th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Description</th></tr></thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach($recentActivity as $log)
                                <tr>
                                    <td class="px-4 py-2 text-sm text-gray-500">{{ $log->created_at->format('M d, Y H:i') }}</td>
                                    <td class="px-4 py-2 text-sm"><span class="px-2 py-0.5 rounded bg-gray-100 text-gray-800">{{ $log->action }}</span></td>
                                    <td class="px-4 py-2 text-sm text-gray-600">{{ $log->description ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <a href="{{ route('admin.staff-activity.index', ['user_id' => $staff->id]) }}" class="mt-2 inline-block text-sm text-indigo-600 hover:text-indigo-900">View all activity →</a>
                @else
                    <p class="text-sm text-gray-500">No activity yet.</p>
                @endif
            </div>
        </div>
    </div>
</x-admin-layout>
