<section id="features" class="bg-gray-50/50 py-16 dark:bg-neutral-900/50 md:py-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid items-center gap-12 lg:grid-cols-2 lg:gap-16">
            <div class="space-y-6">
                <div class="inline-block rounded-full bg-brand-600/10 px-3 py-1 text-sm font-medium text-brand-600">
                    NFC Features
                </div>
                <h2 class="text-3xl font-bold leading-tight text-gray-900 dark:text-white md:text-5xl">
                    Everything you need in one card
                </h2>
                <p class="leading-relaxed text-gray-600 dark:text-gray-400">
                    Linkadi NFC smart cards give you a modern way to share your digital identity. Tap to share your full profile instantly — contact details, social links, and more — without exchanging paper cards.
                </p>
                <p class="leading-relaxed text-gray-600 dark:text-gray-400">
                    Your profile lives online and updates in real-time. Change your information anytime without reprogramming your card. Every card also includes a QR code for universal access on any device.
                </p>
            </div>

            <div class="space-y-4">
                <div class="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-gray-200 bg-gray-200 shadow-lg dark:border-neutral-800 dark:bg-neutral-800">
                    @foreach ([
                        ['icon' => 'tap', 'title' => 'Tap to Share', 'subtitle' => 'Instant profile sharing'],
                        ['icon' => 'qr', 'title' => 'QR Code', 'subtitle' => 'Universal access'],
                        ['icon' => 'update', 'title' => 'Live Updates', 'subtitle' => 'Always current'],
                        ['icon' => 'privacy', 'title' => 'Privacy Control', 'subtitle' => 'You choose what to show'],
                        ['icon' => 'device', 'title' => 'Works Everywhere', 'subtitle' => 'iPhone & Android'],
                        ['icon' => 'design', 'title' => 'Pro Design', 'subtitle' => 'Premium NFC cards'],
                    ] as $feature)
                        <div class="group relative overflow-hidden bg-white px-6 py-6 transition-colors hover:bg-gray-50 dark:bg-neutral-950 dark:hover:bg-neutral-900">
                            <div class="mb-3 flex h-8 w-8 items-center justify-center rounded-lg bg-brand-100 dark:bg-brand-900/40">
                                @if ($feature['icon'] === 'tap')
                                    <svg class="h-5 w-5 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                                @elseif ($feature['icon'] === 'qr')
                                    <svg class="h-5 w-5 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" /></svg>
                                @elseif ($feature['icon'] === 'update')
                                    <svg class="h-5 w-5 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                                @elseif ($feature['icon'] === 'privacy')
                                    <svg class="h-5 w-5 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                @elseif ($feature['icon'] === 'device')
                                    <svg class="h-5 w-5 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                                @else
                                    <svg class="h-5 w-5 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" /></svg>
                                @endif
                            </div>
                            <h3 class="mb-1 text-xl font-semibold text-gray-900 transition-colors group-hover:text-brand-600 dark:text-white">{{ $feature['title'] }}</h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400">{{ $feature['subtitle'] }}</p>
                        </div>
                    @endforeach
                </div>
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Plus: vCard download, social links, portfolio showcase, and more.
                </p>
            </div>
        </div>
    </div>
</section>
