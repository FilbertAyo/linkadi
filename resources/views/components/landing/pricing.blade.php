@props(['packages'])

<section id="packages" class="py-16 md:py-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mx-auto mb-12 max-w-2xl text-center md:mb-16">
            <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white md:text-4xl">Choose Your Package</h2>
            <p class="mt-4 text-lg text-gray-600 dark:text-gray-400">Select the perfect NFC card package for your needs</p>
        </div>

        @if($packages->isEmpty())
            <div class="py-12 text-center">
                <p class="text-gray-600 dark:text-gray-400">No packages available at the moment. Please check back later.</p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach($packages->flatten() as $index => $package)
                    <div @class([
                        'landing-card flex flex-col p-6 lg:p-8',
                        'border-brand-600 shadow-xl shadow-brand-600/10 lg:scale-105' => $index === 0,
                    ])>
                        @if($package->image)
                            <img
                                src="{{ $package->image_url }}"
                                alt="{{ $package->name }}"
                                class="mb-4 h-40 w-full rounded-lg object-cover"
                                loading="lazy"
                            />
                        @endif

                        <h3 class="text-xl font-semibold text-gray-900 dark:text-white">{{ $package->name }}</h3>

                        @if($package->description)
                            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">{{ Str::limit($package->description, 120) }}</p>
                        @endif

                        <div class="my-6 flex items-baseline justify-center">
                            @if($package->type === 'classic')
                                @if($package->pricingTiers->isNotEmpty())
                                    <span class="text-4xl font-bold text-gray-900 dark:text-white">From TZS {{ number_format($package->pricingTiers->first()->price_per_unit, 0) }}</span>
                                    <span class="ml-1 text-gray-500 dark:text-gray-400">/card</span>
                                @endif
                            @else
                                <span class="text-4xl font-bold text-gray-900 dark:text-white">TZS {{ number_format($package->base_price ?? 0, 0) }}</span>
                            @endif
                        </div>

                        @if($package->features && count($package->features) > 0)
                            <ul class="mb-8 flex-1 space-y-3 text-left">
                                @foreach($package->features as $feature)
                                    <li class="flex items-start gap-2 text-sm text-gray-700 dark:text-gray-300">
                                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-brand-600" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <polyline points="20 6 9 17 4 12" />
                                        </svg>
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        @auth
                            <a href="{{ route('dashboard.cards.packages') }}" @class([
                                'w-full text-center',
                                'landing-btn-primary' => $index === 0,
                                'landing-btn-secondary' => $index !== 0,
                            ])>
                                Order Now
                            </a>
                        @else
                            <a href="{{ route('login') }}" @class([
                                'w-full text-center',
                                'landing-btn-primary' => $index === 0,
                                'landing-btn-secondary' => $index !== 0,
                            ])>
                                Get Started
                            </a>
                        @endauth
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
