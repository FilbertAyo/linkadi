@extends('layouts.landing')

@section('title')
Linkadi | Digital Event Invitations, RSVP & Guest Management
@endsection
@section('meta_description', 'Linkadi creates and manages digital event invitations in Tanzania — RSVP tracking, guest lists, and QR sharing for weddings, celebrations, and corporate events.')
@section('canonical', url('/'))

@push('meta')
    @if (! empty($sampleDemo['poster']))
        <link rel="preload" as="image" href="{{ $sampleDemo['poster'] }}" fetchpriority="high">
    @endif
    <script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Service',
    'name' => 'Digital Event Invitations',
    'serviceType' => 'Event invitation and guest management',
    'provider' => [
        '@type' => 'Organization',
        'name' => config('seo.name'),
        'url' => url('/'),
    ],
    'areaServed' => [
        '@type' => 'Country',
        'name' => 'Tanzania',
    ],
    'description' => 'Fully managed digital event invitations, RSVP tracking, guest lists, and QR sharing for weddings, celebrations, and corporate events.',
    'url' => url('/'),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush

@section('content')
    <x-landing.hero badge="Managed" label="Event Services">
        <x-slot:title>Your event, beautifully online.</x-slot:title>
        <x-slot:description>
            Linkadi creates and manages stunning digital event invitations for <mark class="rounded bg-brand-100 px-1 dark:bg-brand-900/40">weddings</mark>, celebrations, and corporate events in Tanzania. We handle RSVP, guests, and sharing ,you enjoy your day.
        </x-slot:description>
        <x-slot:actions>
            <button type="button" class="landing-btn-primary px-10 py-3.5 text-base shadow-lg shadow-brand-600/20" data-send-test-card-open>
                Send Test Card
            </button>
            <a href="#packages" class="landing-btn-secondary px-8 py-3.5 text-base">
                View Packages
            </a>
        </x-slot:actions>
        <x-slot:visual>
            <x-landing.sample-card-demo
                :names="$sampleDemo['names']"
                :type="$sampleDemo['type']"
                :honoree-label="$sampleDemo['honoreeLabel']"
                :date="$sampleDemo['date']"
                :time="$sampleDemo['time']"
                :venue="$sampleDemo['venue']"
                :guest="$sampleDemo['guest']"
                :category="$sampleDemo['category']"
                :guest-code="$sampleDemo['guestCode']"
                :icon="$sampleDemo['icon']"
                :poster="$sampleDemo['poster']"
                :qr="$sampleDemo['qr']"
                :description="$sampleDemo['description']"
                :sms="$sampleDemo['sms']"
            />
        </x-slot:visual>
    </x-landing.hero>

    {{-- LogoCloud — Perfect for --}}
    <section class="border-y border-gray-200 py-12 dark:border-neutral-800">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <span class="whitespace-nowrap text-sm font-medium text-gray-500 dark:text-gray-400">Perfect for:</span>
                <div class="grid grid-cols-2 gap-x-6 gap-y-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 lg:flex-1">
                    @foreach (['Weddings', 'Send-Offs', 'Kitchen Parties', 'Engagements', 'Corporate Events', 'Celebrations'] as $eventType)
                        <div class="flex items-center gap-1.5 text-gray-900 dark:text-white">
                            <svg class="h-5 w-5 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span class="text-sm font-medium">{{ $eventType }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- AIFeature style — managed service split --}}
    <section class="bg-gray-50/50 py-16 dark:bg-neutral-900/50 md:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid items-center gap-12 lg:grid-cols-2 lg:gap-16">
                <div class="space-y-6">
                    <div class="inline-block rounded-full bg-brand-600/10 px-3 py-1 text-sm font-medium text-brand-600">
                        Fully Managed
                    </div>
                    <h2 class="text-3xl font-bold leading-tight text-gray-900 dark:text-white md:text-5xl">
                        We handle everything for you
                    </h2>
                    <p class="leading-relaxed text-gray-600 dark:text-gray-400">
                        Unlike NFC cards where you manage your own profile, event services are fully managed by Linkadi. Tell us about your event and we design, build, and run your digital event page.
                    </p>
                    <p class="leading-relaxed text-gray-600 dark:text-gray-400">
                        From digital invitations and WhatsApp &amp; SMS delivery to RSVP tracking, guest lists, and event reports, every detail is taken care of by our team so you can focus on celebrating.
                    </p>
                </div>

                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-gray-200 bg-gray-200 shadow-lg dark:border-neutral-800 dark:bg-neutral-800">
                        @foreach ([
                            ['icon' => 'mail', 'title' => 'Digital Invitations', 'subtitle' => 'Custom designs'],
                            ['icon' => 'message', 'title' => 'WhatsApp & SMS', 'subtitle' => 'Invite guests directly'],
                            ['icon' => 'check', 'title' => 'RSVP Management', 'subtitle' => 'Real-time tracking'],
                            ['icon' => 'users', 'title' => 'Guest Management', 'subtitle' => 'Full guest lists'],
                            ['icon' => 'qr', 'title' => 'QR Check-in', 'subtitle' => 'Fast guest scanning'],
                            ['icon' => 'chart', 'title' => 'Event Reports', 'subtitle' => 'Attendance & engagement'],
                        ] as $item)
                            <div class="group relative overflow-hidden bg-white px-6 py-6 transition-colors hover:bg-gray-50 dark:bg-neutral-950 dark:hover:bg-neutral-900">
                                <div class="mb-3 flex h-8 w-8 items-center justify-center rounded-lg bg-brand-100 dark:bg-brand-900/40">
                                    @if ($item['icon'] === 'mail')
                                        <svg class="h-5 w-5 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                    @elseif ($item['icon'] === 'message')
                                        <svg class="h-5 w-5 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" /></svg>
                                    @elseif ($item['icon'] === 'check')
                                        <svg class="h-5 w-5 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                    @elseif ($item['icon'] === 'users')
                                        <svg class="h-5 w-5 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                                    @elseif ($item['icon'] === 'chart')
                                        <svg class="h-5 w-5 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
                                    @else
                                        <svg class="h-5 w-5 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4h6v6H4V4zm10 0h6v6h-6V4zM4 14h6v6H4v-6zm10 3h3m3 0h-3m0-3v6" /></svg>
                                    @endif
                                </div>
                                <h3 class="mb-1 text-lg font-semibold text-gray-900 transition-colors group-hover:text-brand-600 dark:text-white">{{ $item['title'] }}</h3>
                                <p class="text-sm text-gray-600 dark:text-gray-400">{{ $item['subtitle'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    <x-landing.stats-grid :stats="$stats" />

    <section class="py-16 md:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mb-12 space-y-4 text-center">
                <h2 class="text-3xl font-bold leading-tight text-gray-900 dark:text-white md:text-5xl">
                    Some of our events
                </h2>
                <p class="mx-auto max-w-2xl text-lg text-gray-600 dark:text-gray-400">
                    Weddings, send-offs, engagements, kitchen parties ,Anniversary we have brought online.
                </p>
            </div>
            <div class="grid grid-cols-1 items-stretch gap-6 sm:grid-cols-2 lg:grid-cols-3 lg:gap-8">
                @foreach ($showcaseEvents as $index => $event)
                    <x-landing.invitation-preview
                        variant="sample"
                        :event="$event"
                        :number="$index + 1"
                    />
                @endforeach
            </div>
        </div>
    </section>

    <x-landing.pricing-tiers
        title="Packages"
        subtitle="Tell us about your event and we will set everything up."
        :tiers="[
            [
                'name' => 'Starter',
                'description' => 'For intimate celebrations',
                'price' => 'TZS 1,000',
                'period' => '/kadi',
                'features' => [
                    'Kadi za kidigitali zenye QR-Code',
                    'Zinatumwa kwa WhatsApp na SMS',
                    'Siku ya tukio: Utalipia Tsh 30,000 nauli ya scanner',
                    'Ujumbe wa shukrani baada ya tukio',
                ],
                'cta' => [
                    'text' => 'Request Package',
                    'href' => \App\Support\SalesWhatsApp::packageRequestUrl('Starter', 'TZS 1,000'),
                    'external' => true,
                ],
            ],
            [
                'name' => 'Standard',
                'description' => 'For most weddings and parties',
                'price' => 'TZS 1,500',
                'period' => '/kadi',
                'featured' => true,
                'badge' => 'Popular',
                'features' => [
                    'Kadi za kidigitali zenye QR-Code',
                    'Zinatumwa kwa WhatsApp na SMS',
                    'Uhakiki wa mahudhurio ya wageni',
                    'Check-in scanning siku ya tukio (Min. 200)',
                    'Ujumbe wa Save the Date',
                    'Ujumbe wa shukrani baada ya tukio',
                    [
                        'text' => 'Web Page (Ukurasa) wenyewe na taarifa zote ',
                        'example_url' => $sampleDemo['url'] ?? null,
                    ],
                ],
                'cta' => [
                    'text' => 'Request Package',
                    'href' => \App\Support\SalesWhatsApp::packageRequestUrl('Standard', 'TZS 1,500'),
                    'external' => true,
                ],
            ],
            [
                'name' => 'Premium',
                'description' => 'For larger celebrations',
                'price' => 'TZS 2,000',
                'period' => '/kadi',
                'features' => [
                    'Kadi za kidigitali zenye QR-Code',
                    'Zinatumwa kwa WhatsApp na SMS',
                    'Reminder MSG / Save the Date',
                    'Uhakiki wa mahudhurio ya wageni',
                    'Check-in scanning siku ya tukio',
                    'Ujumbe wa kukumbusha ahadi za michango (Mara 2)',
                    'Ujumbe wa Save the Date',
                    'Ujumbe wa shukrani baada ya tukio',
                    [
                        'text' => 'Web Page (Ukurasa) wenyewe na taarifa zote ',
                        'example_url' => $sampleDemo['url'] ?? null,
                    ],
                ],
                'cta' => [
                    'text' => 'Request Package',
                    'href' => \App\Support\SalesWhatsApp::packageRequestUrl('Premium', 'TZS 2,000'),
                    'external' => true,
                ],
            ],
        ]"
    />

    <x-landing.send-test-card-modal />
    <x-landing.request-package-modal />
@endsection
