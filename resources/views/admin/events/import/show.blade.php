<x-admin-layout>
    <div class="pt-6">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'import'])

        <h1 class="text-2xl font-bold text-gray-900 mb-6">Import Guests</h1>

        <div class="bg-white shadow rounded-lg border p-6 mb-8 max-w-6xl">
            <div class="flex justify-between items-center mb-4">
                <h2 class="font-semibold">Upload Excel File</h2>
                <a href="{{ route('admin.events.import.template', $event) }}" class="inline-flex items-center px-3 py-1.5 text-sm font-medium text-brand-600 bg-brand-50 rounded-lg hover:bg-brand-100 transition-colors">
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                    </svg>
                    Download Excel Template
                </a>
            </div>
            <p class="text-sm text-gray-600 mb-4">
                <span class="font-medium text-gray-900">Required fields:</span> Full Name, Amount Contributed<br>
                <span class="font-medium text-gray-900">Optional fields:</span> Phone Number, Payment Date, Guest Category (Single/Double), Notes
            </p>
            <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                <p class="font-medium">Phone numbers and Excel</p>
                <p class="mt-1">Download the Excel template and paste phones into the <strong>Phone Number</strong> column. That column is formatted as Text so values like <code class="bg-amber-100 px-1 rounded">+255715022228</code> are not converted to <code class="bg-amber-100 px-1 rounded">2.55715E+11</code>.</p>
                <p class="mt-1">If you already see scientific notation, select the column, set Format Cells → Text, then paste the numbers again. Do not save the file as CSV.</p>
            </div>
            <form method="POST" action="{{ route('admin.events.import.store', $event) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="w-full text-sm">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Duplicate Handling</label>
                    <select name="duplicate_action" class="w-full px-4 py-2 border rounded-lg">
                        <option value="skip">Skip duplicates</option>
                        <option value="merge">Merge/update duplicates</option>
                    </select>
                    <p class="mt-1 text-xs text-gray-500">Duplicates are matched by phone number, or by name when phone is missing.</p>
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
                        <td class="px-4 py-3 text-sm capitalize">
                            <span class="px-2 py-1 text-xs font-medium rounded-full
                                @if($import->status === 'completed') bg-green-100 text-green-800
                                @elseif($import->status === 'pending') bg-yellow-100 text-yellow-800
                                @elseif($import->status === 'processing') bg-blue-100 text-blue-800
                                @elseif($import->status === 'failed') bg-red-100 text-red-800
                                @endif">
                                {{ $import->status }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm text-green-600">{{ $import->success_count }}</td>
                        <td class="px-4 py-3 text-sm text-red-600">{{ $import->error_count }}</td>
                        <td class="px-4 py-3 text-sm">{{ $import->importer->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-right text-sm space-x-2">
                            @if($import->status === 'pending')
                            <form method="POST" action="{{ route('admin.events.import.process', [$event, $import]) }}" class="inline">
                                @csrf
                                <button type="submit" class="text-brand-600 hover:text-brand-800 font-medium">Process</button>
                            </form>
                            @endif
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

        @if($guestCount > 0 || $imports->total() > 0)
        <div class="mt-8 bg-white shadow rounded-lg border border-red-200 p-6 max-w-6xl" x-data="{ confirmText: '' }">
            <h2 class="font-semibold text-red-800 mb-2">Delete All Imported Data</h2>
            <p class="text-sm text-gray-600 mb-4">
                Permanently removes all <strong>{{ number_format($guestCount) }}</strong> guest(s), import history, and QR image files for this event. This cannot be undone.
            </p>
            <form method="POST" action="{{ route('admin.events.import.destroy-all', $event) }}"
                  onsubmit="return confirm('Delete ALL guests and import data for this event? This cannot be undone.')">
                @csrf
                @method('DELETE')
                <div class="flex flex-wrap items-end gap-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Type <code class="bg-gray-100 px-1 rounded">DELETE</code> to confirm</label>
                        <input type="text" name="confirm" x-model="confirmText" placeholder="DELETE"
                               class="px-4 py-2 border border-red-300 rounded-lg text-sm w-40" autocomplete="off">
                    </div>
                    <button type="submit" :disabled="confirmText !== 'DELETE'"
                            class="px-4 py-2 bg-red-600 text-white rounded-lg text-sm hover:bg-red-700 disabled:opacity-40 disabled:cursor-not-allowed">
                        Delete All Data
                    </button>
                </div>
            </form>
        </div>
        @endif
    </div>
</x-admin-layout>
