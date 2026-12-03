<x-admin-layout>
    @php
        $providerCards = [
            [
                'id' => 'soscom',
                'label' => 'Linkadi SMS credits',
                'balance' => $soscomBalance,
                'sender' => $soscomSenderId,
                'configured' => $soscomConfigured,
            ],
            [
                'id' => 'beem',
                'label' => 'Beem credits',
                'balance' => $analytics['remaining'],
                'sender' => $senderId,
                'configured' => $configured,
            ],
        ];
    @endphp
    <div class="space-y-6">
        <x-admin.page-header
            title="SMS"
            subtitle="Linkadi SMS is the default service. Beem is used when you pick it, or when Linkadi SMS credits reach zero."
        >
            <x-slot:actions>
                <a
                    href="{{ route('admin.sms.index') }}"
                    class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-gray-200 dark:hover:bg-neutral-800"
                >
                    Refresh
                </a>
            </x-slot:actions>
        </x-admin.page-header>

        @if(! $soscomConfigured)
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/40 dark:text-amber-200">
                Linkadi SMS (SOSCOM) is not set. Add <code class="text-xs">SOSCOM_API_KEY</code> to your <code class="text-xs">.env</code>, then run <code class="text-xs">php artisan config:clear</code>.
            </div>
        @endif

        @if(! $configured)
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/40 dark:text-amber-200">
                Beem credentials are not set. Add <code class="text-xs">BEEM_API_KEY</code>, <code class="text-xs">BEEM_SECRET_KEY</code>, and <code class="text-xs">BEEM_SENDER_ID</code> to your <code class="text-xs">.env</code>, then run <code class="text-xs">php artisan config:clear</code>.
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            @foreach($providerCards as $card)
                <div class="landing-card border-emerald-200 p-6 dark:border-emerald-900/50">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-sm font-medium text-emerald-800 dark:text-emerald-400">{{ $card['label'] }}</p>
                        @if($defaultProvider === $card['id'])
                            <span class="rounded-full bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-700 dark:bg-brand-950/40 dark:text-brand-300">Default</span>
                        @endif
                    </div>
                    <p class="mt-2 text-4xl font-bold tabular-nums text-emerald-700 dark:text-emerald-300">
                        {{ $card['balance'] === null ? '—' : number_format($card['balance']) }}
                    </p>
                    <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">Sender {{ $card['sender'] }}</p>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        @if($activeProvider === $card['id'])
                            Sending now
                        @elseif($card['configured'] && $card['balance'] !== null && $card['balance'] <= 0)
                            Credits are finished
                        @elseif(! $card['configured'])
                            Not configured
                        @else
                            Standby
                        @endif
                    </p>
                    @if($defaultProvider !== $card['id'] && $card['configured'])
                        <form method="POST" action="{{ route('admin.sms.default-provider') }}" class="mt-4">
                            @csrf
                            <input type="hidden" name="provider" value="{{ $card['id'] }}">
                            <button type="submit" class="rounded-md border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-neutral-700 dark:text-gray-200 dark:hover:bg-neutral-800">
                                Make default
                            </button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
        <p class="-mt-3 text-xs text-gray-500 dark:text-gray-400">
            The default service sends app SMS (OTP, test cards) and event SMS unless an event has its own service selected. If its credits reach zero the other service takes over automatically.
        </p>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="landing-card p-5">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">SMS sent (app)</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-gray-900 dark:text-white">{{ number_format($analytics['used_total']) }}</p>
                <p class="mt-1 text-xs text-gray-400">{{ number_format($analytics['used_segments']) }} segment(s) logged</p>
            </div>
            <div class="landing-card p-5">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Sent this month</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-gray-900 dark:text-white">{{ number_format($analytics['used_this_month']) }}</p>
                <p class="mt-1 text-xs text-gray-400">{{ number_format($analytics['used_today']) }} today · {{ number_format($analytics['used_last_7_days']) }} last 7 days</p>
            </div>
            <div class="landing-card border-red-200 p-5 dark:border-red-900/50">
                <p class="text-xs font-medium text-red-800 dark:text-red-400">Failed</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-red-700 dark:text-red-300">{{ number_format($analytics['failed_total']) }}</p>
                <p class="mt-1 text-xs text-gray-400">Logged send failures</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="landing-card p-5 lg:col-span-2">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Sent volume (14 days)</h2>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Based on successful sends recorded in Linkadi.</p>
                <div class="mt-6 flex h-40 items-end gap-1.5 sm:gap-2">
                    @foreach($dailySeries as $point)
                        @php
                            $barPx = $maxDaily > 0 ? max(4, (int) round(($point['total'] / $maxDaily) * 112)) : 4;
                        @endphp
                        <div class="flex min-w-0 flex-1 flex-col items-center gap-1">
                            <span class="text-[10px] tabular-nums text-gray-500 dark:text-gray-400">{{ $point['total'] ?: '' }}</span>
                            <div
                                class="w-full rounded-t bg-brand-500/80 dark:bg-brand-400/70"
                                style="height: {{ $barPx }}px"
                                title="{{ $point['day'] }}: {{ $point['total'] }} SMS"
                            ></div>
                            <span class="truncate text-[10px] text-gray-400">{{ $point['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="landing-card p-5">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">By context</h2>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Where SMS was triggered from (once integrated).</p>
                <ul class="mt-4 space-y-3">
                    @forelse($byContext as $row)
                        <li class="flex items-center justify-between text-sm">
                            <span class="text-gray-700 dark:text-gray-300">{{ $row['label'] }}</span>
                            <span class="font-semibold tabular-nums text-gray-900 dark:text-white">{{ number_format($row['total']) }}</span>
                        </li>
                    @empty
                        <li class="text-sm text-gray-500 dark:text-gray-400">No sent SMS yet.</li>
                    @endforelse
                </ul>

                @if(is_array($accountInfo) && count($accountInfo))
                    <div class="mt-6 border-t border-gray-200 pt-4 dark:border-neutral-800">
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Beem account</h3>
                        <dl class="mt-3 space-y-2 text-sm">
                            @foreach($accountInfo as $key => $value)
                                @if(is_scalar($value) || $value === null)
                                    <div class="flex justify-between gap-3">
                                        <dt class="text-gray-500 dark:text-gray-400">{{ str_replace('_', ' ', (string) $key) }}</dt>
                                        <dd class="tabular-nums text-gray-900 dark:text-white">{{ $value === null || $value === '' ? '—' : $value }}</dd>
                                    </div>
                                @endif
                            @endforeach
                        </dl>
                    </div>
                @endif
            </div>
        </div>

        <div class="landing-card overflow-hidden">
            <div class="border-b border-gray-200 px-5 py-4 dark:border-neutral-800">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">SMS log</h2>
                <form method="GET" action="{{ route('admin.sms.index') }}" class="mt-3 flex flex-col gap-3 sm:flex-row">
                    <input
                        type="text"
                        name="search"
                        value="{{ $filters['search'] ?? '' }}"
                        placeholder="Phone, message, request id"
                        class="w-full rounded-md border-gray-200 shadow-sm focus:border-brand-500 focus:ring-brand-500 dark:border-neutral-700 sm:max-w-xs"
                    >
                    <select name="status" class="rounded-md border-gray-200 shadow-sm focus:border-brand-500 focus:ring-brand-500 dark:border-neutral-700">
                        <option value="">All statuses</option>
                        @foreach(['sent', 'failed', 'pending'] as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-md bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">Filter</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="admin-table dark:divide-neutral-800">
                    <thead class="bg-gray-50 dark:bg-neutral-900">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">When</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Phone</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Message</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Provider</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Segments</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Context</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-neutral-800">
                        @forelse($logs as $log)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600 dark:text-gray-300">
                                    {{ ($log->sent_at ?? $log->created_at)?->format('Y-m-d H:i') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-sm tabular-nums text-gray-900 dark:text-white">{{ $log->phone }}</td>
                                <td class="max-w-xs truncate px-4 py-3 text-sm text-gray-600 dark:text-gray-300" title="{{ $log->message }}">
                                    {{ \Illuminate\Support\Str::limit($log->message, 60) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-sm">
                                    @if($log->status === 'sent')
                                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">Sent</span>
                                    @elseif($log->status === 'failed')
                                        <span class="rounded-full bg-red-50 px-2 py-0.5 text-xs font-medium text-red-700 dark:bg-red-950/40 dark:text-red-300" title="{{ $log->error_message }}">Failed</span>
                                    @else
                                        <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-950/40 dark:text-amber-200">Pending</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $log->provider ?: '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-sm tabular-nums text-gray-600 dark:text-gray-300">{{ $log->segments }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-600 dark:text-gray-300">
                                    {{ $log->context_type ? class_basename($log->context_type) : '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                                    No SMS logged yet. Usage will appear here once sending is integrated.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($logs->hasPages())
                <div class="border-t border-gray-200 px-5 py-3 dark:border-neutral-800">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>
    </div>
</x-admin-layout>