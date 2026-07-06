<section id="faq" class="section-muted py-16 md:py-24">
    <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
        <div class="mb-12 text-center">
            <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white md:text-4xl">Frequently asked questions</h2>
            <p class="mt-4 text-lg text-gray-600 dark:text-gray-400">Everything you need to know about NFC smart cards</p>
        </div>

        <div class="faq-list divide-y divide-gray-200 border-y border-gray-200 dark:divide-neutral-800 dark:border-neutral-800">
            @foreach ([
                [
                    'q' => 'How do NFC cards work?',
                    'a' => 'NFC (Near Field Communication) cards store a URL that opens when tapped by an NFC-enabled device. Your Linkadi card contains only your profile URL — no personal data is stored on the card itself. When someone taps it, their device opens your live profile page.',
                ],
                [
                    'q' => 'Can I update my profile after getting my card?',
                    'a' => "Yes! That's one of the main benefits of Linkadi. Your profile lives online and can be updated anytime through your dashboard. Changes are reflected instantly — no need to reprogram your NFC card or print new QR codes.",
                ],
                [
                    'q' => 'What devices can read NFC cards?',
                    'a' => 'Most modern smartphones (iPhone 7 and later, Android devices with NFC) can read NFC cards. For devices without NFC, we also provide QR codes that work with any device with a camera.',
                ],
                [
                    'q' => 'Is my data secure?',
                    'a' => 'Yes. Your NFC card stores only a URL — no personal information. Your profile data is securely stored on our servers, and you have full control over what information is visible.',
                ],
            ] as $faq)
                <details class="group" name="faq">
                    <summary class="flex cursor-pointer items-center justify-between gap-4 rounded-sm py-5 text-left font-medium text-gray-900 transition-colors hover:text-gray-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 dark:text-white dark:hover:text-gray-300">
                        <span class="text-base sm:text-lg">{{ $faq['q'] }}</span>
                        <span class="shrink-0 text-gray-500 transition-transform duration-300 group-open:rotate-45 dark:text-gray-400" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" y1="5" x2="12" y2="19" /><line x1="5" y1="12" x2="19" y2="12" />
                            </svg>
                        </span>
                    </summary>
                    <div class="faq-body">
                        <p class="pb-5 text-sm leading-relaxed text-gray-600 dark:text-gray-400 sm:text-base">{{ $faq['a'] }}</p>
                    </div>
                </details>
            @endforeach
        </div>
    </div>
</section>
