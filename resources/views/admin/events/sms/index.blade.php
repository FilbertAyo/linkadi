<x-event-workspace-layout>
    <div class="pt-6" x-data="eventSmsPanel(@js([
        'template' => $template,
        'templateCredits' => $templateCredits['credits'],
        'batchSize' => $batchSize,
        'pendingCount' => $stats['pending'],
        'provider' => $provider,
        'providerOptions' => $providerOptions,
        'providerPinned' => $providerPinned,
        'providerUrl' => route('admin.events.sms.provider', $event),
        'previewUrl' => route('admin.events.sms.preview', [$event, '__GUEST__']),
        'sendUrl' => route('admin.events.sms.send', [$event, '__GUEST__']),
        'batchUrl' => route('admin.events.sms.send-batch', $event),
        'testUrl' => route('admin.events.sms.test', $event),
        'csrf' => csrf_token(),
        'pageIds' => $guests->getCollection()->filter(fn ($guest) => filled($guest->phone))->pluck('uuid')->values(),
        'pickKey' => 'linkadi-sms-picks-'.$event->id,
    ]))">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'sms'])

        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">SMS invitations</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Send SMS with the invite link and guest code. Already-sent guests are skipped unless you resend.</p>
        </div>

        @if(! $configured)
            <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/40 dark:text-amber-200">
                No SMS service is configured. Add <code class="text-xs">SOSCOM_API_KEY</code> (Linkadi SMS) and/or the Beem keys to <code class="text-xs">.env</code>, then run <code class="text-xs">php artisan config:clear</code>.
            </div>
        @endif

        @if($linkWarning)
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900/50 dark:bg-red-950/40 dark:text-red-200">
                {{ $linkWarning }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900/50 dark:bg-red-950/40 dark:text-red-200">
                {{ $errors->first() }}
            </div>
        @endif

        @if(session('success'))
            <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                {{ session('success') }}
            </div>
        @endif

        <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            <div class="landing-card p-4 text-center">
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['total'] }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Total guests</p>
            </div>
            <div class="landing-card p-4 text-center">
                <p class="text-2xl font-bold text-emerald-600">{{ $stats['with_phone'] }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">With phone</p>
            </div>
            <div class="landing-card p-4 text-center">
                <p class="text-2xl font-bold text-brand-600">{{ $stats['sent'] }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">SMS sent</p>
            </div>
            <div class="landing-card p-4 text-center">
                <p class="text-2xl font-bold text-red-600">{{ $stats['failed'] }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Failed</p>
            </div>
            <div class="landing-card border-emerald-200 p-4 text-center dark:border-emerald-900/50">
                <p class="text-2xl font-bold tabular-nums text-emerald-700 dark:text-emerald-300" x-text="selectedBalanceText"></p>
                <p class="text-xs text-gray-500 dark:text-gray-400"><span x-text="selectedLabel"></span> credits</p>
            </div>
        </div>

        <div class="mb-6 landing-card p-4">
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-semibold text-gray-900 dark:text-white">Sending service</h2>
                <button type="button" x-show="pinned" x-cloak @click="resetProvider()" class="text-xs text-gray-500 underline hover:text-gray-700">
                    Use default ({{ $defaultProvider === 'soscom' ? 'Linkadi SMS' : 'Beem' }})
                </button>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <template x-for="option in providerOptions" :key="option.id">
                    <label class="flex items-start gap-3 rounded-lg border px-3 py-3"
                        :class="[
                            provider === option.id ? 'border-brand-600 bg-brand-50 dark:bg-brand-950/30' : 'border-gray-200 dark:border-neutral-700',
                            option.configured && !batchRunning ? 'cursor-pointer hover:bg-gray-50 dark:hover:bg-neutral-900' : 'cursor-not-allowed opacity-60'
                        ]">
                        <input type="radio" name="sms_provider" class="mt-1"
                            :value="option.id"
                            :checked="provider === option.id"
                            @change="chooseProvider(option.id)"
                            :disabled="!option.configured || batchRunning">
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-medium text-gray-900 dark:text-white" x-text="option.label"></span>
                            <span class="block text-xs text-gray-500" x-text="'Sender ' + option.sender"></span>
                            <span class="mt-1 block text-lg font-bold tabular-nums"
                                :class="option.configured && option.balance !== null && option.balance <= 0 ? 'text-red-600' : 'text-emerald-700 dark:text-emerald-300'"
                                x-text="option.balance === null ? '—' : Number(option.balance).toLocaleString() + ' credits'"></span>
                            <span class="block text-xs font-medium"
                                :class="!option.configured ? 'text-amber-600' : (option.balance !== null && option.balance <= 0 ? 'text-red-600' : 'text-emerald-600')"
                                x-text="!option.configured ? 'Not configured' : (option.balance !== null && option.balance <= 0 ? 'No credits left' : 'Ready')"></span>
                        </span>
                    </label>
                </template>
            </div>
            <p class="mt-2 text-xs text-gray-500">
                The service you pick is saved for this event and used for every send here. Credits update after each send.
            </p>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="space-y-4">
                <div class="landing-card p-4">
                    <h2 class="mb-2 font-semibold text-gray-900 dark:text-white">Message template</h2>
                    <p class="mb-3 text-xs text-gray-500 dark:text-gray-400">Credits per message depend on length. Up to 160 characters is 1 credit, each extra 153 is 1 more. <code class="text-[11px]">{link}</code> and <code class="text-[11px]">{guest_code}</code> are required.</p>
                    <form method="POST" action="{{ route('admin.events.sms.template', $event) }}">
                        @csrf
                        <textarea name="template" x-model="template" rows="5" maxlength="{{ $maxLength }}"
                            class="w-full rounded-lg border border-gray-200 px-3 py-2 font-mono text-sm leading-relaxed focus:border-brand-500 focus:ring-brand-500 dark:border-neutral-700 dark:bg-neutral-900"
                            @input.debounce.400ms="refreshPreview()">{{ old('template', $template) }}</textarea>
                        <div class="mt-2 mb-3 flex flex-wrap gap-1">
                            @foreach(['{guest_name}', '{event_title}', '{couple_names}', '{event_date}', '{venue}', '{link}', '{guest_code}'] as $tag)
                                <button type="button" @click="insertTag('{{ $tag }}')" class="rounded bg-gray-100 px-2 py-0.5 text-xs text-gray-600 hover:bg-gray-200 dark:bg-neutral-800 dark:text-gray-300">{{ $tag }}</button>
                            @endforeach
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <button type="submit" class="rounded-lg bg-gray-800 px-4 py-2 text-sm text-white hover:bg-gray-900">Save template</button>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Saved template: about
                                <span class="font-semibold tabular-nums text-gray-900 dark:text-white">{{ $templateCredits['credits'] }}</span>
                                {{ \Illuminate\Support\Str::plural('credit', $templateCredits['credits']) }} per guest
                            </p>
                        </div>
                    </form>
                </div>

                <div class="landing-card p-4">
                    <form method="GET" class="flex flex-wrap gap-2">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search guest, phone, code..." class="min-w-[140px] flex-1 rounded-lg border px-3 py-2 text-sm">
                        <select name="filter" class="rounded-lg border px-3 py-2 text-sm">
                            <option value="">All guests</option>
                            <option value="with_phone" @selected(request('filter') === 'with_phone')>Has phone</option>
                            <option value="no_phone" @selected(request('filter') === 'no_phone')>No phone</option>
                            <option value="not_sent" @selected(request('filter') === 'not_sent')>Not sent yet</option>
                            <option value="sent" @selected(request('filter') === 'sent')>Already sent</option>
                            <option value="failed" @selected(request('filter') === 'failed')>Failed</option>
                        </select>
                        <button type="submit" class="rounded-lg bg-gray-600 px-3 py-2 text-sm text-white">Filter</button>
                    </form>
                </div>

                <div class="landing-card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-4 py-3 dark:border-neutral-800">
                        <div class="flex flex-wrap items-center gap-3">
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200">
                                <input type="checkbox" class="rounded border-gray-300"
                                    :checked="pageFullyPicked()"
                                    @change="togglePage($event.target.checked)"
                                    :disabled="pageIds.length < 1 || batchRunning">
                                Select this page
                            </label>
                            <p class="text-sm text-gray-600 dark:text-gray-300">
                                <span class="font-medium tabular-nums" x-text="picked.length"></span> selected
                                <button type="button" x-show="picked.length" x-cloak @click="clearPicks()" class="ml-1 text-xs text-gray-500 underline">Clear</button>
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button"
                                @click="sendSelected()"
                                :disabled="!configured || batchRunning || picked.length < 1"
                                class="rounded-lg bg-brand-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-40">
                                <span x-show="!(batchRunning && batchMode === 'selected')">Send selected</span>
                                <span x-show="batchRunning && batchMode === 'selected'" x-cloak>Sending…</span>
                            </button>
                            <button type="button"
                                @click="sendAllPending()"
                                :disabled="!configured || batchRunning || pendingCount < 1"
                                class="rounded-lg border border-brand-600 px-3 py-1.5 text-sm font-medium text-brand-700 hover:bg-brand-50 disabled:cursor-not-allowed disabled:opacity-40">
                                <span x-show="!(batchRunning && batchMode === 'pending')">Send all not yet sent</span>
                                <span x-show="batchRunning && batchMode === 'pending'" x-cloak>Sending…</span>
                            </button>
                        </div>
                    </div>

                    <div x-show="batch.remaining !== null || batch.sent || batch.error" x-cloak class="border-b border-gray-100 px-4 py-3 text-sm dark:border-neutral-800">
                        <div class="mb-2 h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-neutral-800">
                            <div class="h-full rounded-full bg-brand-600 transition-all" :style="'width:' + batchPercent() + '%'"></div>
                        </div>
                        <p class="text-gray-600 dark:text-gray-300">
                            Sent <span class="font-semibold tabular-nums" x-text="batch.sent"></span>
                            · skipped <span x-text="batch.skipped"></span>
                            · failed <span x-text="batch.failed"></span>
                            · remaining <span x-text="batch.remaining === null ? '—' : batch.remaining"></span>
                        </p>
                        <p x-show="batch.error" class="mt-1 text-red-600" x-text="batch.error"></p>
                        <button type="button" x-show="batch.error && !batchRunning" @click="batchMode === 'selected' ? sendSelected(true) : sendAllPending(true)" class="mt-2 text-xs font-medium text-brand-600 hover:underline">Retry remaining</button>
                    </div>

                    <div class="max-h-[560px] divide-y divide-gray-100 overflow-y-auto dark:divide-neutral-800">
                        @forelse($guests as $guest)
                            @php
                                $smsSent = $guest->invitations->isNotEmpty();
                                $smsLog = $guest->latestSmsLog;
                                $smsFailed = ! $smsSent && $smsLog?->status === \App\Models\SmsLog::STATUS_FAILED;
                            @endphp
                            <div class="relative px-4 py-3 hover:bg-gray-50 dark:hover:bg-neutral-900"
                                 :class="selectedGuestId === '{{ $guest->uuid }}' ? 'border-l-4 border-brand-600 bg-brand-50 dark:bg-brand-950/30' : ''">
                                <div class="flex items-start justify-between gap-3">
                                    <input type="checkbox" class="mt-1 rounded border-gray-300"
                                        @click.stop
                                        @disabled(! filled($guest->phone))
                                        :checked="isPicked('{{ $guest->uuid }}')"
                                        @change="togglePick('{{ $guest->uuid }}', $event.target.checked)"
                                        aria-label="Select {{ $guest->full_name }}">
                                    <button type="button"
                                        @click="selectGuest('{{ $guest->uuid }}', '{{ addslashes($guest->full_name) }}', '{{ $guest->phone ?? '' }}', {{ $smsSent ? 'true' : 'false' }})"
                                        class="min-w-0 flex-1 text-left">
                                        <p class="truncate text-sm font-medium text-gray-900 dark:text-white">{{ $guest->full_name }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $guest->guest_code }}</p>
                                    </button>
                                    <div class="shrink-0 text-right">
                                        @if($guest->phone)
                                            <span class="text-xs {{ $smsFailed ? 'font-medium text-red-600' : 'text-emerald-600' }}"
                                                :class="rowLive['{{ $guest->uuid }}'] === 'failed' ? '!text-red-600 font-medium' : (rowLive['{{ $guest->uuid }}'] === 'sent' ? '!text-emerald-600' : '')">{{ $guest->phone }}</span>
                                        @else
                                            <span class="text-xs text-red-400">No phone</span>
                                        @endif
                                        <div x-show="rowLive['{{ $guest->uuid }}'] === 'failed'" x-cloak>
                                            <p class="mt-0.5 text-xs font-medium text-red-600">Failed</p>
                                            <p class="max-w-[14rem] truncate text-xs text-red-500" :title="rowErrors['{{ $guest->uuid }}'] || ''" x-text="rowErrors['{{ $guest->uuid }}'] || ''"></p>
                                        </div>
                                        <p x-show="rowLive['{{ $guest->uuid }}'] === 'sent'" x-cloak class="mt-0.5 text-xs text-gray-400">Sent just now</p>
                                        <div x-show="!rowLive['{{ $guest->uuid }}']">
                                            @if($smsSent)
                                                <p class="mt-0.5 text-xs text-gray-400">Sent {{ $guest->invitations->first()->sent_at?->diffForHumans() }}</p>
                                            @elseif($smsFailed)
                                                <p class="mt-0.5 text-xs font-medium text-red-600">Failed</p>
                                                @if(filled($smsLog->error_message))
                                                    <p class="max-w-[14rem] truncate text-xs text-red-500" title="{{ $smsLog->error_message }}">{{ $smsLog->error_message }}</p>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="px-4 py-8 text-center text-sm text-gray-500">No guests found</p>
                        @endforelse
                    </div>
                    <div class="border-t p-3">{{ $guests->links('vendor.pagination.compact') }}</div>
                </div>
            </div>

            <div>
                <div class="landing-card sticky top-4 overflow-hidden">
                    <div class="flex items-center gap-3 bg-brand-600 px-4 py-3 text-white">
                        <div class="flex h-9 w-9 items-center justify-center rounded-full bg-white/20 text-sm font-bold" x-text="selectedGuestName ? selectedGuestName.charAt(0) : '?'"></div>
                        <div>
                            <p class="text-sm font-medium" x-text="selectedGuestName || 'Select a guest'"></p>
                            <p class="text-xs opacity-80" x-text="selectedGuestPhone || '—'"></p>
                        </div>
                    </div>

                    <div class="min-h-[280px] bg-gray-50 p-4 dark:bg-neutral-900">
                        <template x-if="!selectedGuestId">
                            <div class="flex h-48 items-center justify-center text-sm text-gray-400">
                                Select a guest to preview the SMS
                            </div>
                        </template>

                        <template x-if="selectedGuestId && loading">
                            <div class="flex h-32 items-center justify-center">
                                <div class="h-6 w-6 animate-spin rounded-full border-2 border-brand-600 border-t-transparent"></div>
                            </div>
                        </template>

                        <template x-if="selectedGuestId && !loading && previewMessage">
                            <div class="rounded-lg border border-gray-200 bg-white p-3 shadow-sm dark:border-neutral-700 dark:bg-neutral-950">
                                <p class="whitespace-pre-wrap text-sm leading-relaxed text-gray-800 dark:text-gray-200" x-text="previewMessage"></p>
                            </div>
                        </template>

                        <div x-show="selectedGuestId && !loading && !hasPhone" x-cloak class="mt-3 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                            This guest has no valid Tanzania phone number (use 07… or 255…).
                        </div>
                        <div x-show="selectedGuestId && !loading && credits > 1" x-cloak class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/40 dark:text-amber-200">
                            This message uses <span class="font-semibold" x-text="credits"></span> credits per guest.
                            <span x-show="encoding === 'unicode'">Special characters detected. Uses 70 characters per credit.</span>
                        </div>
                    </div>

                    <div class="space-y-3 border-t border-gray-100 bg-white p-4 dark:border-neutral-800 dark:bg-neutral-950">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-gray-500">Length</span>
                            <span class="tabular-nums font-medium" :class="credits > 1 ? 'text-amber-700 dark:text-amber-300' : 'text-gray-700 dark:text-gray-300'">
                                <span x-text="charCount"></span> characters ·
                                <span x-text="credits"></span>
                                <span x-text="credits === 1 ? 'credit' : 'credits'"></span>
                            </span>
                        </div>

                        <div x-show="previewUrl" class="rounded-lg border border-gray-200 px-3 py-2 dark:border-neutral-700">
                            <p class="text-xs text-gray-400">Invitation link</p>
                            <p class="break-all font-mono text-sm text-brand-600" x-text="previewUrl"></p>
                            <p class="mt-1 text-xs text-gray-500">Code: <span class="font-mono" x-text="guestCode || '—'"></span></p>
                        </div>

                        <div x-show="hasSent" x-cloak class="rounded-lg border border-brand-200 bg-brand-50 px-3 py-2 text-sm text-brand-800 dark:border-brand-900/50 dark:bg-brand-950/40 dark:text-brand-200">
                            <span class="font-medium">SMS already sent</span>
                            <span x-show="lastSent" x-text="' · ' + lastSent"></span>
                        </div>

                        <p x-show="statusMessage" class="text-center text-sm" :class="statusOk ? 'text-emerald-600' : 'text-red-600'" x-text="statusMessage"></p>

                        <div class="flex gap-3">
                            <button type="button"
                                @click="sendOne(false)"
                                x-show="!hasSent"
                                :disabled="!canSend"
                                class="flex-1 rounded-lg bg-brand-600 px-4 py-3 font-medium text-white hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-40">
                                <span x-show="!sending">Send SMS</span>
                                <span x-show="sending" x-cloak>Sending…</span>
                            </button>
                            <button type="button"
                                @click="sendOne(true)"
                                x-show="hasSent"
                                x-cloak
                                :disabled="!canSend"
                                class="flex-1 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 font-medium text-amber-900 hover:bg-amber-100 disabled:opacity-40">
                                <span x-show="!sending">Resend SMS</span>
                                <span x-show="sending" x-cloak>Sending…</span>
                            </button>
                            <button type="button"
                                @click="copyMessage()"
                                :disabled="!previewMessage"
                                class="rounded-lg border border-gray-200 px-4 py-3 text-sm text-gray-700 hover:bg-gray-100 disabled:opacity-40 dark:border-neutral-700 dark:text-gray-200">
                                Copy
                            </button>
                        </div>

                        <div class="border-t border-gray-100 pt-3 dark:border-neutral-800">
                            <p class="mb-2 text-xs font-medium text-gray-500">Test send (does not mark a guest as invited)</p>
                            <div class="flex gap-2">
                                <input type="text" x-model="testPhone" placeholder="255755237692" class="flex-1 rounded-lg border px-3 py-2 text-sm">
                                <button type="button"
                                    @click="sendTest()"
                                    :disabled="!configured || !testPhone || testing"
                                    class="rounded-lg border border-gray-200 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-40">
                                    <span x-show="!testing">Send test</span>
                                    <span x-show="testing" x-cloak>Sending…</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    function eventSmsPanel(config) {
        return {
            template: config.template,
            selectedGuestId: null,
            selectedGuestName: '',
            selectedGuestPhone: '',
            guestCode: '',
            previewMessage: '',
            previewUrl: '',
            charCount: 0,
            credits: 1,
            encoding: 'gsm',
            templateCredits: config.templateCredits || 1,
            hasPhone: false,
            hasSent: false,
            lastSent: '',
            loading: false,
            sending: false,
            testing: false,
            copied: false,
            statusMessage: '',
            statusOk: true,
            testPhone: '',
            provider: config.provider,
            providerOptions: config.providerOptions || [],
            pinned: !!config.providerPinned,
            pendingCount: config.pendingCount,
            batchRunning: false,
            batchMode: 'pending',
            batchResumeAfterId: 0,
            batch: { sent: 0, skipped: 0, failed: 0, remaining: null, error: '' },
            pageIds: config.pageIds || [],
            pickKey: config.pickKey || '',
            picked: [],
            rowLive: {},
            rowErrors: {},

            init() {
                try {
                    const saved = JSON.parse(sessionStorage.getItem(this.pickKey) || '[]');
                    this.picked = Array.isArray(saved) ? saved.filter((id) => typeof id === 'string') : [];
                } catch (_) {
                    this.picked = [];
                }
            },

            isPicked(id) {
                return this.picked.includes(id);
            },

            persistPicks() {
                try { sessionStorage.setItem(this.pickKey, JSON.stringify(this.picked)); } catch (_) {}
            },

            togglePick(id, on) {
                if (on) {
                    if (!this.picked.includes(id)) this.picked.push(id);
                } else {
                    this.picked = this.picked.filter((item) => item !== id);
                }
                this.persistPicks();
            },

            pageFullyPicked() {
                return this.pageIds.length > 0 && this.pageIds.every((id) => this.picked.includes(id));
            },

            togglePage(on) {
                if (on) {
                    this.pageIds.forEach((id) => {
                        if (!this.picked.includes(id)) this.picked.push(id);
                    });
                } else {
                    this.picked = this.picked.filter((id) => !this.pageIds.includes(id));
                }
                this.persistPicks();
            },

            clearPicks() {
                this.picked = [];
                this.persistPicks();
            },

            applyRowResult(row) {
                if (!row || !row.guest_id) return;
                if (row.status === 'sent') {
                    this.rowLive = { ...this.rowLive, [row.guest_id]: 'sent' };
                    const errors = { ...this.rowErrors };
                    delete errors[row.guest_id];
                    this.rowErrors = errors;
                    this.picked = this.picked.filter((id) => id !== row.guest_id);
                } else if (row.status === 'failed') {
                    this.rowLive = { ...this.rowLive, [row.guest_id]: 'failed' };
                    this.rowErrors = { ...this.rowErrors, [row.guest_id]: row.reason || 'SMS failed.' };
                }
            },

            get configured() {
                return this.canUseSelectedProvider;
            },

            get selectedOption() {
                return this.providerOptions.find((item) => item.id === this.provider) || null;
            },

            get canUseSelectedProvider() {
                return !!(this.selectedOption && this.selectedOption.configured);
            },

            get selectedLabel() {
                return this.selectedOption ? this.selectedOption.label : 'SMS';
            },

            get selectedBalanceText() {
                const balance = this.selectedOption ? this.selectedOption.balance : null;
                return balance === null || balance === undefined ? '—' : Number(balance).toLocaleString();
            },

            applyProviderState(data) {
                if (!data || !data.provider) return;
                this.providerOptions = this.providerOptions.map((option) => (
                    option.id === data.provider && data.balance !== undefined
                        ? { ...option, balance: data.balance }
                        : option
                ));
            },

            async saveProvider(value) {
                const res = await fetch(config.providerUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': config.csrf,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ provider: value }),
                });
                if (!res.ok) throw new Error('Could not save the sending service.');
                return res.json();
            },

            async chooseProvider(id) {
                const previous = this.provider;
                this.provider = id;
                try {
                    const data = await this.saveProvider(id);
                    this.pinned = !!data.pinned;
                } catch (e) {
                    this.provider = previous;
                    this.statusOk = false;
                    this.statusMessage = 'Could not save the sending service.';
                }
            },

            async resetProvider() {
                try {
                    const data = await this.saveProvider('default');
                    this.pinned = !!data.pinned;
                    this.provider = data.provider;
                    this.applyProviderState(data);
                } catch (e) {
                    this.statusOk = false;
                    this.statusMessage = 'Could not save the sending service.';
                }
            },

            get canSend() {
                return this.configured && this.selectedGuestId && this.hasPhone && !this.sending && this.previewMessage;
            },

            batchPercent() {
                const done = this.batch.sent + this.batch.skipped + this.batch.failed;
                const total = done + (this.batch.remaining || 0);
                if (!total) return 0;
                return Math.min(100, Math.round((done / total) * 100));
            },

            selectGuest(id, name, phone, initialHasSent) {
                this.selectedGuestId = id;
                this.selectedGuestName = name;
                this.selectedGuestPhone = phone;
                this.hasSent = !!initialHasSent;
                this.statusMessage = '';
                this.refreshPreview();
            },

            async refreshPreview() {
                if (!this.selectedGuestId) return;
                this.loading = true;
                const url = config.previewUrl.replace('__GUEST__', this.selectedGuestId)
                    + '?template=' + encodeURIComponent(this.template);
                try {
                    const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }});
                    const data = await res.json();
                    this.previewMessage = data.message;
                    this.previewUrl = data.invitation_url;
                    this.charCount = data.length || 0;
                    this.credits = data.credits || 1;
                    this.encoding = data.encoding || 'gsm';
                    this.templateCredits = this.credits;
                    this.hasPhone = !!data.has_phone;
                    this.hasSent = !!data.has_sent;
                    this.lastSent = data.last_sent || '';
                    this.guestCode = data.guest?.guest_code || '';
                } catch (e) {
                    this.previewMessage = 'Failed to load preview.';
                } finally {
                    this.loading = false;
                }
            },

            insertTag(tag) {
                this.template += tag;
                this.refreshPreview();
            },

            async sendOne(force) {
                if (!this.canSend) return;
                if (force && !confirm('This guest already received an SMS. Send again?')) return;
                this.sending = true;
                this.statusMessage = '';
                try {
                    const res = await fetch(config.sendUrl.replace('__GUEST__', this.selectedGuestId), {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': config.csrf,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ force: !!force, template: this.template, provider: this.provider }),
                    });
                    const data = await res.json();
                    this.applyProviderState(data);
                    if (data.status === 'sent') {
                        this.hasSent = true;
                        this.lastSent = 'just now';
                        this.statusOk = true;
                        this.statusMessage = 'SMS sent.';
                        this.applyRowResult({ guest_id: this.selectedGuestId, status: 'sent' });
                        this.persistPicks();
                    } else if (data.status === 'failed') {
                        this.statusOk = false;
                        this.statusMessage = data.reason || 'Could not send SMS.';
                        this.applyRowResult({
                            guest_id: this.selectedGuestId,
                            status: 'failed',
                            reason: this.statusMessage,
                        });
                    } else {
                        this.statusOk = false;
                        this.statusMessage = data.reason || 'Could not send SMS.';
                    }
                } catch (e) {
                    this.statusOk = false;
                    this.statusMessage = 'Could not send SMS.';
                } finally {
                    this.sending = false;
                }
            },

            async sendSelected(resume) {
                if (!this.configured || this.batchRunning || this.picked.length < 1) return;
                if (!resume) {
                    const count = this.picked.length;
                    const perGuest = this.templateCredits;
                    const total = perGuest * count;
                    const unit = perGuest === 1 ? 'credit' : 'credits';
                    const prompt = 'Send SMS to ' + count + ' selected guests? Already sent guests are skipped.\n\n'
                        + 'About ' + perGuest + ' ' + unit + ' per guest, about ' + total + ' credits in total.';
                    if (!confirm(prompt)) return;
                }
                this.batchMode = 'selected';
                this.batchRunning = true;
                this.batch.error = '';
                if (!resume) {
                    this.batch = { sent: 0, skipped: 0, failed: 0, remaining: this.picked.length, error: '' };
                    this.batchResumeAfterId = 0;
                }
                const ids = this.picked.slice();
                try {
                    while (true) {
                        const res = await fetch(config.batchUrl, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': config.csrf,
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify({
                                scope: 'selected',
                                guest_ids: ids,
                                force: false,
                                limit: config.batchSize,
                                after_id: this.batchResumeAfterId,
                                template: this.template,
                                provider: this.provider,
                            }),
                        });
                        const data = await res.json();
                        this.applyProviderState(data);
                        if (!res.ok) {
                            this.batch.error = data.message || data.reason || 'Batch failed.';
                            break;
                        }
                        this.batch.sent += data.sent;
                        this.batch.skipped += data.skipped;
                        this.batch.failed += data.failed;
                        this.batch.remaining = data.remaining;
                        this.batchResumeAfterId = data.after_id;
                        (data.results || []).forEach((row) => this.applyRowResult(row));
                        this.persistPicks();
                        if (data.remaining === 0) break;
                    }
                } catch (e) {
                    this.batch.error = 'Batch stopped. Retry to continue.';
                } finally {
                    this.batchRunning = false;
                }
            },

            async sendAllPending(resume) {
                if (!this.configured || this.batchRunning) return;
                if (!resume) {
                    const perGuest = this.templateCredits;
                    const total = perGuest * this.pendingCount;
                    const unit = perGuest === 1 ? 'credit' : 'credits';
                    const prompt = 'Send SMS to ' + this.pendingCount + ' guests who have not received one yet?\n\n'
                        + 'About ' + perGuest + ' ' + unit + ' per guest, about ' + total + ' credits in total.';
                    if (!confirm(prompt)) return;
                }
                this.batchMode = 'pending';
                this.batchRunning = true;
                this.batch.error = '';
                if (!resume) {
                    this.batch = { sent: 0, skipped: 0, failed: 0, remaining: this.pendingCount, error: '' };
                    this.batchResumeAfterId = 0;
                }
                try {
                    while (true) {
                        const res = await fetch(config.batchUrl, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': config.csrf,
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify({
                                scope: 'pending',
                                force: false,
                                limit: config.batchSize,
                                after_id: this.batchResumeAfterId,
                                template: this.template,
                                provider: this.provider,
                            }),
                        });
                        const data = await res.json();
                        this.applyProviderState(data);
                        if (!res.ok) {
                            this.batch.error = data.message || data.reason || 'Batch failed.';
                            break;
                        }
                        this.batch.sent += data.sent;
                        this.batch.skipped += data.skipped;
                        this.batch.failed += data.failed;
                        this.batch.remaining = data.remaining;
                        this.batchResumeAfterId = data.after_id;
                        (data.results || []).forEach((row) => this.applyRowResult(row));
                        this.persistPicks();
                        if (data.failed > 0 && data.sent === 0) {
                            this.batch.error = 'A batch had failures. Retry to continue.';
                            break;
                        }
                        if (data.remaining === 0) {
                            this.pendingCount = 0;
                            break;
                        }
                    }
                } catch (e) {
                    this.batch.error = 'Batch stopped. Retry to continue.';
                } finally {
                    this.batchRunning = false;
                }
            },

            async sendTest() {
                if (!this.testPhone || this.testing) return;
                this.testing = true;
                this.statusMessage = '';
                try {
                    const res = await fetch(config.testUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': config.csrf,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            phone: this.testPhone,
                            guest_id: this.selectedGuestId,
                            template: this.template,
                            provider: this.provider,
                        }),
                    });
                    const data = await res.json();
                    this.applyProviderState(data);
                    this.statusOk = !!data.ok;
                    this.statusMessage = data.ok ? 'Test SMS sent.' : (data.error || 'Test SMS failed.');
                } catch (e) {
                    this.statusOk = false;
                    this.statusMessage = 'Test SMS failed.';
                } finally {
                    this.testing = false;
                }
            },

            async copyMessage() {
                if (!this.previewMessage) return;
                await navigator.clipboard.writeText(this.previewMessage);
                this.statusOk = true;
                this.statusMessage = 'Message copied.';
            }
        };
    }
    </script>
</x-event-workspace-layout>
