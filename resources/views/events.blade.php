@extends('layouts.landing')

@section('title', 'Event Online Cards - Linkadi')

@section('meta_description', 'Linkadi creates and manages beautiful online event cards for weddings, celebrations, and corporate events. We handle everything — you just enjoy your special day.')

@push('meta')
    <meta property="og:title" content="Event Online Cards - Linkadi">
    <meta property="og:site_name" content="Linkadi">
    <meta property="og:url" content="{{ url('/events') }}">
    <meta property="og:description" content="Fully managed online event cards for weddings and celebrations. Digital invitations, RSVP, guest management, and more.">
    <meta property="og:type" content="website">
@endpush

@section('content')
    {{-- Hero (index.astro Hero style — centered) --}}
    <section class="relative flex min-h-[60vh] items-center overflow-hidden py-20 md:py-28">
        <div class="pointer-events-none absolute inset-0 z-0 flex items-center justify-center opacity-[0.07] dark:opacity-[0.12]">
            <svg class="h-[min(80vw,600px)] w-[min(80vw,600px)] text-gray-900 dark:text-gray-100" viewBox="0 0 700 700" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                @for ($y = 0; $y < 20; $y++)
                    @for ($x = 0; $x < 20; $x++)
                        @php
                            $cx = 10; $cy = 10;
                            $dx = $x - $cx; $dy = $y - $cy;
                            $dist = sqrt($dx * $dx + $dy * $dy);
                            $opacity = max(0, min(1, (1 - $dist / 14) * 0.8));
                        @endphp
                        @if ($opacity > 0.05)
                            <rect x="{{ $x * 35 }}" y="{{ $y * 35 }}" width="28" height="28" rx="3" fill="currentColor" opacity="{{ number_format($opacity, 2) }}" />
                        @endif
                    @endfor
                @endfor
            </svg>
        </div>

        <div class="relative z-10 mx-auto max-w-5xl px-4 text-center sm:px-6 lg:px-8">
            <span class="mb-6 inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-4 py-1.5 text-sm font-medium dark:border-neutral-700 dark:bg-neutral-900">
                <span class="rounded-md bg-brand-600 px-2 py-0.5 text-xs font-semibold text-white">Managed</span>
                Event Services
            </span>
            <h1 class="text-4xl font-extrabold leading-tight tracking-tight text-gray-900 dark:text-white md:text-6xl lg:text-7xl">
                Your event, beautifully online.
            </h1>
            <p class="mx-auto mt-6 max-w-2xl text-lg text-gray-600 dark:text-gray-400 md:text-xl">
                Linkadi creates and manages stunning digital event pages for <mark class="rounded bg-brand-100 px-1 dark:bg-brand-900/40">weddings</mark>, celebrations, and corporate events. We handle everything — you enjoy your special day.
            </p>
            <div class="mt-10 flex flex-col items-center justify-center gap-4 sm:flex-row">
                <a href="/#contact" class="landing-btn-primary px-10 py-3.5 text-base shadow-lg shadow-brand-600/20">
                    Contact Us
                </a>
                <a href="#how-it-works" class="landing-btn-secondary px-8 py-3.5 text-base">
                    How It Works
                </a>
            </div>
        </div>
    </section>

    {{-- LogoCloud — Perfect for --}}
    <section class="border-y border-gray-200 py-12 dark:border-neutral-800">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <span class="whitespace-nowrap text-sm font-medium text-gray-500 dark:text-gray-400">Perfect for:</span>
                <div class="grid grid-cols-2 gap-x-6 gap-y-4 sm:grid-cols-3 lg:flex lg:flex-1 lg:items-center lg:justify-between lg:gap-x-4">
                    @foreach (['Weddings', 'Engagements', 'Corporate Events', 'Birthdays', 'Anniversaries', 'Celebrations'] as $eventType)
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
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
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
                        From digital invitations and RSVP tracking to guest management and photo galleries — every detail is taken care of by our team so you can focus on celebrating.
                    </p>
                </div>

                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-gray-200 bg-gray-200 shadow-lg dark:border-neutral-800 dark:bg-neutral-800">
                        @foreach ([
                            ['title' => 'Digital Invitations', 'subtitle' => 'Custom designs'],
                            ['title' => 'RSVP Management', 'subtitle' => 'Real-time tracking'],
                            ['title' => 'Guest Management', 'subtitle' => 'Full guest lists'],
                            ['title' => 'Gift Registry', 'subtitle' => 'Digital contributions'],
                        ] as $item)
                            <div class="group bg-white px-6 py-6 transition-colors hover:bg-gray-50 dark:bg-neutral-950 dark:hover:bg-neutral-900">
                                <div class="mb-3 flex h-8 w-8 items-center justify-center rounded-lg bg-brand-100 dark:bg-brand-900/40">
                                    <svg class="h-5 w-5 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                </div>
                                <h3 class="mb-1 text-lg font-semibold text-gray-900 transition-colors group-hover:text-brand-600 dark:text-white">{{ $item['title'] }}</h3>
                                <p class="text-sm text-gray-600 dark:text-gray-400">{{ $item['subtitle'] }}</p>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        Plus: photo galleries, event reports, QR sharing, and more.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Stats band (index.astro section-inverted Stats) --}}
    <section class="section-inverted border-y border-gray-800 py-8 dark:border-gray-200 md:py-12">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <dl class="grid grid-cols-2 divide-y divide-gray-700 dark:divide-gray-300 md:grid-cols-4 md:divide-x md:divide-y-0">
                @foreach ([
                    ['value' => '6+', 'label' => 'Services', 'desc' => 'All-in-one event tools'],
                    ['value' => '100%', 'label' => 'Managed', 'desc' => 'We run everything'],
                    ['value' => 'Live', 'label' => 'RSVP Tracking', 'desc' => 'Real-time responses'],
                    ['value' => 'QR', 'label' => 'Easy Sharing', 'desc' => 'Share with one scan'],
                ] as $stat)
                    <div class="flex flex-col items-center px-6 py-8 text-center md:py-0">
                        <dd class="text-4xl font-bold tracking-tight">{{ $stat['value'] }}</dd>
                        <dt class="mt-2 text-sm font-semibold">{{ $stat['label'] }}</dt>
                        <p class="text-muted mt-1 text-sm">{{ $stat['desc'] }}</p>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- Features grid (index.astro Features style) --}}
    <section class="py-16 md:py-20">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <div class="mb-12 space-y-4 text-center">
                <h2 class="text-3xl font-bold leading-tight text-gray-900 dark:text-white md:text-5xl">
                    Everything your event needs
                </h2>
                <p class="mx-auto max-w-2xl text-lg text-gray-600 dark:text-gray-400">
                    A complete suite of tools to make your celebration unforgettable.
                </p>
            </div>
            <div class="mt-12 grid gap-px overflow-hidden rounded-xl border border-gray-200 bg-gray-200 shadow-lg sm:grid-cols-2 md:grid-cols-3 dark:border-neutral-800 dark:bg-neutral-800">
                @foreach ([
                    ['icon' => 'mail', 'title' => 'Digital Invitations', 'desc' => 'Beautiful custom invitations shared via QR or link.'],
                    ['icon' => 'check', 'title' => 'RSVP Management', 'desc' => 'Track guest responses in real-time with instant notifications.'],
                    ['icon' => 'users', 'title' => 'Guest Management', 'desc' => 'Organize guest lists, dietary preferences, and seating.'],
                    ['icon' => 'gift', 'title' => 'Gift Registry', 'desc' => 'Digital gift registry with easy guest contributions.'],
                    ['icon' => 'camera', 'title' => 'Photo Gallery', 'desc' => 'Share and collect photos from your special day.'],
                    ['icon' => 'chart', 'title' => 'Event Reports', 'desc' => 'Analytics on attendance, gifts, and engagement.'],
                ] as $feature)
                    <div class="overflow-hidden bg-white px-10 py-12 dark:bg-neutral-950">
                        <div class="mb-4 inline-flex rounded-xl border border-gray-900 p-1.5 dark:border-white">
                            @if ($feature['icon'] === 'mail')
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                            @elseif ($feature['icon'] === 'check')
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            @elseif ($feature['icon'] === 'users')
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                            @elseif ($feature['icon'] === 'gift')
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7" /></svg>
                            @elseif ($feature['icon'] === 'camera')
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                            @else
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
                            @endif
                        </div>
                        <h3 class="mb-2 text-xl font-semibold text-gray-900 dark:text-white">{{ $feature['title'] }}</h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ $feature['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section id="how-it-works" class="section-muted py-16 md:py-24">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <div class="mb-12 space-y-4 text-center">
                <h2 class="text-3xl font-bold leading-tight text-gray-900 dark:text-white md:text-4xl">How it works</h2>
                <p class="text-lg text-gray-600 dark:text-gray-400">From first contact to your live event page</p>
            </div>
            <div class="grid grid-cols-1 gap-8 md:grid-cols-4">
                @foreach ([
                    ['step' => '1', 'title' => 'Contact Us', 'desc' => 'Tell us about your event and what you need.'],
                    ['step' => '2', 'title' => 'We Design', 'desc' => 'Our team creates a custom event page for you.'],
                    ['step' => '3', 'title' => 'We Manage', 'desc' => 'Invitations, RSVP, guests — all set up by us.'],
                    ['step' => '4', 'title' => 'Go Live', 'desc' => 'Share with guests and enjoy your day.'],
                ] as $step)
                    <div class="landing-card p-6 text-center">
                        <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-900/40">
                            <span class="text-xl font-bold text-brand-600">{{ $step['step'] }}</span>
                        </div>
                        <h3 class="mb-2 text-lg font-bold text-gray-900 dark:text-white">{{ $step['title'] }}</h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ $step['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- CTA (index.astro closing section-inverted) --}}
    <section class="section-inverted py-20 md:py-32">
        <div class="mx-auto max-w-3xl px-4 text-center sm:px-6 lg:px-8">
            <h2 class="text-3xl font-bold leading-tight md:text-5xl">
                Ready to plan your event?
            </h2>
            <p class="text-muted mx-auto mt-6 max-w-xl text-lg leading-relaxed">
                Get in touch and let us create a memorable digital experience for your wedding or celebration.
            </p>
            <div class="mt-10 flex flex-col items-center justify-center gap-4 sm:flex-row">
                <a href="/#contact" class="landing-btn-primary px-10 py-3.5 text-base shadow-lg shadow-brand-600/30">
                    Contact Us
                </a>
                <a href="https://wa.me/255755237692" target="_blank" rel="noopener noreferrer" class="landing-btn-secondary border-gray-600 bg-transparent px-8 py-3.5 text-base text-white hover:bg-white/10 dark:border-gray-400 dark:text-gray-900 dark:hover:bg-gray-900/10">
                    WhatsApp
                </a>
            </div>
        </div>
    </section>
@endsection
