<section id="home" class="relative flex min-h-[70vh] items-center overflow-hidden py-20 md:py-28">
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

    <div class="relative z-10 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid items-center gap-12 lg:grid-cols-2 lg:gap-16">
            <div class="text-center lg:text-left">
                <span class="mb-6 inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-4 py-1.5 text-sm font-medium dark:border-neutral-700 dark:bg-neutral-900">
                    <span class="rounded-md bg-brand-600 px-2 py-0.5 text-xs font-semibold text-white">NFC</span>
                    Smart Cards
                </span>
                <h1 class="text-4xl font-extrabold leading-tight tracking-tight text-gray-900 dark:text-white md:text-5xl lg:text-6xl">
                    Linkadi — your digital identity.<br>One tap away.
                </h1>
                <p class="mt-6 max-w-xl text-lg text-gray-600 dark:text-gray-400 md:text-xl">
                    Linkadi is a digital identity platform powered by NFC technology. Create your profile once, share it with a simple tap. Your card stores only a URL , your profile lives online and updates in real-time.
                </p>
                <div class="mt-8 flex flex-col gap-4 sm:flex-row sm:justify-center lg:justify-start">
                    @auth
                        <a href="{{ route('dashboard') }}" class="landing-btn-primary group relative overflow-hidden px-8 py-3.5 text-base shadow-lg shadow-brand-600/20">
                            Go to Dashboard
                            <svg class="ml-2 inline h-4 w-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="landing-btn-primary group relative overflow-hidden px-8 py-3.5 text-base shadow-lg shadow-brand-600/20">
                            Get Started
                        </a>
                    @endauth
                    <a href="/#how-it-works" class="landing-btn-secondary px-8 py-3.5 text-base">
                        Learn More
                    </a>
                </div>
            </div>
            <div class="flex justify-center lg:justify-end">
                <img
                    src="{{ asset('images/hero.png') }}"
                    alt="Linkadi NFC smart card"
                    class="max-h-[420px] w-full max-w-md rounded-2xl object-contain drop-shadow-2xl"
                    width="480"
                    height="420"
                />
            </div>
        </div>
    </div>
</section>
