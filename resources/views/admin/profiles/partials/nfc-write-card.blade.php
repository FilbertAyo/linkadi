@props(['profileUrl'])

<div class="landing-card p-6 mb-6" x-data="nfcWriteCard()" data-profile-url="{{ $profileUrl }}">
    <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-2">Write to NFC Card</h2>
    <p class="text-sm text-gray-600 dark:text-gray-400 mb-3">Write this profile URL to an empty NFC card. When the card is tapped, it will open this profile.</p>
    <div class="flex flex-wrap items-center gap-3 mb-4">
        <code class="text-xs bg-gray-100 text-gray-800 px-2 py-1.5 rounded break-all">{{ $profileUrl }}</code>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <button
            type="button"
            @click="writeNfc()"
            :disabled="!supported || writing"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed bg-indigo-600 text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
        >
            <svg x-show="!writing" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
            </svg>
            <svg x-show="writing" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span x-text="writing ? 'Hold phone to NFC card...' : (supported ? 'Write URL to NFC card' : 'NFC not supported')"></span>
        </button>
    </div>
    <p id="nfc-status" class="mt-3 text-sm" x-show="statusMessage" x-text="statusMessage" :class="statusSuccess ? 'text-green-600' : 'text-red-600'"></p>
    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Works on Chrome for Android (HTTPS or localhost). Hold your phone back to the NFC card when prompted.</p>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('nfcWriteCard', () => ({
        get profileUrl() {
            return this.$el?.dataset?.profileUrl || '';
        },
        supported: typeof NDEFReader !== 'undefined',
        writing: false,
        statusMessage: '',
        statusSuccess: false,

        async writeNfc() {
            if (!this.supported) {
                this.statusMessage = 'Web NFC is not supported in this browser. Use Chrome on Android with HTTPS or localhost.';
                this.statusSuccess = false;
                return;
            }
            this.writing = true;
            this.statusMessage = '';
            try {
                const ndef = new NDEFReader();
                await ndef.write({
                    records: [{ recordType: 'url', data: this.profileUrl }]
                });
                this.statusMessage = 'URL written to NFC card successfully.';
                this.statusSuccess = true;
            } catch (err) {
                if (err.name === 'NotAllowedError') {
                    this.statusMessage = 'Permission denied or cancelled.';
                } else if (err.name === 'NotSupportedError') {
                    this.statusMessage = 'NFC is not supported on this device.';
                } else {
                    this.statusMessage = err.message || 'Failed to write to NFC card. Hold the card closer and try again.';
                }
                this.statusSuccess = false;
            } finally {
                this.writing = false;
            }
        }
    }));
});
</script>
