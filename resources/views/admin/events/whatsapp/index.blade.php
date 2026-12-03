<x-event-workspace-layout>
    <div class="pt-6" x-data="whatsappPreview(@js([
        'templateId' => $selectedTemplate?->id ? (string) $selectedTemplate->id : '',
        'configured' => $configured,
        'provider' => $provider,
        'providerOptions' => $providerOptions,
        'pendingCount' => $stats['pending'],
        'batchSize' => $batchSize,
        'previewUrl' => \App\Support\EventWorkspace::route('whatsapp.preview', [$event, '__GUEST__']),
        'sendUrl' => \App\Support\EventWorkspace::route('whatsapp.send', [$event, '__GUEST__']),
        'batchUrl' => \App\Support\EventWorkspace::route('whatsapp.send-batch', $event),
        'providerUrl' => \App\Support\EventWorkspace::route('whatsapp.provider', $event),
        'downloadUrl' => \App\Support\EventWorkspace::route('whatsapp.download', $event),
        'sentUrl' => \App\Support\EventWorkspace::route('whatsapp.sent', [$event, '__GUEST__']),
        'revokeUrl' => \App\Support\EventWorkspace::route('whatsapp.revoke-sent', [$event, '__GUEST__']),
        'csrf' => csrf_token(),
        'pageIds' => $guests->getCollection()->filter(fn ($guest) => filled($guest->phone))->pluck('uuid')->values(),
        'pickKey' => 'linkadi-wa-picks-'.$event->id,
    ]))">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'whatsapp'])

        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">WhatsApp Send Preview</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                Choose Meta or Twilio below, then send. Open WhatsApp and Share poster stay available as a fallback.
            </p>
        </div>

        <div class="mb-6 bg-white rounded-lg border p-4">
            <h2 class="font-semibold text-gray-900 mb-2">Sending service</h2>
            <div class="grid gap-3 sm:grid-cols-2">
                <template x-for="option in providerOptions" :key="option.id">
                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border px-3 py-3"
                        :class="provider === option.id ? 'border-brand-600 bg-brand-50' : 'border-gray-200 hover:bg-gray-50'">
                        <input type="radio" name="whatsapp_provider" class="mt-1"
                            :value="option.id"
                            x-model="provider"
                            :disabled="!option.configured">
                        <span>
                            <span class="block text-sm font-medium text-gray-900" x-text="option.label"></span>
                            <span class="block text-xs text-gray-500" x-text="'From ' + option.from"></span>
                            <span class="mt-1 block text-xs font-medium"
                                :class="option.configured ? 'text-emerald-600' : 'text-amber-600'"
                                x-text="option.configured ? 'Ready' : 'Not configured'"></span>
                        </span>
                    </label>
                </template>
            </div>
            <p class="mt-2 text-xs text-gray-500">
                Meta is usually cheaper. Twilio stays available while it still has credit.
            </p>
        </div>

        @if(! $configured)
            <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/40 dark:text-amber-200">
                No WhatsApp service is configured. Add Meta and/or Twilio credentials in <code class="text-xs">.env</code>, then run <code class="text-xs">php artisan config:clear</code>.
            </div>
        @endif
        <div x-show="provider === 'twilio' && {{ $usingSandbox ? 'true' : 'false' }}" x-cloak
            class="mb-6 rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900 dark:border-sky-900/50 dark:bg-sky-950/40 dark:text-sky-200">
            Sandbox: the guest must send <code class="text-xs">{{ $sandboxJoin }}</code> to <code class="text-xs">{{ $sandboxNumber }}</code> before they can receive a message.
        </div>

        @if(! $metaWebhookConfigured)
            <div x-show="provider === 'meta'" x-cloak
                class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/40 dark:text-amber-200">
                <p class="font-medium">Meta delivery feedback is not configured.</p>
                <p class="mt-1 text-xs">
                    Meta accepts messages before checking if a number is on WhatsApp. Set <code class="font-mono">META_WHATSAPP_APP_SECRET</code> and <code class="font-mono">META_WHATSAPP_WEBHOOK_VERIFY_TOKEN</code> in <code class="font-mono">.env</code>, run <code class="font-mono">php artisan config:clear</code>, and subscribe the <code class="font-mono">messages</code> webhook field to <code class="font-mono">{{ $metaWebhookUrl }}</code> in Meta Developer Dashboard so undeliverable numbers are marked as failed.
                </p>
            </div>
        @elseif($metaHasUnconfirmedSends)
            <div x-show="provider === 'meta'" x-cloak
                class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/40 dark:text-amber-200">
                <p class="font-medium">No Meta delivery callbacks received yet.</p>
                <p class="mt-1 text-xs">
                    Meta messages stay queued until Meta posts status updates to <code class="font-mono">{{ $metaWebhookUrl }}</code>. Check Meta Developer Dashboard → WhatsApp → Configuration → Webhook and make sure the <code class="font-mono">messages</code> field is subscribed and <code class="font-mono">META_WHATSAPP_APP_SECRET</code> matches your Meta App Secret.
                </p>
            </div>
        @endif

        @if($templates->isEmpty())
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900/50 dark:bg-red-950/40 dark:text-red-200">
                No approved WhatsApp template is available.
                @if(auth()->user()?->isPlatformStaff())
                    Add one under <a href="{{ route('admin.event-settings.whatsapp-templates.index') }}" class="underline">Event Settings → WhatsApp Templates</a>.
                @else
                    Ask an admin to add an approved template.
                @endif
            </div>
        @endif

        @if($linkWarning)
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900/50 dark:bg-red-950/40 dark:text-red-200">
                {{ $linkWarning }}
            </div>
        @endif

        @if(session('success'))
            <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                {{ session('success') }}
            </div>
        @endif

        <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            <div class="bg-white rounded-lg border p-4 text-center">
                <p class="text-2xl font-bold">{{ $stats['total'] }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Total Guests</p>
            </div>
            <div class="bg-white rounded-lg border p-4 text-center">
                <p class="text-2xl font-bold text-green-600">{{ $stats['with_phone'] }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">With Phone</p>
            </div>
            <div class="bg-white rounded-lg border p-4 text-center">
                <p class="text-2xl font-bold text-brand-600">{{ $stats['sent'] }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Sent via WhatsApp</p>
            </div>
            <div class="bg-white rounded-lg border p-4 text-center">
                <p class="text-2xl font-bold text-red-600">{{ $stats['failed'] }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Failed</p>
            </div>
            <div class="bg-white rounded-lg border p-4 text-center">
                <p class="text-2xl font-bold tabular-nums">{{ $stats['pending'] }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Pending with phone</p>
            </div>
        </div>

        <div class="grid lg:grid-cols-2 gap-6">
            <div class="space-y-4">
                <div class="bg-white rounded-lg border p-4">
                    <h2 class="font-semibold text-gray-900 mb-2">WhatsApp template</h2>
                    @if($templates->isEmpty())
                        <p class="text-sm text-gray-500">No approved templates to select.</p>
                    @else
                        <form method="POST" action="{{ \App\Support\EventWorkspace::route('whatsapp.template', $event) }}">
                            @csrf
                            <select name="whatsapp_template_id" x-model="templateId" @change="refreshPreview()" class="w-full rounded-lg border px-3 py-2 text-sm">
                                @foreach($templates as $item)
                                    <option value="{{ $item->id }}" @selected($selectedTemplate?->id === $item->id)>{{ $item->label }} ({{ $item->name }})</option>
                                @endforeach
                            </select>
                            <p class="mt-2 text-xs text-gray-500">Link invites open the guest page. RSVP replies save attendance. Contribution replies save a pledge. Template wording is managed in Event Settings.</p>
                            <button type="submit" class="mt-3 px-4 py-2 bg-gray-800 text-white text-sm rounded-lg hover:bg-gray-900">Use this template</button>
                        </form>
                    @endif
                    @if($selectedTemplate)
                        <pre class="mt-3 whitespace-pre-wrap rounded-lg bg-gray-50 p-3 text-xs text-gray-700">{{ $selectedTemplate->body }}</pre>
                    @endif
                </div>

                <div class="bg-white rounded-lg border p-4">
                    <form method="GET" class="flex flex-wrap gap-2">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search guest..." class="flex-1 min-w-[140px] px-3 py-2 border rounded-lg text-sm">
                        <select name="filter" class="px-3 py-2 border rounded-lg text-sm">
                            <option value="">All guests</option>
                            <option value="with_phone" @selected(request('filter') === 'with_phone')>Has phone</option>
                            <option value="no_phone" @selected(request('filter') === 'no_phone')>No phone</option>
                            <option value="not_sent" @selected(request('filter') === 'not_sent')>Not sent yet</option>
                            <option value="sent" @selected(request('filter') === 'sent')>Already sent</option>
                            <option value="failed" @selected(request('filter') === 'failed')>Failed</option>
                        </select>
                        <button type="submit" class="px-3 py-2 bg-gray-600 text-white rounded-lg text-sm">Filter</button>
                    </form>
                </div>

                <div class="bg-white rounded-lg border overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-4 py-3">
                        <div class="flex flex-wrap items-center gap-3">
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                                <input type="checkbox" class="rounded border-gray-300"
                                    :checked="pageFullyPicked()"
                                    @change="togglePage($event.target.checked)"
                                    :disabled="pageIds.length < 1 || batchRunning">
                                Select this page
                            </label>
                            <p class="text-sm text-gray-600">
                                <span class="font-medium tabular-nums" x-text="picked.length"></span> selected
                                <button type="button" x-show="picked.length" x-cloak @click="clearPicks()" class="ml-1 text-xs text-gray-500 underline">Clear</button>
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button"
                                @click="downloadPdf('selected')"
                                :disabled="batchRunning || picked.length < 1"
                                class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-800 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40">
                                Download selected
                            </button>
                            <button type="button"
                                @click="downloadPdf('failed')"
                                :disabled="batchRunning"
                                class="rounded-lg border border-red-300 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-40">
                                Download failed
                            </button>
                            <button type="button"
                                @click="sendSelected()"
                                :disabled="!canUseSelectedProvider || batchRunning || picked.length < 1 || !templateId"
                                class="rounded-lg bg-[#25D366] px-3 py-1.5 text-sm font-medium text-white hover:bg-[#20BD5A] disabled:cursor-not-allowed disabled:opacity-40">
                                <span x-show="!(batchRunning && batchMode === 'selected')">Send selected</span>
                                <span x-show="batchRunning && batchMode === 'selected'" x-cloak>Sending…</span>
                            </button>
                            <button type="button"
                                @click="sendAllPending()"
                                :disabled="!canUseSelectedProvider || batchRunning || pendingCount < 1"
                                class="rounded-lg bg-brand-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-40">
                                <span x-show="!(batchRunning && batchMode === 'pending')">Send all not yet sent</span>
                                <span x-show="batchRunning && batchMode === 'pending'" x-cloak>Sending…</span>
                            </button>
                        </div>
                    </div>
                    <div x-show="batch.remaining !== null || batch.sent || batch.error" x-cloak class="border-b border-gray-100 px-4 py-3 text-sm">
                        <div class="mb-2 h-2 overflow-hidden rounded-full bg-gray-100">
                            <div class="h-full rounded-full bg-brand-600 transition-all" :style="'width:' + batchPercent() + '%'"></div>
                        </div>
                        <p class="text-gray-600">
                            Sent <span class="font-semibold tabular-nums" x-text="batch.sent"></span>
                            · skipped <span x-text="batch.skipped"></span>
                            · failed <span x-text="batch.failed"></span>
                            · remaining <span x-text="batch.remaining === null ? '—' : batch.remaining"></span>
                        </p>
                        <p x-show="batch.error" class="mt-1 text-red-600" x-text="batch.error"></p>
                        <button type="button" x-show="batch.error && !batchRunning" @click="batchMode === 'selected' ? sendSelected(true) : sendAllPending(true)" class="mt-2 text-xs font-medium text-brand-600 hover:underline">Retry remaining</button>
                    </div>
                    <div class="divide-y divide-gray-100 max-h-[560px] overflow-y-auto">
                        @forelse($guests as $guest)
                        @php
                            $waSent = $guest->invitations->isNotEmpty();
                            $waMessage = $guest->latestOutboundWhatsapp;
                            $waFailed = ! $waSent && $waMessage?->isFailed();
                        @endphp
                        <div x-data="{ revoked: false, revoking: false }"
                             class="relative w-full px-4 py-3 hover:bg-gray-50 dark:hover:bg-neutral-900 transition-colors"
                             :class="selectedGuestId === '{{ $guest->uuid }}' ? 'bg-brand-50 border-l-4 border-brand-600' : ''">
                            <div class="flex justify-between items-start gap-3">
                                <input type="checkbox" class="mt-1 rounded border-gray-300"
                                    @click.stop
                                    @disabled(! filled($guest->phone))
                                    :checked="isPicked('{{ $guest->uuid }}')"
                                    @change="togglePick('{{ $guest->uuid }}', $event.target.checked)"
                                    aria-label="Select {{ $guest->full_name }}">
                                <button type="button"
                                    @click="selectGuest('{{ $guest->uuid }}', '{{ addslashes($guest->full_name) }}', '{{ $guest->phone ?? '' }}', {{ $guest->qrCode ? 'true' : 'false' }}, {{ $guest->invitations->isNotEmpty() ? 'true' : 'false' }})"
                                    class="flex-1 text-left min-w-0">
                                    <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ $guest->full_name }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $guest->guest_code }}</p>
                                </button>
                                <div class="text-right shrink-0">
                                    @if($guest->phone)
                                        <span class="text-xs {{ $waFailed ? 'font-medium text-red-600' : 'text-green-600' }}"
                                            :class="rowLive['{{ $guest->uuid }}'] === 'failed' ? '!text-red-600 font-medium' : (rowLive['{{ $guest->uuid }}'] === 'sent' ? '!text-green-600' : '')">{{ $guest->phone }}</span>
                                    @else
                                        <span class="text-xs text-red-400">No phone</span>
                                    @endif
                                    <div x-show="rowLive['{{ $guest->uuid }}'] === 'failed'" x-cloak>
                                        <p class="mt-0.5 text-xs font-medium text-red-600">Failed</p>
                                        <p class="max-w-[14rem] truncate text-xs text-red-500" :title="rowErrors['{{ $guest->uuid }}'] || ''" x-text="rowErrors['{{ $guest->uuid }}'] || ''"></p>
                                    </div>
                                    <p x-show="rowLive['{{ $guest->uuid }}'] === 'sent'" x-cloak class="mt-0.5 text-xs text-gray-400">Sent just now</p>
                                    <div x-show="!rowLive['{{ $guest->uuid }}']">
                                    @if($waSent)
                                        @php
                                            $waDeliveryStatus = $waMessage?->status;
                                            $waBadgeClass = match ($waDeliveryStatus) {
                                                \App\Models\WhatsAppMessage::STATUS_READ => 'bg-sky-100 text-sky-700',
                                                \App\Models\WhatsAppMessage::STATUS_DELIVERED => 'bg-emerald-100 text-emerald-700',
                                                \App\Models\WhatsAppMessage::STATUS_SENT => 'bg-gray-100 text-gray-700',
                                                \App\Models\WhatsAppMessage::STATUS_QUEUED => 'bg-amber-100 text-amber-700',
                                                default => null,
                                            };
                                        @endphp
                                        <div x-show="!revoked" class="mt-0.5 flex items-center justify-end gap-2">
                                            @if($waBadgeClass && $waMessage)
                                                <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-medium {{ $waBadgeClass }}"
                                                    @if($waDeliveryStatus === \App\Models\WhatsAppMessage::STATUS_QUEUED) title="Accepted by WhatsApp provider; waiting for delivery confirmation" @endif>
                                                    {{ $waMessage->deliveryLabel() }}
                                                </span>
                                            @endif
                                            <p class="text-xs text-gray-400 dark:text-gray-500">Sent {{ $guest->invitations->first()->sent_at->diffForHumans() }}</p>
                                            <button type="button"
                                                x-show="!revoking"
                                                @click.stop="revoking = true; revokeGuestSent('{{ $guest->uuid }}', () => { revoked = true }).finally(() => revoking = false)"
                                                class="text-xs text-red-600 hover:underline">
                                                Undo
                                            </button>
                                            <span x-show="revoking" x-cloak class="text-xs text-gray-400 dark:text-gray-500">Undoing…</span>
                                        </div>
                                        <p x-show="revoked" x-cloak class="text-xs text-gray-400 mt-0.5">Not sent</p>
                                    @elseif($waFailed)
                                        <p class="mt-0.5 text-xs font-medium text-red-600">Failed</p>
                                        @if(filled($waMessage->error_message))
                                            <p class="max-w-[14rem] truncate text-xs text-red-500" title="{{ $waMessage->error_message }}">{{ $waMessage->error_message }}</p>
                                        @endif
                                    @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        @empty
                        <p class="px-4 py-8 text-center text-gray-500 text-sm">No guests found</p>
                        @endforelse
                    </div>
                    <div class="p-3 border-t">{{ $guests->links('vendor.pagination.compact') }}</div>
                </div>
            </div>

            <div>
                <div class="bg-white rounded-lg border overflow-hidden sticky top-4">
                    <div class="bg-[#075E54] text-white px-4 py-3 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-white/20 flex items-center justify-center text-sm font-bold" x-text="selectedGuestName ? selectedGuestName.charAt(0) : '?'"></div>
                        <div>
                            <p class="text-sm font-medium" x-text="selectedGuestName || 'Select a guest'"></p>
                            <p class="text-xs opacity-75" x-text="selectedGuestPhone || '—'"></p>
                        </div>
                        <div class="ml-auto">
                            <svg class="w-5 h-5 opacity-75" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.435 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                        </div>
                    </div>

                    <div class="bg-[#ECE5DD] min-h-[400px] max-h-[calc(100vh-8rem)] overflow-y-auto p-4">
                        <template x-if="!selectedGuestId">
                            <div class="flex items-center justify-center h-64 text-gray-400 text-sm">
                                Select a guest from the list to preview the message
                            </div>
                        </template>

                        <template x-if="selectedGuestId && loading">
                            <div class="flex items-center justify-center h-32">
                                <div class="animate-spin w-6 h-6 border-2 border-brand-600 border-t-transparent rounded-full"></div>
                            </div>
                        </template>

                        <template x-if="selectedGuestId && !loading && previewMessage">
                            <div class="flex justify-end mb-4">
                                <div class="max-w-[85%] bg-[#DCF8C6] rounded-lg rounded-tr-none shadow-sm px-3 py-2 relative">
                                    <img x-show="posterShareUrl || templateMediaUrl" x-cloak :src="posterShareUrl || templateMediaUrl" alt="Invitation" class="mb-2 block h-auto w-full rounded-md object-contain">
                                    <p class="text-sm text-gray-800 whitespace-pre-wrap leading-relaxed" x-text="previewMessage"></p>
                                    <p x-show="templateButtonText" class="mt-2 text-center text-xs font-medium text-brand-700" x-text="templateButtonText"></p>
                                    <p class="text-right text-xs text-gray-400 mt-1" x-text="previewTime"></p>
                                    <div class="absolute -right-2 top-0 w-0 h-0 border-t-8 border-t-[#DCF8C6] border-r-8 border-r-transparent"></div>
                                </div>
                            </div>
                        </template>

                        <template x-if="selectedGuestId && !loading && !hasQr">
                            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3 text-sm text-yellow-800 mb-4">
                                This guest has no QR code yet. A code will be generated when you preview.
                            </div>
                        </template>

                        <template x-if="selectedGuestId && !loading && !selectedGuestPhone">
                            <div class="bg-red-50 border border-red-200 rounded-lg p-3 text-sm text-red-700">
                                This guest has no phone number. Add a phone number to send via WhatsApp.
                            </div>
                        </template>
                    </div>

                    <div class="border-t p-4 bg-gray-50 dark:bg-neutral-900 space-y-3">
                        <div x-show="previewUrl" class="bg-white border rounded-lg px-3 py-2">
                            <p class="text-xs text-gray-400 mb-0.5">Invitation link in message</p>
                            <p class="text-sm font-mono text-brand-600 break-all" x-text="previewUrl"></p>
                        </div>

                        <div x-show="deliveryStatus" x-cloak class="text-xs text-gray-500">
                            Delivery: <span class="font-medium text-gray-700" x-text="deliveryStatus"></span>
                        </div>

                        <div x-show="hasSent" x-cloak class="flex items-center justify-between gap-3 bg-brand-50 border border-brand-200 rounded-lg px-3 py-2">
                            <div class="text-sm text-brand-800">
                                <span class="font-medium">Sent via WhatsApp</span>
                                <span x-show="lastSent" class="text-brand-600" x-text="'• ' + lastSent"></span>
                            </div>
                            <button type="button"
                                @click="revokeSent()"
                                :disabled="revoking"
                                class="text-xs px-2.5 py-1 border border-red-300 text-red-700 rounded-md hover:bg-red-50 disabled:opacity-50">
                                <span x-show="!revoking">Mark as not sent</span>
                                <span x-show="revoking" x-cloak>Undoing…</span>
                            </button>
                        </div>

                        <p x-show="statusMessage" class="text-center text-sm" :class="statusOk ? 'text-emerald-600' : 'text-red-600'" x-text="statusMessage"></p>

                        <div class="flex gap-3">
                            <button type="button"
                                @click="sendApi(false)"
                                x-show="!hasSent"
                                :disabled="!canSendApi"
                                class="flex-1 flex items-center justify-center gap-2 px-4 py-3 bg-[#25D366] text-white rounded-lg font-medium hover:bg-[#20BD5A] disabled:opacity-40 disabled:cursor-not-allowed">
                                <span x-show="!sending">Send via WhatsApp</span>
                                <span x-show="sending" x-cloak>Sending…</span>
                            </button>
                            <button type="button"
                                @click="sendApi(true)"
                                x-show="hasSent"
                                x-cloak
                                :disabled="!canSendApi"
                                class="flex-1 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 font-medium text-amber-900 hover:bg-amber-100 disabled:opacity-40">
                                <span x-show="!sending">Resend via WhatsApp</span>
                                <span x-show="sending" x-cloak>Sending…</span>
                            </button>
                            <button type="button"
                                @click="copyMessage()"
                                :disabled="!previewMessage"
                                class="px-4 py-3 border border-gray-200 dark:border-neutral-700 rounded-lg text-sm text-gray-700 hover:bg-gray-100 disabled:opacity-40">
                                Copy Message
                            </button>
                        </div>

                        <div class="flex gap-3">
                            <button type="button"
                                @click="openWhatsAppFallback()"
                                :disabled="sharing || (!whatsappUrl && !posterShareUrl) || !selectedGuestPhone"
                                class="flex-1 rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 disabled:opacity-40">
                                <span x-text="shareButtonLabel"></span>
                            </button>
                        </div>
                        <p x-show="canSharePoster" class="text-xs text-gray-500 dark:text-gray-400 text-center">On a phone, Share sends the poster with this caption. On desktop it opens WhatsApp with text only.</p>
                        <p x-show="copied" class="text-green-600 text-sm text-center">Message copied!</p>
                        <p x-show="revokedFlash" x-cloak class="text-gray-500 text-sm text-center">Send record removed.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    function whatsappPreview(config) {
        return {
            templateId: config.templateId || '',
            configured: config.configured,
            provider: config.provider || 'meta',
            providerOptions: config.providerOptions || [],
            pendingCount: config.pendingCount,
            selectedGuestId: null,
            selectedGuestName: '',
            selectedGuestPhone: '',
            hasQr: true,
            previewMessage: '',
            previewUrl: '',
            whatsappUrl: '',
            posterShareUrl: '',
            templateMediaUrl: '',
            templateButtonText: '',
            canSharePoster: false,
            previewTime: '',
            loading: false,
            sharing: false,
            sending: false,
            copied: false,
            hasSent: false,
            lastSent: '',
            deliveryStatus: '',
            revoking: false,
            revokedFlash: false,
            statusMessage: '',
            statusOk: true,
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
                // Remember the chosen sending service for this event so a refresh keeps it.
                this.$watch('provider', (value) => {
                    if (!value || !config.providerUrl) return;
                    fetch(config.providerUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': config.csrf,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ provider: value }),
                    }).catch(() => {});
                });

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

            downloadPdf(scope) {
                if (scope === 'selected' && this.picked.length < 1) return;
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = config.downloadUrl;
                const add = (name, value) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = name;
                    input.value = value;
                    form.appendChild(input);
                };
                add('_token', config.csrf);
                add('scope', scope);
                if (scope === 'selected') {
                    this.picked.forEach((id) => add('guest_ids[]', id));
                }
                document.body.appendChild(form);
                form.submit();
                form.remove();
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
                    this.rowErrors = { ...this.rowErrors, [row.guest_id]: row.reason || 'WhatsApp failed.' };
                }
            },

            get shareButtonLabel() {
                if (this.sharing) return 'Sharing…';
                if (this.hasSent) {
                    return this.canSharePoster ? 'Share poster again' : 'Open WhatsApp instead';
                }
                return this.canSharePoster ? 'Share poster' : 'Open WhatsApp instead';
            },

            sendFailureMessage(data) {
                const errors = data && data.errors ? Object.values(data.errors).flat() : [];
                return (data && (data.reason || errors[0] || data.message)) || 'Could not send WhatsApp.';
            },

            get canUseSelectedProvider() {
                const option = (this.providerOptions || []).find((item) => item.id === this.provider);
                return !!(option && option.configured);
            },

            get canSendApi() {
                return this.canUseSelectedProvider && this.selectedGuestId && this.selectedGuestPhone && !this.sending && this.previewMessage && this.templateId;
            },

            batchPercent() {
                const done = this.batch.sent + this.batch.skipped + this.batch.failed;
                const total = done + (this.batch.remaining || 0);
                if (!total) return 0;
                return Math.min(100, Math.round((done / total) * 100));
            },

            selectGuest(id, name, phone, hasQr, initialHasSent) {
                this.selectedGuestId = id;
                this.selectedGuestName = name;
                this.selectedGuestPhone = phone;
                this.hasQr = hasQr;
                this.hasSent = !!initialHasSent;
                this.lastSent = '';
                this.copied = false;
                this.revokedFlash = false;
                this.statusMessage = '';
                this.canSharePoster = false;
                this.posterShareUrl = '';
                this.refreshPreview();
            },

            async refreshPreview() {
                if (!this.selectedGuestId) return;
                this.loading = true;
                const url = config.previewUrl.replace('__GUEST__', this.selectedGuestId)
                    + '?whatsapp_template_id=' + encodeURIComponent(this.templateId || '');
                try {
                    const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }});
                    const data = await res.json();
                    this.previewMessage = data.message;
                    this.previewUrl = data.invitation_url;
                    this.whatsappUrl = data.whatsapp_url;
                    this.canSharePoster = !!data.can_share_poster;
                    this.posterShareUrl = data.poster_share_url || '';
                    this.templateMediaUrl = data.template_media_url || '';
                    this.templateButtonText = data.template_button_text || '';
                    this.previewTime = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                    this.hasQr = data.has_qr !== false;
                    this.hasSent = !!data.has_sent;
                    this.lastSent = data.last_sent || '';
                    this.deliveryStatus = data.delivery_status || '';
                } catch (e) {
                    this.previewMessage = 'Failed to load preview.';
                } finally {
                    this.loading = false;
                }
            },

            async sendApi(force) {
                if (!this.canSendApi) return;
                if (force && !confirm('This guest already received a WhatsApp invite. Send again?')) return;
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
                        body: JSON.stringify({
                            force: !!force,
                            whatsapp_template_id: this.templateId || null,
                            provider: this.provider || null,
                        }),
                    });
                    const data = await res.json();
                    if (data.status === 'sent') {
                        this.hasSent = true;
                        this.lastSent = 'just now';
                        this.deliveryStatus = 'queued';
                        this.statusOk = true;
                        this.statusMessage = this.provider === 'meta'
                            ? 'WhatsApp sent via Meta.'
                            : 'WhatsApp sent via Twilio.';
                        this.applyRowResult({ guest_id: this.selectedGuestId, status: 'sent' });
                        this.persistPicks();
                    } else if (data.status === 'failed') {
                        this.statusOk = false;
                        this.statusMessage = this.sendFailureMessage(data);
                        this.applyRowResult({
                            guest_id: this.selectedGuestId,
                            status: 'failed',
                            reason: this.statusMessage,
                        });
                    } else {
                        this.statusOk = false;
                        this.statusMessage = this.sendFailureMessage(data);
                    }
                } catch (e) {
                    this.statusOk = false;
                    this.statusMessage = 'Could not send WhatsApp.';
                } finally {
                    this.sending = false;
                }
            },

            async sendSelected(resume) {
                if (!this.canUseSelectedProvider || this.batchRunning || !this.templateId || this.picked.length < 1) return;
                if (!resume && !confirm('Send WhatsApp to ' + this.picked.length + ' selected guests? Guests already sent are skipped.')) return;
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
                                whatsapp_template_id: this.templateId || null,
                                provider: this.provider || null,
                            }),
                        });
                        const data = await res.json();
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
                if (!this.canUseSelectedProvider || this.batchRunning || !this.templateId) return;
                if (!resume && !confirm('Send WhatsApp to all guests who have a phone and have not received one yet?')) return;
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
                                whatsapp_template_id: this.templateId || null,
                                provider: this.provider || null,
                            }),
                        });
                        const data = await res.json();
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

            async openWhatsAppFallback() {
                if (this.sharing || (!this.whatsappUrl && !this.posterShareUrl)) return;
                this.sharing = true;
                try {
                    let sharedViaSheet = false;
                    if (this.canSharePoster && this.posterShareUrl) {
                        try {
                            sharedViaSheet = await this.sharePosterWithCaption();
                        } catch (e) {
                            if (e && e.name === 'AbortError') return;
                        }
                    }

                    if (!sharedViaSheet) {
                        if (!this.whatsappUrl) return;
                        window.open(this.whatsappUrl, '_blank');
                    }

                    const sentUrl = config.sentUrl.replace('__GUEST__', this.selectedGuestId);
                    await fetch(sentUrl, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': config.csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                        body: JSON.stringify({ link: this.previewUrl })
                    });
                    this.hasSent = true;
                    this.lastSent = 'just now';
                    this.revokedFlash = false;
                } finally {
                    this.sharing = false;
                }
            },

            async sharePosterWithCaption() {
                const res = await fetch(this.posterShareUrl, { credentials: 'same-origin' });
                if (!res.ok) throw new Error('poster fetch failed');
                const blob = await res.blob();
                const file = new File([blob], 'invitation.jpg', { type: blob.type || 'image/jpeg' });
                if (!navigator.share || !navigator.canShare || !navigator.canShare({ files: [file] })) {
                    return false;
                }
                await navigator.share({
                    files: [file],
                    text: this.previewMessage,
                    title: 'Invitation'
                });
                return true;
            },

            async revokeSent() {
                if (!this.selectedGuestId || this.revoking) return;
                if (!confirm("Undo the WhatsApp send record for this guest? Use this when the number isn't on WhatsApp.")) return;
                this.revoking = true;
                try {
                    const url = config.revokeUrl.replace('__GUEST__', this.selectedGuestId);
                    const res = await fetch(url, {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': config.csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' }
                    });
                    if (res.ok) {
                        this.hasSent = false;
                        this.lastSent = '';
                        this.deliveryStatus = '';
                        this.revokedFlash = true;
                    }
                } finally {
                    this.revoking = false;
                }
            },

            async revokeGuestSent(guestId, onSuccess) {
                if (!confirm("Undo the WhatsApp send record for this guest? Use this when the number isn't on WhatsApp.")) return;
                try {
                    const url = config.revokeUrl.replace('__GUEST__', guestId);
                    const res = await fetch(url, {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': config.csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' }
                    });
                    if (res.ok) {
                        if (typeof onSuccess === 'function') onSuccess();
                        if (this.selectedGuestId === guestId) {
                            this.hasSent = false;
                            this.lastSent = '';
                            this.deliveryStatus = '';
                            this.revokedFlash = true;
                        }
                    }
                } catch (e) { /* ignore */ }
            },

            async copyMessage() {
                if (!this.previewMessage) return;
                await navigator.clipboard.writeText(this.previewMessage);
                this.copied = true;
            }
        };
    }
    </script>
</x-event-workspace-layout>
