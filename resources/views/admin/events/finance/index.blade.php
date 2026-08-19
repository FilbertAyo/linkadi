<x-event-workspace-layout>
    <div class="pt-6">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'finance'])

        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Finance — {{ $event->title }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Track income from contributions and expenses for this event.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3 mb-8">
            <div class="landing-card border-emerald-200 p-6 dark:border-emerald-900/50">
                <p class="text-sm font-medium text-emerald-800 dark:text-emerald-400">Total Income</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-emerald-700 dark:text-emerald-300">TZS {{ number_format($totalIncome, 0) }}</p>
                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">From guest contributions</p>
            </div>
            <div class="landing-card border-red-200 p-6 dark:border-red-900/50">
                <p class="text-sm font-medium text-red-800 dark:text-red-400">Total Expenses</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-red-700 dark:text-red-300">TZS {{ number_format($totalExpenses, 0) }}</p>
                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ $expenses->count() }} expense(s)</p>
            </div>
            <div class="landing-card border-blue-200 p-6 dark:border-blue-900/50">
                <p class="text-sm font-medium text-blue-800 dark:text-blue-400">Net Profit</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums {{ $netProfit >= 0 ? 'text-emerald-700 dark:text-emerald-300' : 'text-red-700 dark:text-red-300' }}">TZS {{ number_format($netProfit, 0) }}</p>
            </div>
        </div>

        @if($expensesByCategory->isNotEmpty())
        <div class="landing-card p-6 mb-8">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Expenses by Category</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach($expensesByCategory as $category => $total)
                <div class="rounded-lg bg-gray-50 p-3 dark:bg-neutral-900">
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 capitalize">{{ $category }}</p>
                    <p class="mt-1 text-lg font-semibold text-gray-900 dark:text-white">TZS {{ number_format($total, 0) }}</p>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        @if($staffExpenses->isNotEmpty())
        <div class="landing-card p-6 mb-8">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Staff Payments</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 dark:border-neutral-800">
                        <tr>
                            <th class="pb-2 font-medium text-gray-500 dark:text-gray-400">Staff</th>
                            <th class="pb-2 font-medium text-gray-500 dark:text-gray-400">Total Paid</th>
                            <th class="pb-2 font-medium text-gray-500 dark:text-gray-400">Items</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-neutral-800">
                        @foreach($staffExpenses as $data)
                        <tr>
                            <td class="py-2 text-gray-900 dark:text-white">{{ $data['staff']->name ?? 'Unknown' }}</td>
                            <td class="py-2 font-semibold text-red-600 dark:text-red-400">TZS {{ number_format($data['total'], 0) }}</td>
                            <td class="py-2 text-gray-500 dark:text-gray-400">{{ $data['items']->count() }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        @can('manageSettings', $event)
        <div class="landing-card p-6 mb-8">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Add Expense</h2>
            <form method="POST" action="{{ \App\Support\EventWorkspace::route('finance.store', $event) }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Description</label>
                        <input type="text" name="description" id="description" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white sm:text-sm" placeholder="e.g. DJ payment">
                    </div>
                    <div>
                        <label for="amount" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Amount (TZS)</label>
                        <input type="number" name="amount" id="amount" required min="0" step="0.01" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white sm:text-sm">
                    </div>
                    <div>
                        <label for="category" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Category</label>
                        <select name="category" id="category" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white sm:text-sm">
                            <option value="staff_payment">Staff Payment</option>
                            <option value="venue">Venue</option>
                            <option value="catering">Catering</option>
                            <option value="decoration">Decoration</option>
                            <option value="entertainment">Entertainment</option>
                            <option value="transport">Transport</option>
                            <option value="equipment">Equipment</option>
                            <option value="general">General</option>
                        </select>
                    </div>
                    <div>
                        <label for="expense_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Date</label>
                        <input type="date" name="expense_date" id="expense_date" required value="{{ now()->format('Y-m-d') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white sm:text-sm">
                    </div>
                    <div>
                        <label for="staff_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Paid to Staff (optional)</label>
                        <select name="staff_id" id="staff_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white sm:text-sm">
                            <option value="">— None —</option>
                            @foreach($event->staff()->with('user')->get() as $member)
                                <option value="{{ $member->user_id }}">{{ $member->user->name }} ({{ $member->role->label() }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="notes" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Notes</label>
                        <input type="text" name="notes" id="notes" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-white sm:text-sm" placeholder="Optional notes">
                    </div>
                </div>
                <button type="submit" class="inline-flex items-center rounded-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                    Add Expense
                </button>
            </form>
        </div>
        @endcan

        @if($expenses->isNotEmpty())
        <div class="landing-card p-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">All Expenses</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 dark:border-neutral-800">
                        <tr>
                            <th class="pb-2 font-medium text-gray-500 dark:text-gray-400">Date</th>
                            <th class="pb-2 font-medium text-gray-500 dark:text-gray-400">Description</th>
                            <th class="pb-2 font-medium text-gray-500 dark:text-gray-400">Category</th>
                            <th class="pb-2 font-medium text-gray-500 dark:text-gray-400">Staff</th>
                            <th class="pb-2 font-medium text-gray-500 dark:text-gray-400 text-right">Amount</th>
                            <th class="pb-2 font-medium text-gray-500 dark:text-gray-400">Added by</th>
                            @can('manageSettings', $event)
                            <th class="pb-2"></th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-neutral-800">
                        @foreach($expenses as $expense)
                        <tr>
                            <td class="py-2 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $expense->expense_date->format('M d, Y') }}</td>
                            <td class="py-2 text-gray-900 dark:text-white">
                                {{ $expense->description }}
                                @if($expense->notes)
                                    <p class="text-xs text-gray-400">{{ $expense->notes }}</p>
                                @endif
                            </td>
                            <td class="py-2 text-gray-500 dark:text-gray-400 capitalize">{{ str_replace('_', ' ', $expense->category) }}</td>
                            <td class="py-2 text-gray-500 dark:text-gray-400">{{ $expense->staff?->name ?? '—' }}</td>
                            <td class="py-2 text-right font-semibold text-red-600 dark:text-red-400 whitespace-nowrap">TZS {{ number_format($expense->amount, 0) }}</td>
                            <td class="py-2 text-gray-500 dark:text-gray-400">{{ $expense->creator?->name ?? '—' }}</td>
                            @can('manageSettings', $event)
                            <td class="py-2">
                                <form method="POST" action="{{ \App\Support\EventWorkspace::route('finance.destroy', [$event, $expense]) }}" onsubmit="return confirm('Delete this expense?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-red-500 hover:text-red-700">Delete</button>
                                </form>
                            </td>
                            @endcan
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</x-event-workspace-layout>
