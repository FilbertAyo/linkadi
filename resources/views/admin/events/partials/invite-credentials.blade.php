@if(session('invite_credentials'))
    @php($credentials = session('invite_credentials'))
    <div class="mb-6 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900"
         x-data="{ copied: false }">
        <div class="flex items-start justify-between gap-4">
            <div class="space-y-2 flex-1">
                <p class="font-semibold">Temporary sign-in credentials</p>
                <p>{{ $credentials['note'] ?? 'Share these with the user manually if they do not receive the email.' }}</p>
                <dl class="mt-2 font-mono text-xs bg-white/70 border border-amber-200 rounded p-3">
                    <div class="flex gap-2"><dt class="w-20 text-amber-700">Email:</dt><dd>{{ $credentials['email'] }}</dd></div>
                    <div class="flex gap-2"><dt class="w-20 text-amber-700">Password:</dt><dd>{{ $credentials['password'] }}</dd></div>
                </dl>
            </div>
            <button type="button"
                    @click="navigator.clipboard.writeText('Email: {{ $credentials['email'] }}\nPassword: {{ $credentials['password'] }}'); copied = true; setTimeout(() => copied = false, 2000)"
                    class="shrink-0 px-3 py-1.5 bg-amber-600 text-white text-xs rounded hover:bg-amber-700">
                <span x-show="!copied">Copy</span>
                <span x-show="copied" x-cloak>Copied</span>
            </button>
        </div>
    </div>
@endif
