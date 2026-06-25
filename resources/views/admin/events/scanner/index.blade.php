<x-admin-layout>
    <div class="pt-6" x-data="scannerApp()" x-init="init()">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'scanner'])

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white p-4 rounded-lg shadow border text-center">
                <p class="text-sm text-gray-500">Invited</p>
                <p class="text-2xl font-bold" x-text="stats.totalInvited">{{ $stats['totalInvited'] }}</p>
            </div>
            <div class="bg-white p-4 rounded-lg shadow border text-center">
                <p class="text-sm text-gray-500">Confirmed</p>
                <p class="text-2xl font-bold text-blue-600" x-text="stats.totalConfirmed">{{ $stats['totalConfirmed'] }}</p>
            </div>
            <div class="bg-white p-4 rounded-lg shadow border text-center">
                <p class="text-sm text-gray-500">Arrived</p>
                <p class="text-2xl font-bold text-green-600" x-text="stats.totalArrived">{{ $stats['totalArrived'] }}</p>
            </div>
            <div class="bg-white p-4 rounded-lg shadow border text-center">
                <p class="text-sm text-gray-500">Pending</p>
                <p class="text-2xl font-bold text-gray-600" x-text="stats.totalPending">{{ $stats['totalPending'] }}</p>
            </div>
        </div>

        <div class="max-w-lg mx-auto">
            <div id="qr-reader" class="rounded-lg overflow-hidden border-2 border-gray-300 mb-4"></div>

            <div x-show="result" x-cloak class="rounded-xl p-6 text-center text-white mb-4"
                 :class="{
                    'bg-green-600': result?.color === 'green',
                    'bg-orange-500': result?.color === 'orange',
                    'bg-red-600': result?.color === 'red'
                 }">
                <p class="text-xl font-bold mb-2" x-text="result?.message"></p>
                <template x-if="result?.guest">
                    <div class="text-left bg-white/20 rounded-lg p-4 mt-4 space-y-1 text-sm">
                        <p><strong>Name:</strong> <span x-text="result.guest.name"></span></p>
                        <p><strong>Code:</strong> <span x-text="result.guest.guest_code"></span></p>
                        <p><strong>Amount:</strong> TZS <span x-text="Number(result.guest.amount).toLocaleString()"></span></p>
                        <p><strong>Payment:</strong> <span x-text="result.guest.payment_status"></span></p>
                        <p x-show="result.checked_in_at"><strong>Checked in:</strong> <span x-text="result.checked_in_at"></span></p>
                    </div>
                </template>
            </div>

            <div class="bg-white rounded-lg border p-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Manual Token Entry</label>
                <div class="flex gap-2">
                    <input type="text" x-model="manualToken" placeholder="Paste QR URL or token" class="flex-1 px-4 py-2 border rounded-lg text-sm">
                    <button @click="verifyManual()" class="px-4 py-2 bg-brand-600 text-white rounded-lg text-sm">Verify</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script>
    function scannerApp() {
        return {
            result: null,
            manualToken: '',
            stats: @json($stats),
            scanner: null,
            init() {
                this.scanner = new Html5Qrcode('qr-reader');
                this.scanner.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 250, height: 250 } },
                    (decoded) => this.verify(decoded),
                    () => {}
                ).catch(() => console.warn('Camera not available'));
                setInterval(() => this.refreshStats(), 5000);
            },
            async verify(token) {
                const res = await fetch('{{ route('admin.events.scanner.verify', $event) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ token, device_id: navigator.userAgent })
                });
                this.result = await res.json();
                if (this.result.status === 'valid') this.refreshStats();
            },
            verifyManual() {
                if (this.manualToken) this.verify(this.manualToken);
            },
            async refreshStats() {
                const res = await fetch('{{ route('admin.events.scanner.stats', $event) }}');
                this.stats = await res.json();
            }
        };
    }
    </script>
</x-admin-layout>
