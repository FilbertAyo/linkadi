<x-admin-layout>
    <div class="pt-6">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'import'])

        <h1 class="text-2xl font-bold text-gray-900 mb-6">Import Guests</h1>

        <div class="bg-white shadow rounded-lg border p-6 mb-8 max-w-2xl">
            <h2 class="font-semibold mb-4">Upload Excel File</h2>
            <p class="text-sm text-gray-600 mb-4">Expected columns: Full Name, Phone Number, Amount Contributed, Payment Date, Guest Category, Notes</p>
            <form method="POST" action="{{ route('admin.events.import.store', $event) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="w-full text-sm">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Duplicate Phone Handling</label>
                    <select name="duplicate_action" class="w-full px-4 py-2 border rounded-lg">
                        <option value="skip">Skip duplicates</option>
                        <option value="merge">Merge/update duplicates</option>
                    </select>
                </div>
                <button type="submit" class="px-6 py-2 bg-brand-600 text-white rounded-lg">Start Import</button>
            </form>
        </div>

        <div class="bg-white shadow rounded-lg border overflow-hidden">
            <h2 class="font-semibold p-4 border-b">Import History</h2>
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Success</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Errors</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">By</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Report</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($imports as $import)
                    <tr>
                        <td class="px-4 py-3 text-sm">{{ $import->created_at->format('M d, Y H:i') }}</td>
                        <td class="px-4 py-3 text-sm capitalize">{{ $import->status }}</td>
                        <td class="px-4 py-3 text-sm text-green-600">{{ $import->success_count }}</td>
                        <td class="px-4 py-3 text-sm text-red-600">{{ $import->error_count }}</td>
                        <td class="px-4 py-3 text-sm">{{ $import->importer->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-right text-sm">
                            @if($import->error_report_path)
                                <a href="{{ route('admin.events.import.errors', [$event, $import]) }}" class="text-brand-600">Download Errors</a>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No imports yet</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $imports->links() }}</div>
        </div>
    </div>
</x-admin-layout>
