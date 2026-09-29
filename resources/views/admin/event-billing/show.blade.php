<x-admin-layout>
    <div class="space-y-6 pt-6">

        {{-- Back + header --}}
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.event-billing.index') }}" class="text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400">← Event Billing</a>
        </div>

        @if(session('success'))
            <div class="rounded-md bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 dark:bg-emerald-950/30 dark:border-emerald-800 dark:text-emerald-300">
                {{ session('success') }}
            </div>
        @endif

        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $event->title }}</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                {{ $event->display_name }} · {{ $event->event_date->format('M d, Y') }}
                @if($event->hasClientOwner()) · Owner: <span class="font-medium">{{ $event->owner->name }}</span> @endif
            </p>
        </div>

        {{-- Summary --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="landing-card p-3">
                <p class="text-xs text-gray-500 dark:text-gray-400">Total Charged</p>
                <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white">TZS {{ number_format($totalCharged, 0) }}</p>
            </div>
            <div class="landing-card p-3">
                <p class="text-xs text-gray-500 dark:text-gray-400">Collected</p>
                <p class="mt-1 text-xl font-bold text-emerald-600 dark:text-emerald-400">TZS {{ number_format($totalChargedPaid, 0) }}</p>
            </div>
            <div class="landing-card p-3">
                <p class="text-xs text-gray-500 dark:text-gray-400">Staff Paid Out</p>
                <p class="mt-1 text-xl font-bold text-red-600 dark:text-red-400">TZS {{ number_format($totalExpenses, 0) }}</p>
            </div>
            <div class="landing-card p-3">
                <p class="text-xs text-gray-500 dark:text-gray-400">Net Profit</p>
                <p class="mt-1 text-xl font-bold {{ $netProfit >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">TZS {{ number_format($netProfit, 0) }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

            {{-- ── CHARGES SECTION ── --}}
            <div class="space-y-4">
                <div class="landing-card overflow-hidden">
                    <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-neutral-800">
                        <h2 class="font-semibold text-gray-900 dark:text-white">Charges to Client</h2>
                        <span class="text-xs text-gray-400">What Linkadi earns from this event</span>
                    </div>

                    @if($charges->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="border-b border-gray-100 dark:border-neutral-800 bg-gray-50 dark:bg-neutral-900">
                                <tr>
                                    <th class="px-4 py-2 font-medium text-gray-500 dark:text-gray-400">Date</th>
                                    <th class="px-4 py-2 font-medium text-gray-500 dark:text-gray-400">Category</th>
                                    <th class="px-4 py-2 font-medium text-gray-500 dark:text-gray-400 text-right">Amount</th>
                                    <th class="px-4 py-2 font-medium text-gray-500 dark:text-gray-400">Status</th>
                                    <th class="px-4 py-2"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50 dark:divide-neutral-800/50">
                                @foreach($charges as $charge)
                                <tr>
                                    <td class="px-4 py-2 text-gray-500 whitespace-nowrap">{{ $charge->charge_date->format('M d, Y') }}</td>
                                    <td class="px-4 py-2 text-gray-900 dark:text-white capitalize">{{ str_replace('_', ' ', $charge->category) }}</td>
                                    <td class="px-4 py-2 text-right font-semibold text-gray-900 dark:text-white whitespace-nowrap">TZS {{ number_format($charge->amount, 0) }}</td>
                                    <td class="px-4 py-2">
                                        @if($charge->payment_status === 'paid')
                                            <span class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-400">Paid</span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-700 dark:bg-amber-900/40 dark:text-amber-400">Pending</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2">
                                        <div class="flex items-center gap-2 justify-end">
                                            @if($charge->payment_status !== 'paid')
                                            <form method="POST" action="{{ route('admin.event-billing.charges.mark-paid', [$event, $charge]) }}">
                                                @csrf
                                                <button type="submit" class="text-xs text-emerald-600 hover:text-emerald-800 font-medium">Mark Paid</button>
                                            </form>
                                            @endif
                                            <form method="POST" action="{{ route('admin.event-billing.charges.destroy', [$event, $charge]) }}" onsubmit="return confirm('Delete this charge?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-xs text-red-500 hover:text-red-700">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <p class="px-5 py-4 text-sm text-gray-400">No charges recorded yet.</p>
                    @endif

                    {{-- Add charge form --}}
                    <div class="border-t border-gray-100 dark:border-neutral-800 px-5 py-4" x-data="{ cat: 'service_fee' }">
                        <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Add Charge</h3>
                        <form method="POST" action="{{ route('admin.event-billing.charges.store', $event) }}" class="space-y-3">
                            @csrf
                            <div class="grid grid-cols-2 gap-3">
                                <div class="col-span-2">
                                    <select name="category" x-model="cat" class="admin-input w-full text-sm">
                                        <option value="service_fee">Service Fee</option>
                                        <option value="setup">Setup Fee</option>
                                        <option value="coordination">Coordination Fee</option>
                                        <option value="platform_fee">Platform Fee</option>
                                        <option value="sms">SMS / Communication</option>
                                        <option value="printing">Printing</option>
                                        <option value="photography">Photography / Video</option>
                                        <option value="transport">Transport</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                {{-- "Other" custom label --}}
                                <div class="col-span-2" x-show="cat === 'other'" x-cloak>
                                    <input type="text" name="custom_description" placeholder="Specify charge…" class="admin-input w-full text-sm">
                                </div>
                                <div>
                                    <input type="number" name="amount" required min="0" step="0.01" placeholder="Amount (TZS)" class="admin-input w-full text-sm">
                                </div>
                                <div>
                                    <input type="date" name="charge_date" required value="{{ now()->format('Y-m-d') }}" class="admin-input w-full text-sm">
                                </div>
                                <div class="col-span-2">
                                    <select name="payment_status" class="admin-input w-full text-sm">
                                        <option value="pending">Pending (not yet paid)</option>
                                        <option value="paid">Paid</option>
                                    </select>
                                </div>
                            </div>
                            <button type="submit" class="landing-btn-primary px-4 py-2 text-sm">Add Charge</button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- ── EXPENSES / STAFF PAYMENTS SECTION ── --}}
            <div class="space-y-4">
                <div class="landing-card overflow-hidden">
                    <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-neutral-800">
                        <h2 class="font-semibold text-gray-900 dark:text-white">Staff Payments & Expenses</h2>
                        <span class="text-xs text-gray-400">What Linkadi pays out</span>
                    </div>

                    @if($expenses->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="border-b border-gray-100 dark:border-neutral-800 bg-gray-50 dark:bg-neutral-900">
                                <tr>
                                    <th class="px-4 py-2 font-medium text-gray-500 dark:text-gray-400">Date</th>
                                    <th class="px-4 py-2 font-medium text-gray-500 dark:text-gray-400">Category</th>
                                    <th class="px-4 py-2 font-medium text-gray-500 dark:text-gray-400">Staff</th>
                                    <th class="px-4 py-2 font-medium text-gray-500 dark:text-gray-400 text-right">Amount</th>
                                    <th class="px-4 py-2"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50 dark:divide-neutral-800/50">
                                @foreach($expenses as $expense)
                                <tr>
                                    <td class="px-4 py-2 text-gray-500 whitespace-nowrap">{{ $expense->expense_date->format('M d, Y') }}</td>
                                    <td class="px-4 py-2 text-gray-900 dark:text-white capitalize">{{ str_replace('_', ' ', $expense->category) }}</td>
                                    <td class="px-4 py-2 text-gray-500 dark:text-gray-400">
                                        @if($expense->staff)
                                            <span class="font-medium text-gray-700 dark:text-gray-300">{{ $expense->staff->name }}</span>
                                            <p class="text-xs text-gray-400">{{ $expense->staff->email }}</p>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-4 py-2 text-right font-semibold text-red-600 dark:text-red-400 whitespace-nowrap">TZS {{ number_format($expense->amount, 0) }}</td>
                                    <td class="px-4 py-2 text-right">
                                        <form method="POST" action="{{ route('admin.event-billing.expenses.destroy', [$event, $expense]) }}" onsubmit="return confirm('Delete this expense?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-xs text-red-500 hover:text-red-700">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <p class="px-5 py-4 text-sm text-gray-400">No expenses recorded yet.</p>
                    @endif

                    {{-- Add expense form --}}
                    <div class="border-t border-gray-100 dark:border-neutral-800 px-5 py-4" x-data="{ cat: 'staff_payment' }">
                        <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Add Expense / Staff Payment</h3>
                        <form method="POST" action="{{ route('admin.event-billing.expenses.store', $event) }}" class="space-y-3">
                            @csrf
                            <div class="grid grid-cols-2 gap-3">
                                <div class="col-span-2">
                                    <select name="category" x-model="cat" class="admin-input w-full text-sm">
                                        <option value="staff_payment">Staff Payment</option>
                                        <option value="sms">SMS / Communication</option>
                                        <option value="venue">Venue</option>
                                        <option value="catering">Catering</option>
                                        <option value="decoration">Decoration</option>
                                        <option value="entertainment">Entertainment</option>
                                        <option value="transport">Transport</option>
                                        <option value="equipment">Equipment</option>
                                        <option value="printing">Printing</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                {{-- "Other" free-text label --}}
                                <div class="col-span-2" x-show="cat === 'other'" x-cloak>
                                    <input type="text" name="custom_description" placeholder="Specify expense…" class="admin-input w-full text-sm">
                                </div>
                                <div>
                                    <input type="number" name="amount" required min="0" step="0.01" placeholder="Amount (TZS)" class="admin-input w-full text-sm">
                                </div>
                                <div>
                                    <input type="date" name="expense_date" required value="{{ now()->format('Y-m-d') }}" class="admin-input w-full text-sm">
                                </div>
                                {{-- Staff picker — only visible for Staff Payment --}}
                                <div class="col-span-2" x-show="cat === 'staff_payment'" x-cloak>
                                    <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">
                                        Paid to (appears on their dashboard)
                                    </label>
                                    <select name="staff_id" class="admin-input w-full text-sm">
                                        <option value="">— Select staff member —</option>
                                        @foreach($staffList as $member)
                                            <option value="{{ $member->id }}">{{ $member->name }} — {{ $member->email }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <button type="submit" class="landing-btn-primary px-4 py-2 text-sm">Add Expense</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
