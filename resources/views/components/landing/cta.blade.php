<section class="py-16 md:py-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-gray-50 dark:border-neutral-800 dark:bg-neutral-900">
            <div class="grid items-center gap-8 p-8 md:grid-cols-2 md:p-12 lg:gap-12">
                <div class="text-center md:text-left">
                    <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white md:text-4xl">
                        Ready to share your identity?
                    </h2>
                    <p class="mt-4 max-w-md text-gray-600 dark:text-gray-400">
                        Create your digital profile, order your NFC card, and start making connections with a single tap.
                    </p>
                    @auth
                        <a href="{{ route('dashboard') }}" class="landing-btn-primary mt-8 inline-flex px-8 py-3.5">
                            Go to Dashboard
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="landing-btn-primary mt-8 inline-flex px-8 py-3.5">
                            Get Started
                        </a>
                    @endauth
                </div>
                <div class="flex justify-center">
                    <img
                        src="{{ asset('images/cta.png') }}"
                        alt="Linkadi NFC cards"
                        class="max-h-64 w-full max-w-sm rounded-xl object-contain"
                        loading="lazy"
                    />
                </div>
            </div>
        </div>
    </div>
</section>
