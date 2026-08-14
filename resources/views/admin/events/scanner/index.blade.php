<x-admin-layout>
    <div class="pt-4" x-data="scannerApp()" x-init="init()">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'scanner'])

        {{-- Compact stats bar (no payment info — everyone on guest list is confirmed) --}}
        <div class="grid grid-cols-3 gap-2 mb-4 max-w-lg mx-auto">
            <div class="bg-white p-3 rounded-lg shadow border text-center">
                <p class="text-[11px] text-gray-500 uppercase tracking-wide">Arrived</p>
                <p class="text-2xl font-bold text-green-600" x-text="stats.totalArrived">{{ $stats['totalArrived'] }}</p>
            </div>
            <div class="bg-white p-3 rounded-lg shadow border text-center">
                <p class="text-[11px] text-gray-500 uppercase tracking-wide">Pending</p>
                <p class="text-2xl font-bold text-gray-700" x-text="stats.totalPending">{{ $stats['totalPending'] }}</p>
            </div>
            <div class="bg-white p-3 rounded-lg shadow border text-center">
                <p class="text-[11px] text-gray-500 uppercase tracking-wide">Invited</p>
                <p class="text-2xl font-bold text-gray-900" x-text="stats.totalInvited">{{ $stats['totalInvited'] }}</p>
            </div>
        </div>

        <div class="max-w-lg mx-auto">
            {{-- Scanner viewport --}}
            <div class="scanner-frame">
                <div id="qr-reader"></div>

                {{-- Aiming overlay (drawn over the video) --}}
                <div class="scanner-overlay" x-show="!result">
                    <div class="scan-guide">
                        <span class="corner tl"></span>
                        <span class="corner tr"></span>
                        <span class="corner bl"></span>
                        <span class="corner br"></span>
                    </div>
                    <p class="scan-hint" x-show="scanning">Point camera at guest QR</p>
                    <p class="scan-hint scan-error" x-show="!scanning && cameraError" x-text="cameraError"></p>
                </div>

                {{-- Small processing spinner --}}
                <div x-show="processing" x-cloak class="scanner-processing">
                    <div class="spinner"></div>
                </div>
            </div>

            {{-- Manual entry (collapsed by default so it doesn't clutter phone view) --}}
            <details class="bg-white rounded-lg border mt-4">
                <summary class="px-4 py-3 text-sm font-medium text-gray-700 cursor-pointer select-none">
                    Can't scan? Enter code manually
                </summary>
                <div class="px-4 pb-4">
                    <div class="flex gap-2">
                        <input type="text" x-model="manualToken" @keydown.enter.prevent="verifyManual()"
                               placeholder="Paste short link or code"
                               class="flex-1 px-4 py-2 border rounded-lg text-sm">
                        <button @click="verifyManual()" :disabled="processing"
                                class="px-4 py-2 bg-brand-600 text-white rounded-lg text-sm disabled:opacity-50">
                            Verify
                        </button>
                    </div>
                </div>
            </details>
        </div>

        {{-- Full-screen result modal — appears instantly on top of camera --}}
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
                {{-- Icon + status message --}}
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
                </div>

                {{-- Guest details (no payment status — they're on the list) --}}
                <template x-if="result?.guest">
                    <div class="p-6 text-center space-y-2">
                        <p class="text-2xl font-bold text-gray-900 break-words" x-text="result.guest.name"></p>
                        <p class="text-xs text-gray-400 font-mono" x-text="result.guest.guest_code"></p>
                        <div class="flex justify-center gap-2 flex-wrap mt-2">
                            <template x-if="result.guest.category">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-700"
                                      x-text="result.guest.category"></span>
                            </template>
                            <template x-if="result.guest.vip_category">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-800"
                                      x-text="result.guest.vip_category"></span>
                            </template>
                        </div>
                        <template x-if="result.checked_in_at">
                            <p class="text-xs text-gray-500 pt-2">
                                Checked in <span x-text="formatTime(result.checked_in_at)"></span>
                            </p>
                        </template>
                    </div>
                </template>

                {{-- Big Next Scan button --}}
                <div class="p-4 bg-gray-50 border-t">
                    <button @click="nextScan()"
                            class="w-full py-4 rounded-xl text-white text-lg font-semibold shadow active:scale-95 transition"
                            :class="{
                                'bg-green-600 hover:bg-green-700': result?.color === 'green',
                                'bg-orange-500 hover:bg-orange-600': result?.color === 'orange',
                                'bg-red-600 hover:bg-red-700': result?.color === 'red',
                            }">
                        Next Scan
                    </button>
                    <p class="text-center text-[11px] text-gray-400 mt-2">Tap outside or press Esc to continue</p>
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

        /* Suppress every duplicate element html5-qrcode injects so we only see one clean feed */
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
            position: absolute;
            inset: 0;
            pointer-events: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .scan-guide {
            position: relative;
            width: 65%;
            aspect-ratio: 1 / 1;
            border-radius: 1rem;
            box-shadow: 0 0 0 9999px rgba(0,0,0,0.35);
        }

        .scan-guide .corner {
            position: absolute;
            width: 28px;
            height: 28px;
            border-color: #ffffff;
            border-style: solid;
            border-width: 0;
        }
        .scan-guide .corner.tl { top: -3px; left: -3px; border-top-width: 4px; border-left-width: 4px; border-top-left-radius: 12px; }
        .scan-guide .corner.tr { top: -3px; right: -3px; border-top-width: 4px; border-right-width: 4px; border-top-right-radius: 12px; }
        .scan-guide .corner.bl { bottom: -3px; left: -3px; border-bottom-width: 4px; border-left-width: 4px; border-bottom-left-radius: 12px; }
        .scan-guide .corner.br { bottom: -3px; right: -3px; border-bottom-width: 4px; border-right-width: 4px; border-bottom-right-radius: 12px; }

        .scan-hint {
            position: absolute;
            bottom: 0.9rem;
            left: 0;
            right: 0;
            text-align: center;
            color: #fff;
            font-size: 0.8rem;
            font-weight: 500;
            text-shadow: 0 1px 3px rgba(0,0,0,0.7);
        }
        .scan-hint.scan-error { color: #fecaca; }

        .scanner-processing {
            position: absolute;
            inset: 0;
            background: rgba(0,0,0,0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 5;
        }
        .spinner {
            width: 44px;
            height: 44px;
            border: 4px solid rgba(255,255,255,0.3);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>

    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script>
    function scannerApp() {
        return {
            result: null,
            manualToken: '',
            stats: @json($stats),
            scanner: null,
            scanning: false,
            processing: false,
            cameraError: '',
            lastScanned: '',
            lastScanTime: 0,
            audioCtx: null,
            statsInterval: null,

            init() {
                this.scanner = new Html5Qrcode('qr-reader', { verbose: false });
                this.startScanner();
                this.statsInterval = setInterval(() => this.refreshStats(), 5000);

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
            },

            async startScanner() {
                this.cameraError = '';
                try {
                    await this.scanner.start(
                        { facingMode: { ideal: 'environment' } },
                        {
                            fps: 10,
                            qrbox: (w, h) => {
                                const size = Math.floor(Math.min(w, h) * 0.7);
                                return { width: size, height: size };
                            },
                            aspectRatio: 1.0,
                            videoConstraints: {
                                facingMode: { ideal: 'environment' },
                                width: { ideal: 1280 },
                                height: { ideal: 720 },
                            },
                        },
                        (decoded) => this.verify(decoded),
                        () => {}
                    );
                    this.scanning = true;
                } catch (e) {
                    console.warn('Camera not available', e);
                    this.scanning = false;
                    this.cameraError = 'Camera unavailable — use manual entry below';
                }
            },

            pauseScanner() {
                try {
                    if (this.scanner && this.scanner.getState() === 2) {
                        this.scanner.pause(true);
                    }
                } catch (e) {}
            },

            resumeScanner() {
                try {
                    if (this.scanner && this.scanner.getState() === 3) {
                        this.scanner.resume();
                    } else if (this.scanner && this.scanner.getState() !== 2) {
                        this.startScanner();
                    }
                } catch (e) {
                    this.startScanner();
                }
            },

            async teardown() {
                if (this.statsInterval) clearInterval(this.statsInterval);
                try {
                    if (this.scanner && this.scanner.getState() === 2) {
                        await this.scanner.stop();
                    }
                } catch (e) {}
            },

            playBeep(type) {
                try {
                    if (!this.audioCtx) {
                        this.audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                    }
                    const ctx = this.audioCtx;
                    if (ctx.state === 'suspended') ctx.resume();
                    const now = ctx.currentTime;

                    const playTone = (freq, start, duration, wave = 'sine', vol = 0.2) => {
                        const osc = ctx.createOscillator();
                        const g = ctx.createGain();
                        osc.type = wave;
                        osc.frequency.value = freq;
                        g.gain.setValueAtTime(vol, now + start);
                        g.gain.exponentialRampToValueAtTime(0.001, now + start + duration);
                        osc.connect(g).connect(ctx.destination);
                        osc.start(now + start);
                        osc.stop(now + start + duration);
                    };

                    if (type === 'success') {
                        playTone(880, 0, 0.12);
                        playTone(1320, 0.13, 0.16);
                    } else if (type === 'warning') {
                        playTone(660, 0, 0.15, 'square', 0.15);
                        playTone(660, 0.2, 0.15, 'square', 0.15);
                    } else {
                        playTone(220, 0, 0.35, 'sawtooth', 0.18);
                    }
                } catch (e) {}
            },

            vibrate(pattern) {
                if (navigator.vibrate) {
                    try { navigator.vibrate(pattern); } catch (e) {}
                }
            },

            async verify(token) {
                const now = Date.now();
                if (this.processing || this.result) return;
                if (token === this.lastScanned && now - this.lastScanTime < 3000) return;

                this.processing = true;
                this.lastScanned = token;
                this.lastScanTime = now;
                this.pauseScanner();

                try {
                    const res = await fetch('{{ route('admin.events.scanner.verify', $event) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ token, device_id: navigator.userAgent })
                    });

                    if (!res.ok) {
                        this.showResult({
                            color: 'red',
                            message: res.status === 429 ? 'Too many scans. Wait a moment.' : 'Verification failed.',
                            guest: null
                        });
                        return;
                    }

                    const data = await res.json();
                    this.showResult(data);
                    if (data.status === 'valid') this.refreshStats();
                } catch (e) {
                    this.showResult({ color: 'red', message: 'Network error. Try again.', guest: null });
                } finally {
                    this.processing = false;
                }
            },

            showResult(data) {
                this.result = data;

                if (data.color === 'green') {
                    this.playBeep('success');
                    this.vibrate(160);
                } else if (data.color === 'orange') {
                    this.playBeep('warning');
                    this.vibrate([100, 60, 100]);
                } else {
                    this.playBeep('error');
                    this.vibrate([200, 80, 200]);
                }
            },

            nextScan() {
                this.result = null;
                this.manualToken = '';
                this.lastScanned = '';
                this.resumeScanner();
            },

            verifyManual() {
                const t = this.manualToken.trim();
                if (t) this.verify(t);
            },

            formatTime(ts) {
                try {
                    return new Date(ts).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                } catch (e) {
                    return ts;
                }
            },

            async refreshStats() {
                try {
                    const res = await fetch('{{ route('admin.events.scanner.stats', $event) }}');
                    if (res.ok) this.stats = await res.json();
                } catch (e) {}
            }
        };
    }
    </script>
</x-admin-layout>
