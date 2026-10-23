<x-event-workspace-layout>
    <div class="pt-4" x-data="scannerApp()" x-init="init()">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'scanner'])

        <div class="grid grid-cols-3 gap-2 mb-4 max-w-lg mx-auto">
            <div class="landing-card p-3 text-center">
                <p class="text-[11px] text-gray-500 uppercase tracking-wide">Arrived</p>
                <p class="text-2xl font-bold text-green-600" x-text="stats.totalArrived">{{ $stats['totalArrived'] }}</p>
            </div>
            <div class="landing-card p-3 text-center">
                <p class="text-[11px] text-gray-500 uppercase tracking-wide">Pending</p>
                <p class="text-2xl font-bold text-gray-700 dark:text-gray-300" x-text="stats.totalPending">{{ $stats['totalPending'] }}</p>
            </div>
            <div class="landing-card p-3 text-center">
                <p class="text-[11px] text-gray-500 uppercase tracking-wide">Invited</p>
                <p class="text-2xl font-bold text-gray-900 dark:text-white"
                   x-text="stats.expectedHeads ?? stats.totalInvited">{{ $stats['expectedHeads'] ?? $stats['totalInvited'] }}</p>
            </div>
        </div>

        <div class="max-w-lg mx-auto mb-3 flex items-center justify-between gap-2">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium"
                  :class="online ? 'bg-green-50 text-green-800' : 'bg-amber-50 text-amber-900'">
                <span class="h-1.5 w-1.5 rounded-full" :class="online ? 'bg-green-500' : 'bg-amber-500'"></span>
                <span x-text="statusLabel()"></span>
            </span>
            <span x-show="pendingCount > 0" x-cloak class="text-xs font-medium text-amber-700" x-text="'Pending sync: ' + pendingCount"></span>
        </div>

        <div class="max-w-lg mx-auto">
            <div class="scanner-frame">
                <div id="qr-reader"></div>

                <div class="scanner-overlay" x-show="scanning && !result && !promptGuest" x-cloak>
                    <div class="scan-guide">
                        <span class="corner tl"></span>
                        <span class="corner tr"></span>
                        <span class="corner bl"></span>
                        <span class="corner br"></span>
                    </div>
                    <p class="scan-hint">Point camera at guest QR</p>
                </div>

                <div x-show="!scanning && !starting" class="scanner-tap-start">
                    <button type="button"
                            @click="startScanner(true)"
                            class="tap-start-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-10 w-10 mb-2">
                            <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                            <circle cx="12" cy="13" r="4"/>
                        </svg>
                        <span x-text="cameraError ? 'Retry Camera' : 'Tap to Start Camera'">Tap to Start Camera</span>
                    </button>
                    <p x-show="cameraError" x-text="cameraError" class="tap-start-error"></p>
                    <p x-show="!cameraError" class="tap-start-hint">Tap once to allow the camera</p>
                </div>

                <div x-show="starting || processing" x-cloak class="scanner-processing">
                    <div class="spinner"></div>
                </div>
            </div>

            <div class="bg-white rounded-lg border mt-4 overflow-hidden">
                <div class="px-4 pt-3 pb-2">
                    <p class="text-sm font-semibold text-gray-800">Search Guest</p>
                    <p class="text-[11px] text-gray-500">Name, phone, invitation ID, or guest code</p>
                </div>
                <div class="px-4 pb-3">
                    <input type="search" x-model="searchQuery" @input="onSearch()"
                           placeholder="Search: Ayo"
                           autocomplete="off"
                           class="w-full px-3 py-2.5 border rounded-lg text-sm">
                </div>
                <ul x-show="searchQuery.trim().length" x-cloak class="border-t divide-y max-h-64 overflow-y-auto">
                    <template x-for="guest in searchResults" :key="guest.uuid">
                        <li>
                            <button type="button" @click="selectGuest(guest)"
                                    class="w-full text-left px-4 py-3 hover:bg-gray-50 dark:hover:bg-neutral-900 active:bg-gray-100">
                                <p class="font-semibold text-gray-900 break-words" x-text="guest.full_name"></p>
                                <p class="text-xs mt-0.5">
                                    <span class="font-medium" x-text="guestLabel(guest)"></span>
                                    <span class="text-gray-400 dark:text-gray-500"> — </span>
                                    <span :class="guestStatusClass(guest)" x-text="guestStatusLabel(guest)"></span>
                                </p>
                                <p class="text-[11px] text-gray-400 font-mono mt-0.5" x-text="guest.guest_code"></p>
                            </button>
                        </li>
                    </template>
                    <li x-show="searchResults.length === 0" class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">No matching guests</li>
                </ul>
            </div>
        </div>

        {{-- Result modal --}}
        <div x-show="result" x-cloak
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center p-4 backdrop-blur-sm"
             :class="{
                'bg-green-600/95': result?.color === 'green',
                'bg-orange-500/95': result?.color === 'orange',
                'bg-red-600/95': result?.color === 'red',
             }"
             @keydown.escape.window="nextScan()"
             @click.self="nextScan()">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
                <div class="p-6 text-center"
                     :class="{
                        'bg-green-50 text-green-700': result?.color === 'green',
                        'bg-orange-50 text-orange-700': result?.color === 'orange',
                        'bg-red-50 text-red-700': result?.color === 'red',
                     }">
                    <template x-if="result?.color === 'green'">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-20 w-20 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </template>
                    <template x-if="result?.color === 'orange'">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-20 w-20 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M4.93 19h14.14a2 2 0 001.75-2.98l-7.07-12.02a2 2 0 00-3.5 0L3.18 16.02A2 2 0 004.93 19z"/>
                        </svg>
                    </template>
                    <template x-if="result?.color === 'red'">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-20 w-20 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </template>
                    <p class="text-xl font-bold mt-3" x-text="result?.message"></p>
                    <template x-if="result?.guest && result.guest.party_size > 1">
                        <p class="text-sm mt-1 font-medium">
                            <span x-text="result.guest.arrived_count + ' of ' + result.guest.party_size + ' checked in'"></span>
                        </p>
                    </template>
                </div>

                <template x-if="result?.guest">
                    <div class="p-6 text-center space-y-2">
                        <p class="text-2xl font-bold text-gray-900 dark:text-white break-words" x-text="result.guest.name"></p>
                        <p class="text-xs text-gray-400 font-mono" x-text="result.guest.guest_code"></p>
                        <div class="flex justify-center gap-2 flex-wrap mt-2">
                            <template x-if="result.guest.category">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-700 dark:text-gray-300"
                                      x-text="result.guest.category"></span>
                            </template>
                            <template x-if="result.guest.vip_category">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-800"
                                      x-text="result.guest.vip_category"></span>
                            </template>
                        </div>
                        <template x-if="result.checked_in_at">
                            <p class="text-xs text-gray-500 dark:text-gray-400 pt-2">
                                Checked in <span x-text="formatTime(result.checked_in_at)"></span>
                            </p>
                        </template>
                    </div>
                </template>

                <div class="p-4 bg-gray-50 dark:bg-neutral-900 border-t">
                    <button @click="nextScan()"
                            class="w-full py-4 rounded-xl text-lg font-semibold shadow-sm active:scale-95 transition bg-gray-200 text-gray-800 hover:bg-gray-300">
                        Next Scan
                    </button>
                    <p class="text-center text-[11px] text-gray-400 mt-2">Tap outside or press Esc to continue</p>
                </div>
            </div>
        </div>

        {{-- Double invitation prompt --}}
        <div x-show="promptGuest" x-cloak
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-blue-600/95 backdrop-blur-sm"
             @keydown.escape.window="cancelPrompt()"
             @click.self="cancelPrompt()">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
                <div class="p-6 text-center bg-blue-50 text-blue-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-4-4h-1M9 20H4v-2a4 4 0 014-4h1m4-4a4 4 0 100-8 4 4 0 000 8zm-6 4a3 3 0 100-6 3 3 0 000 6zm12 0a3 3 0 100-6 3 3 0 000 6z"/>
                    </svg>
                    <p class="text-lg font-bold mt-3" x-text="promptGuest?.vip_category === 'Family' || (promptGuest?.party_size || 0) > 2 ? 'Family card' : 'Double invitation'"></p>
                    <p class="text-sm mt-1" x-text="promptGuest?.arrived_count > 0
                            ? (promptGuest.arrived_count + ' of ' + promptGuest.party_size + ' already checked in')
                            : 'How many guests arrived?'"></p>
                </div>
                <div class="p-6 text-center">
                    <p class="text-2xl font-bold text-gray-900 dark:text-white break-words" x-text="promptGuest?.name || promptGuest?.full_name"></p>
                    <p class="text-xs text-gray-400 font-mono mt-1" x-text="promptGuest?.guest_code"></p>
                    <div class="flex justify-center gap-2 flex-wrap mt-2">
                        <template x-if="promptGuest?.category">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-700 dark:text-gray-300"
                                  x-text="promptGuest.category"></span>
                        </template>
                        <template x-if="promptGuest?.vip_category">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-800"
                                  x-text="promptGuest.vip_category"></span>
                        </template>
                    </div>
                </div>
                <div class="p-4 bg-gray-50 dark:bg-neutral-900 border-t grid gap-2"
                     :class="promptRemaining >= 2 ? 'grid-cols-2' : 'grid-cols-1'">
                    <template x-if="promptRemaining >= 1">
                        <button type="button" @click="choosePromptArrival(1)" :disabled="processing"
                                class="py-4 rounded-xl text-base font-semibold bg-brand-600 text-white active:scale-95 transition disabled:opacity-50">
                            <span x-text="promptGuest?.arrived_count > 0 ? '1 more arrived' : '1 arrived'"></span>
                        </button>
                    </template>
                    <template x-if="promptRemaining >= 2">
                        <button type="button" @click="choosePromptArrival(promptRemaining)" :disabled="processing"
                                class="py-4 rounded-xl text-base font-semibold bg-green-600 text-white active:scale-95 transition disabled:opacity-50">
                            <span x-text="promptGuest?.arrived_count > 0 ? ('All remaining (' + promptRemaining + ')') : ((promptGuest?.vip_category === 'Family' || (promptGuest?.party_size || 0) > 2) ? ('All ' + promptRemaining + ' arrived') : ('Both arrived (' + promptRemaining + ')'))"></span>
                        </button>
                    </template>
                    <button type="button" @click="cancelPrompt()"
                            class="col-span-full py-3 rounded-xl text-sm font-semibold bg-gray-200 text-gray-800">
                        Not yet
                    </button>
                </div>
            </div>
        </div>

        {{-- Confirm guest from search --}}
        <div x-show="confirmGuest" x-cloak
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/70 backdrop-blur-sm"
             @keydown.escape.window="cancelConfirm()"
             @click.self="cancelConfirm()">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
                <div class="p-6 text-center">
                    <p class="text-xs uppercase tracking-wide text-gray-400 font-medium">Check in this guest?</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white break-words mt-2" x-text="confirmGuest?.full_name"></p>
                    <p class="text-xs text-gray-400 font-mono mt-1" x-text="confirmGuest?.guest_code"></p>
                    <p class="text-sm mt-3">
                        <span class="font-medium" x-text="confirmGuest ? guestLabel(confirmGuest) : ''"></span>
                        <span class="text-gray-400 dark:text-gray-500"> — </span>
                        <span :class="confirmGuest ? guestStatusClass(confirmGuest) : ''"
                              x-text="confirmGuest ? guestStatusLabel(confirmGuest) : ''"></span>
                    </p>
                </div>
                <div class="p-4 bg-gray-50 dark:bg-neutral-900 border-t grid grid-cols-2 gap-2">
                    <button type="button" @click="cancelConfirm()"
                            class="py-3 rounded-xl text-sm font-semibold bg-gray-200 text-gray-800">
                        Cancel
                    </button>
                    <button type="button" @click="confirmCheckIn()" :disabled="processing"
                            class="py-3 rounded-xl text-sm font-semibold bg-brand-600 text-white disabled:opacity-50">
                        Check In
                    </button>
                </div>
            </div>
        </div>
    </div>

    <style>
        [x-cloak] { display: none !important; }

        .scanner-frame {
            position: relative;
            width: 100%;
            aspect-ratio: 1 / 1;
            background: #111;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }

        #qr-reader {
            width: 100% !important;
            height: 100% !important;
            border: none !important;
            padding: 0 !important;
            background: #000;
        }

        #qr-reader video {
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
            display: block;
        }

        #qr-reader__dashboard,
        #qr-reader__header_message,
        #qr-reader__scan_region img,
        #qr-reader__scan_region > div:not(:has(video)),
        #qr-reader__camera_selection,
        #qr-reader__filescan_input,
        #qr-reader__dashboard_section_csr,
        #qr-reader__dashboard_section_fsr,
        #qr-reader__status_span,
        #qr-reader__scan_region_label {
            display: none !important;
        }

        #qr-reader__scan_region {
            background: transparent !important;
            padding: 0 !important;
            min-height: 0 !important;
            position: absolute !important;
            inset: 0 !important;
        }

        .scanner-overlay {
            position: absolute; inset: 0; pointer-events: none;
            display: flex; align-items: center; justify-content: center;
        }
        .scan-guide {
            position: relative; width: 65%; aspect-ratio: 1 / 1;
            border-radius: 1rem;
            box-shadow: 0 0 0 9999px rgba(0,0,0,0.35);
        }
        .scan-guide .corner {
            position: absolute; width: 28px; height: 28px;
            border-color: #ffffff; border-style: solid; border-width: 0;
        }
        .scan-guide .corner.tl { top: -3px; left: -3px; border-top-width: 4px; border-left-width: 4px; border-top-left-radius: 12px; }
        .scan-guide .corner.tr { top: -3px; right: -3px; border-top-width: 4px; border-right-width: 4px; border-top-right-radius: 12px; }
        .scan-guide .corner.bl { bottom: -3px; left: -3px; border-bottom-width: 4px; border-left-width: 4px; border-bottom-left-radius: 12px; }
        .scan-guide .corner.br { bottom: -3px; right: -3px; border-bottom-width: 4px; border-right-width: 4px; border-bottom-right-radius: 12px; }
        .scan-hint {
            position: absolute; bottom: 0.9rem; left: 0; right: 0;
            text-align: center; color: #fff; font-size: 0.8rem; font-weight: 500;
            text-shadow: 0 1px 3px rgba(0,0,0,0.7);
        }
        .scanner-processing {
            position: absolute; inset: 0; background: rgba(0,0,0,0.35);
            display: flex; align-items: center; justify-content: center; z-index: 5;
        }
        .scanner-tap-start {
            position: absolute; inset: 0;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            gap: 0.75rem; padding: 1.25rem;
            background: linear-gradient(180deg, rgba(17,24,39,0.9), rgba(17,24,39,1));
            z-index: 4; text-align: center;
        }
        .tap-start-btn {
            display: inline-flex; flex-direction: column; align-items: center; justify-content: center;
            padding: 1rem 1.75rem; background: #fff; color: #111827;
            font-weight: 600; font-size: 1rem; border-radius: 1rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.25); cursor: pointer;
            transition: transform 0.1s;
        }
        .tap-start-btn:active { transform: scale(0.96); }
        .tap-start-error { color: #fecaca; font-size: 0.85rem; max-width: 22rem; line-height: 1.35; }
        .tap-start-hint { color: rgba(255,255,255,0.75); font-size: 0.8rem; }
        .spinner {
            width: 44px; height: 44px;
            border: 4px solid rgba(255,255,255,0.3);
            border-top-color: #fff; border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>

    <script src="{{ asset('js/scanner-offline.js') }}"></script>
    <script>
    // Load html5-qrcode with 3 sources for resilience: local first (works offline
    // once cached by SW), then two CDNs. Alpine.js is already inlined in <head>.
    window.html5QrcodeReady = (function () {
        var sources = [
            @json(asset('scanner-libs/html5-qrcode.min.js')),
            'https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js',
            'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js'
        ];
        function inject(src) {
            return new Promise(function (resolve, reject) {
                var script = document.createElement('script');
                script.src = src;
                script.onload = function () { resolve(src); };
                script.onerror = function () { reject(new Error('Failed to load ' + src)); };
                document.head.appendChild(script);
            });
        }
        return sources.reduce(function (chain, src) {
            return chain.catch(function () { return inject(src); });
        }, Promise.reject());
    })();
    </script>
    <script>
    function scannerApp() {
        return {
            result: null,
            manualToken: '',
            stats: @json($stats),
            scanner: null,
            scanning: false,
            starting: false,
            processing: false,
            cameraError: '',
            lastScanned: '',
            lastScanTime: 0,
            lastFrame: '',
            frameLocked: false,
            misses: 0,
            audioCtx: null,
            statsInterval: null,
            syncInterval: null,
            isIOS: false,
            store: null,
            online: navigator.onLine,
            cachedCount: 0,
            pendingCount: 0,
            searchQuery: '',
            searchResults: [],
            confirmGuest: null,
            promptGuest: null,
            promptContext: null,
            promptRemaining: 0,
            syncing: false,
            rosterLoading: false,
            verifyUrl: @json(\App\Support\EventWorkspace::route('scanner.verify', $event)),
            statsUrl: @json(\App\Support\EventWorkspace::route('scanner.stats', $event)),
            rosterUrl: @json(\App\Support\EventWorkspace::route('scanner.roster', $event)),
            syncUrl: @json(\App\Support\EventWorkspace::route('scanner.sync', $event)),
            eventId: @json($event->id),

            async init() {
                this.isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent)
                    || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

                try {
                    await (window.html5QrcodeReady || Promise.resolve());
                } catch (e) {
                    this.cameraError = 'Could not load the camera library. Check internet and tap to retry.';
                }

                if (typeof Html5Qrcode === 'undefined') {
                    this.cameraError = this.cameraError || 'Camera library missing. Tap to retry.';
                } else {
                    try {
                        this.scanner = new Html5Qrcode('qr-reader', { verbose: false });
                    } catch (e) {
                        this.cameraError = 'Could not start the camera view. Tap to retry.';
                    }
                }

                this.statsInterval = setInterval(() => {
                    if (!document.hidden) this.refreshStats();
                }, 8000);
                this.syncInterval = setInterval(() => {
                    if (document.hidden) return;
                    if (this.pendingCount > 0) this.syncPending();
                    if (navigator.onLine) this.refreshRoster();
                }, 20000);

                window.addEventListener('online', () => {
                    this.online = true;
                    this.syncPending();
                    this.refreshRoster();
                    this.refreshStats();
                });
                window.addEventListener('offline', () => { this.online = false; });
                document.addEventListener('visibilitychange', () => {
                    if (!document.hidden) {
                        this.syncPending();
                        if (navigator.onLine) this.refreshRoster();
                    }
                });

                if ('serviceWorker' in navigator) {
                    navigator.serviceWorker.register(@json(url('/scanner-sw.js')), { scope: '/' }).catch(() => {});
                }

                const unlockAudio = () => {
                    if (!this.audioCtx) {
                        try {
                            this.audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                        } catch (e) {}
                    }
                };
                document.addEventListener('touchstart', unlockAudio, { once: true, passive: true });
                document.addEventListener('click', unlockAudio, { once: true });
                window.addEventListener('beforeunload', () => this.teardown());

                if (this.scanner && !this.isIOS) {
                    this.startScanner(false);
                }

                this.initOfflineStore();
            },

            async initOfflineStore() {
                try {
                    this.store = window.ScannerOffline;
                    await this.store.init(this.eventId);
                    this.cachedCount = this.store.guests.length;
                    this.pendingCount = await this.store.pendingCount();
                } catch (e) {}

                this.refreshRoster();
                this.syncPending();
            },

            async startScanner(fromUserTap) {
                if (this.starting || this.scanning) return;
                this.cameraError = '';

                if (typeof Html5Qrcode === 'undefined') {
                    try { await (window.html5QrcodeReady || Promise.resolve()); } catch (e) {}
                }
                if (typeof Html5Qrcode === 'undefined') {
                    this.cameraError = 'Could not load the camera library. Check internet and tap to retry.';
                    return;
                }
                if (!this.scanner) {
                    try {
                        this.scanner = new Html5Qrcode('qr-reader', { verbose: false });
                    } catch (e) {
                        this.cameraError = 'Could not start the camera view. Tap to retry.';
                        return;
                    }
                }

                this.starting = true;

                const config = {
                    fps: 10,
                    qrbox: (w, h) => {
                        const size = Math.floor(Math.min(w, h) * 0.7);
                        return { width: size, height: size };
                    },
                    aspectRatio: 1.0,
                };

                const attempts = [];
                if (fromUserTap || this.isIOS) {
                    try {
                        const cameras = await Html5Qrcode.getCameras();
                        const rear = this.pickRearCamera(cameras);
                        if (rear) attempts.push(rear);
                    } catch (e) {}
                }
                attempts.push({ facingMode: { exact: 'environment' } });
                attempts.push({ facingMode: 'environment' });
                attempts.push({ facingMode: 'user' });

                let lastError = null;
                for (const source of attempts) {
                    try {
                        await this.scanner.start(
                            source,
                            config,
                            (decoded) => this.onDecoded(decoded),
                            () => this.onScanMiss()
                        );
                        this.scanning = true;
                        this.starting = false;
                        return;
                    } catch (e) { lastError = e; }
                }

                this.starting = false;
                this.scanning = false;
                this.cameraError = this.friendlyCameraError(lastError);
            },

            pickRearCamera(cameras) {
                if (!Array.isArray(cameras) || cameras.length === 0) return null;
                const rear = cameras.find((c) => /back|rear|environment/i.test(c.label || ''));
                if (rear) return rear.id;
                return cameras[cameras.length - 1].id;
            },

            friendlyCameraError(e) {
                const name = (e && (e.name || '')) + '';
                const msg = (e && (e.message || '')) + '';
                if (/NotAllowedError|Permission|Denied/i.test(name + msg)) {
                    return this.isIOS
                        ? 'Camera blocked. In Safari, tap "aA" → Website Settings → Camera → Allow, then reload.'
                        : 'Camera permission denied. Enable it in your browser settings.';
                }
                if (/NotFoundError|no camera|DevicesNotFound/i.test(name + msg)) return 'No camera found on this device.';
                if (/NotReadableError|TrackStartError/i.test(name + msg)) return 'Camera is being used by another app. Close it and try again.';
                if (/OverconstrainedError/i.test(name + msg)) return 'Rear camera unavailable — tap to retry.';
                if (/SecurityError|insecure/i.test(name + msg)) return 'Camera requires HTTPS. Open the page over https:// and reload.';
                return 'Could not start the camera. Tap the button to try again.';
            },

            pauseScanner() {
                try {
                    if (!this.scanner || typeof this.scanner.pause !== 'function') return;
                    const scanning = (window.Html5QrcodeScannerState && window.Html5QrcodeScannerState.SCANNING) || 2;
                    if (this.scanner.getState() === scanning) this.scanner.pause(true);
                } catch (e) {}
            },
            scannerState() {
                try { return this.scanner ? this.scanner.getState() : 0; }
                catch (e) { return 0; }
            },
            resumeScanner() {
                try {
                    if (this.scannerState() === 3) this.scanner.resume();
                    if (this.scannerState() === 2) {
                        this.scanning = true;
                        this.starting = false;
                        return;
                    }
                } catch (e) {}

                this.scanning = false;
                this.starting = false;
                const start = () => this.startScanner(true);
                if (!this.scanner || this.scannerState() <= 1) {
                    start();
                    return;
                }
                Promise.resolve(this.scanner.stop()).catch(() => {}).then(start);
            },

            async teardown() {
                if (this.statsInterval) clearInterval(this.statsInterval);
                if (this.syncInterval) clearInterval(this.syncInterval);
                try {
                    if (this.scanner && this.scanner.getState() === 2) await this.scanner.stop();
                } catch (e) {}
            },

            playBeep(type) {
                try {
                    if (!this.audioCtx) this.audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                    const ctx = this.audioCtx;
                    if (ctx.state === 'suspended') ctx.resume();
                    const now = ctx.currentTime;
                    const tone = (freq, start, dur, wave = 'sine', vol = 0.2) => {
                        const osc = ctx.createOscillator();
                        const g = ctx.createGain();
                        osc.type = wave;
                        osc.frequency.value = freq;
                        g.gain.setValueAtTime(vol, now + start);
                        g.gain.exponentialRampToValueAtTime(0.001, now + start + dur);
                        osc.connect(g).connect(ctx.destination);
                        osc.start(now + start);
                        osc.stop(now + start + dur);
                    };
                    if (type === 'success') { tone(880, 0, 0.12); tone(1320, 0.13, 0.16); }
                    else if (type === 'warning') { tone(660, 0, 0.15, 'square', 0.15); tone(660, 0.2, 0.15, 'square', 0.15); }
                    else { tone(220, 0, 0.35, 'sawtooth', 0.18); }
                } catch (e) {}
            },
            vibrate(pattern) {
                if (navigator.vibrate) { try { navigator.vibrate(pattern); } catch (e) {} }
            },

            csrfHeaders() {
                return {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                };
            },

            statusLabel() {
                if (!this.online && this.cachedCount > 0) return 'Offline — using cached list';
                if (this.rosterLoading && this.cachedCount === 0) return 'Loading guest list…';
                if (this.cachedCount > 0) return 'Cached ' + this.cachedCount + ' guests';
                return 'Guest list not cached';
            },

            guestLabel(guest) {
                if (!guest) return 'Regular';
                return guest.vip_category || guest.category || 'Regular';
            },

            guestStatusLabel(guest) {
                if (!guest) return '';
                const partySize = guest.party_size || 1;
                const arrived = guest.arrived_count || 0;
                if (arrived <= 0) return 'Not Checked In';
                if (arrived >= partySize) return partySize > 1 ? 'Checked In (' + arrived + '/' + partySize + ')' : 'Checked In';
                return 'Partial (' + arrived + '/' + partySize + ')';
            },

            guestStatusClass(guest) {
                if (!guest) return '';
                const partySize = guest.party_size || 1;
                const arrived = guest.arrived_count || 0;
                if (arrived <= 0) return 'text-green-700';
                if (arrived >= partySize) return 'text-orange-600';
                return 'text-amber-600';
            },

            presentGuest(guest) {
                if (!guest) return null;
                const partySize = guest.party_size || 1;
                const arrived = guest.arrived_count || 0;
                return {
                    uuid: guest.uuid,
                    name: guest.full_name || guest.name,
                    guest_code: guest.guest_code,
                    category: guest.category,
                    vip_category: guest.vip_category,
                    party_size: partySize,
                    arrived_count: arrived,
                    remaining: Math.max(0, partySize - arrived),
                    checkin_status: arrived <= 0 ? 'invited' : (arrived >= partySize ? 'arrived' : 'partial'),
                };
            },

            onSearch() {
                if (!this.store) { this.searchResults = []; return; }
                this.searchResults = this.store.search(this.searchQuery);
            },

            selectGuest(guest) {
                this.confirmGuest = guest;
                this.pauseScanner();
            },
            cancelConfirm() {
                this.confirmGuest = null;
                if (!this.result && !this.promptGuest) this.resumeScanner();
            },
            confirmCheckIn() {
                const guest = this.confirmGuest;
                this.confirmGuest = null;
                if (!guest || !guest.guest_code) return;
                this.verify(guest.guest_code, { manual: true });
            },

            onDecoded(token) {
                this.misses = 0;
                if (!token) return;
                if (this.frameLocked && token === this.lastFrame) return;
                this.verify(token);
            },
            onScanMiss() {
                this.misses = (this.misses || 0) + 1;
                if (this.misses >= 10) {
                    this.frameLocked = false;
                    this.misses = 0;
                }
            },
            rememberFrame(token) {
                if (!token) return;
                this.lastFrame = token;
                this.frameLocked = true;
                this.misses = 0;
                this.lastScanned = token;
                this.lastScanTime = Date.now();
            },
            alreadyCheckedInResult(guest) {
                const partySize = guest.party_size || 1;
                return {
                    color: 'green',
                    status: 'already_checked_in',
                    message: partySize > 1
                        ? ('All ' + partySize + ' guests already checked in.')
                        : 'Guest already checked in.',
                    guest: this.presentGuest(guest),
                    checked_in_at: guest.checked_in_at,
                };
            },

            openPrompt(guest, context) {
                const partySize = guest.party_size || 1;
                const arrived = guest.arrived_count || 0;
                this.promptGuest = guest;
                this.promptContext = context || {};
                this.promptRemaining = Math.max(1, partySize - arrived);
                this.pauseScanner();
                this.playBeep('warning');
            },
            cancelPrompt() {
                this.promptGuest = null;
                this.promptContext = null;
                this.promptRemaining = 0;
                if (!this.result && !this.confirmGuest) this.resumeScanner();
            },
            choosePromptArrival(count) {
                const ctx = this.promptContext || {};
                this.promptGuest = null;
                this.promptContext = null;
                this.promptRemaining = 0;
                this.lastScanned = '';
                try {
                    if (this.scannerState() === 3) this.scanner.resume();
                } catch (e) {}
                this.verify(ctx.token || '', { manual: !!ctx.manual, arrived: count });
            },

            adjustLocalStats(delta) {
                if (!delta) return;
                this.stats.totalArrived = Math.max(0, (this.stats.totalArrived || 0) + delta);
                this.stats.totalPending = Math.max(0, (this.stats.totalPending || 0) - delta);
            },

            async fetchWithTimeout(url, options, ms) {
                const controller = new AbortController();
                const timer = setTimeout(() => controller.abort(), ms);
                try {
                    return await fetch(url, Object.assign({}, options, { signal: controller.signal }));
                } finally { clearTimeout(timer); }
            },

            async refreshRoster() {
                this.rosterLoading = true;
                try {
                    const res = await this.fetchWithTimeout(this.rosterUrl, { headers: { 'Accept': 'application/json' } }, 8000);
                    if (!res.ok) throw new Error('roster');
                    const data = await res.json();

                    const pending = this.store ? await this.store.pending() : [];
                    const pendingByUuid = {};
                    pending.forEach((item) => {
                        if (!item.uuid) return;
                        pendingByUuid[item.uuid] = (pendingByUuid[item.uuid] || 0) + (item.arrived_count || 1);
                    });
                    (data.guests || []).forEach((guest) => {
                        const extra = pendingByUuid[guest.uuid];
                        if (extra) {
                            const partySize = guest.party_size || 1;
                            guest.arrived_count = Math.min(partySize, (guest.arrived_count || 0) + extra);
                            guest.remaining = Math.max(0, partySize - guest.arrived_count);
                            guest.checked_in = guest.arrived_count >= partySize;
                            guest.checkin_status = guest.arrived_count >= partySize ? 'arrived'
                                : (guest.arrived_count > 0 ? 'partial' : 'invited');
                        }
                    });

                    if (this.store) {
                        await this.store.replaceGuests(data.guests || [], data.synced_at);
                        this.cachedCount = this.store.guests.length;
                        if (this.searchQuery.trim()) this.onSearch();
                    }
                    this.online = true;
                } catch (e) {
                    if (!navigator.onLine) this.online = false;
                } finally { this.rosterLoading = false; }
            },

            async checkInOffline(token, source, arrivedRequested) {
                if (!this.store) {
                    return { color: 'red', status: 'invalid', message: 'Guest list not cached on this device.', guest: null };
                }
                const guest = this.store.findByPayload(token);
                if (!guest) {
                    return { color: 'red', status: 'invalid', message: 'Invalid or expired invitation.', guest: null };
                }

                const partySize = guest.party_size || 1;
                const arrivedCount = guest.arrived_count || 0;
                const remaining = Math.max(0, partySize - arrivedCount);

                if (remaining <= 0) {
                    return {
                        color: 'green',
                        status: 'already_checked_in',
                        message: partySize > 1 ? 'All ' + partySize + ' guests already checked in.' : 'Guest already checked in.',
                        guest: this.presentGuest(guest),
                        checked_in_at: guest.checked_in_at,
                    };
                }

                if (partySize > 1 && (arrivedRequested === null || arrivedRequested === undefined)) {
                    this.openPrompt(this.presentGuest(guest), { token, manual: source === 'search' });
                    return null;
                }

                const delta = Math.max(1, Math.min(arrivedRequested || partySize, remaining));
                const at = new Date().toISOString();
                await this.store.incrementArrival(guest.uuid, delta, at);
                await this.store.enqueue(this.store.findByUuid(guest.uuid), source, delta);
                this.pendingCount = await this.store.pendingCount();
                this.adjustLocalStats(delta);
                if (this.searchQuery.trim()) this.onSearch();

                const updated = this.store.findByUuid(guest.uuid);
                const newArrived = updated.arrived_count || 0;
                const fullyIn = newArrived >= partySize;
                return {
                    color: 'green',
                    status: fullyIn ? 'valid' : 'partial',
                    message: partySize > 1
                        ? (fullyIn ? 'All ' + partySize + ' guests checked in.' : newArrived + ' of ' + partySize + ' checked in.')
                        : 'Guest checked in.',
                    guest: this.presentGuest(updated),
                    checked_in_at: at,
                    offline: true,
                };
            },

            async syncPending() {
                if (this.syncing || !this.store || !navigator.onLine) return;
                const items = await this.store.pending();
                this.pendingCount = items.length;
                if (!items.length) return;

                this.syncing = true;
                try {
                    const res = await this.fetchWithTimeout(this.syncUrl, {
                        method: 'POST',
                        headers: this.csrfHeaders(),
                        body: JSON.stringify({ check_ins: items, device_id: navigator.userAgent })
                    }, 12000);

                    if (!res.ok) throw new Error('sync');

                    const data = await res.json();
                    const done = [];
                    (data.results || []).forEach((row) => {
                        if (row.client_id && ['valid', 'partial', 'already_checked_in', 'unknown', 'closed'].indexOf(row.status) !== -1) {
                            done.push(row.client_id);
                            if (row.guest && row.guest.uuid) {
                                this.store.mergeServerGuest(row.guest, row.checked_in_at);
                            }
                        }
                    });
                    await this.store.removePending(done);
                    this.pendingCount = await this.store.pendingCount();
                    this.online = true;
                    if (done.length) this.refreshStats();
                    if (this.searchQuery.trim()) this.onSearch();
                } catch (e) {
                    if (!navigator.onLine) this.online = false;
                } finally { this.syncing = false; }
            },

            async verify(token, options) {
                options = options || {};
                const manual = !!options.manual;
                const arrived = (options.arrived !== undefined && options.arrived !== null) ? Number(options.arrived) : null;
                if (this.processing || this.result || this.promptGuest) return;

                if (arrived === null && this.store) {
                    const cached = this.store.findByPayload(token);
                    if (cached) {
                        const partySize = cached.party_size || 1;
                        const arrivedCount = cached.arrived_count || 0;
                        const remaining = Math.max(0, partySize - arrivedCount);
                        if (remaining <= 0) {
                            this.rememberFrame(token);
                            this.pauseScanner();
                            this.showResult(this.alreadyCheckedInResult(cached));
                            return;
                        }
                        if (partySize > 1) {
                            this.rememberFrame(token);
                            this.openPrompt(this.presentGuest(cached), { token, manual });
                            return;
                        }
                    }
                }

                this.processing = true;
                this.rememberFrame(token);
                this.pauseScanner();

                try {
                    const body = { token, device_id: navigator.userAgent, manual };
                    if (arrived !== null) body.arrived = arrived;

                    const res = await this.fetchWithTimeout(this.verifyUrl, {
                        method: 'POST',
                        headers: this.csrfHeaders(),
                        body: JSON.stringify(body)
                    }, 4000);

                    if (!res.ok) {
                        this.pauseScanner();
                        this.showResult({
                            color: 'red',
                            message: res.status === 429 ? 'Too many scans. Wait a moment.' : 'Verification failed.',
                            guest: null
                        });
                        return;
                    }

                    const data = await res.json();

                    if (data.status === 'prompt') {
                        this.openPrompt(data.guest, { token, manual });
                        return;
                    }

                    if (data.guest && data.guest.uuid && this.store) {
                        await this.store.mergeServerGuest(data.guest, data.checked_in_at);
                    }
                    this.pauseScanner();
                    this.showResult(data);

                    if (data.status === 'valid' || data.status === 'partial') {
                        this.adjustLocalStats(Math.max(1, arrived || 1));
                        this.refreshStats();
                    }
                    if (this.searchQuery.trim()) this.onSearch();
                    this.syncPending();
                } catch (e) {
                    const local = await this.checkInOffline(token, manual ? 'search' : 'scan', arrived);
                    if (local) {
                        this.pauseScanner();
                        this.showResult(local);
                    }
                    this.syncPending();
                } finally { this.processing = false; }
            },

            showResult(data) {
                if (data && (data.status === 'valid' || data.status === 'partial' || data.status === 'already_checked_in')) {
                    data.color = 'green';
                }
                this.result = data;
                if (data.color === 'green') { this.playBeep('success'); this.vibrate(160); }
                else if (data.color === 'orange') { this.playBeep('warning'); this.vibrate([100, 60, 100]); }
                else { this.playBeep('error'); this.vibrate([200, 80, 200]); }
            },

            nextScan() {
                this.result = null;
                this.manualToken = '';
                this.resumeScanner();
            },

            verifyManual() {
                const t = this.manualToken.trim();
                if (!t) return;
                if (t.includes('/') || /^G-/i.test(t)) { this.verify(t); return; }
                this.verify('G-' + t);
            },

            formatTime(ts) {
                try { return new Date(ts).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }); }
                catch (e) { return ts; }
            },

            async refreshStats() {
                try {
                    const res = await this.fetchWithTimeout(this.statsUrl, { headers: { 'Accept': 'application/json' } }, 5000);
                    if (res.ok) { this.stats = await res.json(); this.online = true; }
                } catch (e) {}
            }
        };
    }
    </script>
</x-event-workspace-layout>
