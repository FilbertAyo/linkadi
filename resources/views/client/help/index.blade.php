<x-client-layout>
    <div class="space-y-8">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 sm:text-3xl">Help &amp; Guide</h2>
            <p class="mt-1 text-sm text-gray-500">Everything you need to know, step by step — from sign-up to receiving your NFC card.</p>
        </div>

        <nav class="bg-white border border-gray-200 rounded-lg p-4 shadow-sm" aria-label="Guide sections">
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-3">Jump to a step</p>
            <div class="flex flex-wrap gap-2">
                @foreach ([
                    ['id' => 'step-1', 'label' => '1. Account'],
                    ['id' => 'step-2', 'label' => '2. Profile'],
                    ['id' => 'step-3', 'label' => '3. Package'],
                    ['id' => 'step-4', 'label' => '4. Order'],
                    ['id' => 'step-5', 'label' => '5. Payment'],
                    ['id' => 'step-6', 'label' => '6. Share'],
                    ['id' => 'step-7', 'label' => '7. Delivery'],
                    ['id' => 'step-8', 'label' => '8. Use card'],
                    ['id' => 'step-9', 'label' => '9. Renew'],
                    ['id' => 'statuses', 'label' => 'Statuses'],
                    ['id' => 'faq', 'label' => 'FAQ'],
                ] as $link)
                    <a href="#{{ $link['id'] }}" class="inline-flex items-center px-3 py-1.5 text-sm font-medium text-gray-700 bg-gray-50 border border-gray-200 rounded-lg hover:bg-gray-100 transition-colors">
                        {{ $link['label'] }}
                    </a>
                @endforeach
            </div>
        </nav>

        <div class="space-y-6">
            <section id="step-1" class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm scroll-mt-24">
                <div class="flex items-start gap-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-brand-700 font-bold text-sm">1</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-lg font-semibold text-gray-900">Create your account</h3>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            Sign up with your name, email, and password. Once you register, you are logged in automatically and taken straight to your dashboard — no extra steps needed.
                        </p>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            A starter profile may already be created for you so you can begin right away.
                        </p>
                        <div class="mt-4 p-3 bg-gray-50 border border-gray-200 rounded-lg">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Where to go</p>
                            <a href="{{ route('dashboard') }}" class="mt-1 inline-flex text-sm font-medium text-brand-600 hover:text-brand-700">Go to Overview →</a>
                        </div>
                    </div>
                </div>
            </section>

            <section id="step-2" class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm scroll-mt-24">
                <div class="flex items-start gap-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-brand-700 font-bold text-sm">2</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-lg font-semibold text-gray-900">Build your profile</h3>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            Go to <strong>My Profiles</strong> and create or edit your digital profile. Add your photo, job title, company, bio, phone numbers, emails, and social links.
                        </p>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            Your profile is saved as a <strong>draft</strong> while you work on it. It will not be visible to the public until you order an NFC card package and complete payment.
                        </p>
                        <div class="mt-4 p-3 bg-gray-50 border border-gray-200 rounded-lg">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Where to go</p>
                            <a href="{{ route('profile.builder.index') }}" class="mt-1 inline-flex text-sm font-medium text-brand-600 hover:text-brand-700">My Profiles →</a>
                        </div>
                    </div>
                </div>
            </section>

            <section id="step-3" class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm scroll-mt-24">
                <div class="flex items-start gap-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-brand-700 font-bold text-sm">3</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-lg font-semibold text-gray-900">Pick a package</h3>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            Browse our NFC card packages to find the one that fits you. Each package includes a subscription period for your online profile plus a physical NFC card.
                        </p>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            You can start from <strong>Order NFC Cards</strong> in the sidebar, or pick a package directly from your dashboard overview.
                        </p>
                        <div class="mt-4 p-3 bg-gray-50 border border-gray-200 rounded-lg">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Where to go</p>
                            <a href="{{ route('dashboard.cards.packages') }}" class="mt-1 inline-flex text-sm font-medium text-brand-600 hover:text-brand-700">Order NFC Cards →</a>
                        </div>
                    </div>
                </div>
            </section>

            <section id="step-4" class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm scroll-mt-24">
                <div class="flex items-start gap-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-brand-700 font-bold text-sm">4</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-lg font-semibold text-gray-900">Place your order</h3>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            At checkout, choose which profile(s) to link to your card, how many years of subscription you want, your card colour, and any printing options. Enter your shipping address so we know where to send your card.
                        </p>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            When you submit the order, your profile status changes to <strong>pending payment</strong> and you are taken to the payment page.
                        </p>
                        <div class="mt-4 p-3 bg-gray-50 border border-gray-200 rounded-lg">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Where to go</p>
                            <a href="{{ route('dashboard.cards.packages') }}" class="mt-1 inline-flex text-sm font-medium text-brand-600 hover:text-brand-700">Start checkout →</a>
                        </div>
                    </div>
                </div>
            </section>

            <section id="step-5" class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm scroll-mt-24">
                <div class="flex items-start gap-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-brand-700 font-bold text-sm">5</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-lg font-semibold text-gray-900">Pay for your order</h3>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            Open <strong>My Orders</strong>, find your pending order, and complete payment using mobile money (M-Pesa, Tigo Pesa, or Airtel Money). Follow the prompts on your phone to approve the payment.
                        </p>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            As soon as payment is confirmed, your profile goes <strong>live online</strong> — you do not need to wait for the physical card to arrive.
                        </p>
                        <div class="mt-4 p-3 bg-gray-50 border border-gray-200 rounded-lg">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Where to go</p>
                            <a href="{{ route('dashboard.orders.index') }}" class="mt-1 inline-flex text-sm font-medium text-brand-600 hover:text-brand-700">My Orders →</a>
                        </div>
                    </div>
                </div>
            </section>

            <section id="step-6" class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm scroll-mt-24">
                <div class="flex items-start gap-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-brand-700 font-bold text-sm">6</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-lg font-semibold text-gray-900">Share your profile</h3>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            Your public profile has a unique link (for example, <code class="text-xs bg-gray-100 px-1.5 py-0.5 rounded">/p/your-name</code>). Share this link, or download a QR code from your dashboard, so people can view your details instantly.
                        </p>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            You can update your profile anytime from <strong>My Profiles</strong>. Changes appear online immediately — no need to reprogram your card or print new materials.
                        </p>
                        <div class="mt-4 p-3 bg-gray-50 border border-gray-200 rounded-lg">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Where to go</p>
                            <a href="{{ route('profile.builder.index') }}" class="mt-1 inline-flex text-sm font-medium text-brand-600 hover:text-brand-700">My Profiles →</a>
                        </div>
                    </div>
                </div>
            </section>

            <section id="step-7" class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm scroll-mt-24">
                <div class="flex items-start gap-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-brand-700 font-bold text-sm">7</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-lg font-semibold text-gray-900">Receive your NFC card</h3>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            After payment, our team prepares your physical NFC card, ships it to your address, and marks it as delivered. Delivery typically takes <strong>5–7 business days</strong>.
                        </p>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            Track your order and card status (processing, shipped, delivered) anytime under <strong>My Orders</strong>.
                        </p>
                        <div class="mt-4 p-3 bg-gray-50 border border-gray-200 rounded-lg">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Where to go</p>
                            <a href="{{ route('dashboard.orders.index') }}" class="mt-1 inline-flex text-sm font-medium text-brand-600 hover:text-brand-700">Track my order →</a>
                        </div>
                    </div>
                </div>
            </section>

            <section id="step-8" class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm scroll-mt-24">
                <div class="flex items-start gap-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-brand-700 font-bold text-sm">8</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-lg font-semibold text-gray-900">Use your NFC card</h3>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            Hold your card near the back of a smartphone (iPhone 7 or newer, or most Android phones with NFC). The phone opens your live profile in the browser — no app download required.
                        </p>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            If someone's phone does not support NFC, they can still scan the QR code on your profile page or use the link you share.
                        </p>
                    </div>
                </div>
            </section>

            <section id="step-9" class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm scroll-mt-24">
                <div class="flex items-start gap-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-brand-700 font-bold text-sm">9</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-lg font-semibold text-gray-900">Keep your profile active</h3>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            Your subscription has an expiry date. Check <strong>Subscriptions</strong> to see which profiles are active, expiring soon, or already expired.
                        </p>
                        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                            Renew before your subscription ends to keep your profile online. If it expires, your public page goes offline until you renew.
                        </p>
                        <div class="mt-4 p-3 bg-gray-50 border border-gray-200 rounded-lg">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Where to go</p>
                            <a href="{{ route('dashboard.subscriptions.index') }}" class="mt-1 inline-flex text-sm font-medium text-brand-600 hover:text-brand-700">Subscriptions →</a>
                        </div>
                    </div>
                </div>
            </section>

            <section id="statuses" class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm scroll-mt-24">
                <h3 class="text-lg font-semibold text-gray-900">What do the statuses mean?</h3>
                <p class="mt-1 text-sm text-gray-500">A quick guide to the labels you may see on your profiles and orders.</p>
                <dl class="mt-4 space-y-4">
                    <div class="flex gap-3">
                        <dt class="shrink-0 text-sm font-medium text-gray-900 w-36">Draft</dt>
                        <dd class="text-sm text-gray-600">You are still building your profile. It is not public yet.</dd>
                    </div>
                    <div class="flex gap-3">
                        <dt class="shrink-0 text-sm font-medium text-gray-900 w-36">Pending payment</dt>
                        <dd class="text-sm text-gray-600">You placed an order but have not paid yet. Complete payment to go live.</dd>
                    </div>
                    <div class="flex gap-3">
                        <dt class="shrink-0 text-sm font-medium text-gray-900 w-36">Active / Live</dt>
                        <dd class="text-sm text-gray-600">Payment received. Your profile is online and can be shared.</dd>
                    </div>
                    <div class="flex gap-3">
                        <dt class="shrink-0 text-sm font-medium text-gray-900 w-36">Expired</dt>
                        <dd class="text-sm text-gray-600">Your subscription ended. Renew to bring your profile back online.</dd>
                    </div>
                </dl>
            </section>

            <section id="faq" class="bg-white border border-gray-200 rounded-lg shadow-sm scroll-mt-24 divide-y divide-gray-200">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900">Frequently asked questions</h3>
                </div>
                <details class="group px-6 py-4" name="help-faq">
                    <summary class="flex cursor-pointer items-center justify-between text-sm font-medium text-gray-900">
                        Is my profile online before the card arrives?
                        <span class="ml-4 text-gray-400 group-open:rotate-45 transition-transform">+</span>
                    </summary>
                    <p class="mt-3 pb-2 text-sm text-gray-600 leading-relaxed">
                        Yes. Your profile goes live as soon as payment is confirmed. The physical NFC card is for convenient tap-to-share — your online profile works right away via link or QR code.
                    </p>
                </details>
                <details class="group px-6 py-4" name="help-faq">
                    <summary class="flex cursor-pointer items-center justify-between text-sm font-medium text-gray-900">
                        Can I update my profile after ordering?
                        <span class="ml-4 text-gray-400 group-open:rotate-45 transition-transform">+</span>
                    </summary>
                    <p class="mt-3 pb-2 text-sm text-gray-600 leading-relaxed">
                        Yes. Edit your profile anytime from My Profiles. Changes show up instantly online — you never need to reprogram your NFC card.
                    </p>
                </details>
                <details class="group px-6 py-4" name="help-faq">
                    <summary class="flex cursor-pointer items-center justify-between text-sm font-medium text-gray-900">
                        Where do I track my card delivery?
                        <span class="ml-4 text-gray-400 group-open:rotate-45 transition-transform">+</span>
                    </summary>
                    <p class="mt-3 pb-2 text-sm text-gray-600 leading-relaxed">
                        Go to My Orders and open your order to see the current status — including when your card is being made, shipped, or delivered.
                    </p>
                </details>
            </section>

            <section class="bg-brand-50 border border-brand-200 rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900">Still need help?</h3>
                <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                    Our team is happy to answer questions about profiles, orders, payments, or NFC cards.
                </p>
                <div class="mt-4 flex flex-wrap gap-3">
                    <a href="{{ route('welcome') }}#contact" class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-brand-600 rounded-lg hover:bg-brand-700 transition-colors">
                        Contact us
                    </a>
                    <a href="https://wa.me/255755237692" target="_blank" rel="noopener noreferrer" class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                        WhatsApp +255 755 237 692
                    </a>
                </div>
            </section>
        </div>
    </div>
</x-client-layout>
