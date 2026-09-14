<x-event-workspace-layout>
    <div class="pt-6" x-data="shareModal()">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'qr'])

        <div class="mb-6 flex justify-between items-center flex-wrap gap-3">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">QR Codes & Invitations</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Short links like <code class="bg-gray-100 px-1 rounded">/g/ABC23XYZ</code> — easy to share on WhatsApp</p>
            </div>
            <div class="flex gap-2">
                <form method="POST" action="{{ \App\Support\EventWorkspace::route('qr.generate-all', $event) }}">
                    @csrf
                    <button type="submit" class="landing-btn-primary px-4 py-2">Generate Missing QR</button>
                </form>
                <form method="POST" action="{{ \App\Support\EventWorkspace::route('qr.generate-all', $event) }}" onsubmit="return confirm('Regenerate ALL will invalidate existing printed QR codes. Continue?')">
                    @csrf
                    <input type="hidden" name="regenerate" value="1">
                    <button type="submit" class="landing-btn-secondary px-4 py-2">Regenerate All</button>
                </form>
            </div>
        </div>

        <div class="landing-card overflow-x-auto">
            <table class="admin-table dark:divide-neutral-800">
                <thead class="bg-gray-50 dark:bg-neutral-900">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Guest</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Invite Link</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">QR</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-neutral-800">
                    @foreach($guests as $guest)
                    <tr class="hover:bg-gray-50 dark:hover:bg-neutral-900">
                        <td class="px-4 py-3">
                            <div class="text-sm font-medium">{{ $guest->full_name }}</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ $guest->guest_code }}</div>
                        </td>
                        <td class="px-4 py-3">
                            @if($guest->qrCode?->invite_code)
                                <code class="text-xs bg-green-50 text-green-800 px-2 py-1 rounded">/g/{{ $guest->qrCode->invite_code }}</code>
                            @elseif($guest->qrCode)
                                <span class="text-xs text-yellow-600">Legacy link — regenerate for short URL</span>
                            @else
                                <span class="text-gray-400 text-xs">Not generated</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($guest->qrCode?->qr_image_path)
                                <img src="{{ asset('storage/' . $guest->qrCode->qr_image_path) }}" alt="QR" class="h-8 w-8 rounded border object-contain">
                            @else
                                <span class="text-gray-400 text-sm">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right text-sm">
                            <div class="flex justify-end gap-2 flex-wrap">
                                @if($guest->qrCode)
                                    <button type="button" @click="openShare('{{ \App\Support\EventWorkspace::route('qr.share', [$event, $guest]) }}', '{{ $guest->full_name }}')" class="text-green-600 hover:text-green-800 font-medium">Share</button>
                                    <a href="{{ \App\Support\EventWorkspace::route('qr.download', [$event, $guest]) }}" class="text-brand-600 hover:text-brand-800">Download</a>
                                @endif
                                <form method="POST" action="{{ \App\Support\EventWorkspace::route('qr.generate', [$event, $guest]) }}" class="inline" onsubmit="return confirm('Regenerate QR? Old codes will stop working.')">
                                    @csrf
                                    <button type="submit" class="text-gray-500 hover:text-gray-700 dark:text-gray-300">{{ $guest->qrCode ? 'Regenerate' : 'Generate' }}</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="p-4">{{ $guests->links() }}</div>
        </div>

        {{-- Share modal --}}
        <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" @keydown.escape.window="open = false">
            <div class="bg-white rounded-xl shadow-xl max-w-lg w-full p-6 max-h-[90vh] overflow-y-auto" @click.outside="open = false">
                <h3 class="text-lg font-bold text-gray-900 mb-1">Share Invitation</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-4" x-text="guestName"></p>

                {{-- WhatsApp preview bubble --}}
                <div class="mb-4">
                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">WhatsApp preview</p>
                    <div class="bg-[#ECE5DD] rounded-xl p-3">
                        <div class="flex justify-end">
                            <div class="max-w-[90%] bg-[#DCF8C6] rounded-lg rounded-tr-none px-3 py-2 shadow-sm">
                                <p class="text-sm text-gray-800 whitespace-pre-wrap leading-relaxed" x-text="data.whatsapp_message"></p>
                                <p class="text-right text-xs text-gray-400 mt-1" x-text="new Date().toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'})"></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-gray-50 dark:bg-neutral-900 rounded-lg p-3 mb-4">
                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Short link</p>
                    <p class="text-sm font-mono break-all text-brand-600" x-text="data.invitation_url"></p>
                </div>

                <div class="grid grid-cols-2 gap-2 mb-4">
                    <button @click="copyLink()" class="px-4 py-2 bg-brand-600 text-white rounded-lg text-sm hover:bg-brand-700">Copy Link</button>
                    <button @click="sendWhatsAppApi()" x-show="data.twilio_configured" class="px-4 py-2 bg-[#25D366] text-white rounded-lg text-sm hover:bg-[#20BD5A]" :disabled="sendingApi">
                        <span x-show="!sendingApi">Send via WhatsApp</span>
                        <span x-show="sendingApi" x-cloak>Sending…</span>
                    </button>
                    <button @click="openWhatsApp()" x-show="data.whatsapp" class="px-4 py-2 bg-[#25D366] text-white rounded-lg text-sm hover:bg-[#20BD5A]" :class="data.twilio_configured ? 'opacity-80' : ''">Open WhatsApp</button>
                    <a x-bind:href="data.sms" x-show="data.sms" @click="markSent('sms')" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm text-center hover:bg-blue-700">SMS</a>
                    <a x-bind:href="data.mailto" @click="markSent('email')" class="landing-btn-secondary px-4 py-2 text-sm text-center hover:bg-gray-700">Email</a>
                </div>
                <p x-show="sendStatus" class="text-sm text-center mb-2" :class="sendOk ? 'text-green-600' : 'text-red-600'" x-text="sendStatus"></p>

                <p x-show="copied" class="text-green-600 text-sm text-center mb-2">Link copied!</p>
                <a href="{{ \App\Support\EventWorkspace::route('whatsapp.index', $event) }}" class="block text-center text-sm text-brand-600 hover:underline mb-3">Open full WhatsApp send screen →</a>
                @if(auth()->user()?->isPlatformStaff())
                    <a href="{{ route('admin.events.sms.index', $event) }}" class="block text-center text-sm text-brand-600 hover:underline mb-3">Open SMS send screen →</a>
                @endif
                <button @click="open = false" class="w-full py-2 text-gray-600 text-sm">Close</button>
            </div>
        </div>
    </div>

    <script>
    function shareModal() {
        return {
            open: false,
            guestName: '',
            guestId: null,
            copied: false,
            sendingApi: false,
            sendStatus: '',
            sendOk: true,
            data: { invitation_url: '', whatsapp: '', whatsapp_message: '', whatsapp_send_url: '', twilio_configured: false, mailto: '', sms: '' },
            sentUrl: '',
            csrf: document.querySelector('meta[name="csrf-token"]').content,
            async openShare(url, name) {
                this.guestName = name;
                this.copied = false;
                this.sendStatus = '';
                this.sendingApi = false;
                this.sentUrl = url.replace('/share', '/sent');
                const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }});
                if (!res.ok) { alert('Failed to load share links'); return; }
                this.data = await res.json();
                this.open = true;
            },
            async copyLink() {
                await navigator.clipboard.writeText(this.data.invitation_url);
                this.copied = true;
            },
            async sendWhatsAppApi() {
                if (!this.data.whatsapp_send_url || this.sendingApi) return;
                this.sendingApi = true;
                this.sendStatus = '';
                try {
                    const res = await fetch(this.data.whatsapp_send_url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': this.csrf,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ force: false }),
                    });
                    const payload = await res.json();
                    if (payload.status === 'sent') {
                        this.sendOk = true;
                        this.sendStatus = 'WhatsApp sent.';
                    } else {
                        this.sendOk = false;
                        this.sendStatus = payload.reason || 'Could not send WhatsApp.';
                    }
                } catch (e) {
                    this.sendOk = false;
                    this.sendStatus = 'Could not send WhatsApp.';
                } finally {
                    this.sendingApi = false;
                }
            },
            async openWhatsApp() {
                if (!this.data.whatsapp) return;
                window.open(this.data.whatsapp, '_blank');
                await this.markSent('whatsapp');
            },
            async markSent(channel) {
                await fetch(this.sentUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                    body: JSON.stringify({ channel, link: this.data.invitation_url })
                });
            }
        };
    }
    </script>
</x-event-workspace-layout>
