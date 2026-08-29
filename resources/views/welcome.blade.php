@extends('layouts.landing')

@section('title')
Linkadi | NFC Digital Cards & Profiles
@endsection
@section('meta_description', 'Create your Linkadi digital profile once and share it with an NFC card or QR code. Update your contact details anytime — no reprinting required.')
@section('canonical', route('cards'))

@section('content')
    <x-landing.hero variant="centered" badge="NFC" label="Smart Cards">
        <x-slot:title>
            Your digital identity.<br>One tap away.
        </x-slot:title>
        <x-slot:description>
            Linkadi is a digital identity platform powered by NFC technology. Create your profile once, share it with a simple tap. Your card stores only a URL , your profile lives online and updates in real-time.
        </x-slot:description>
        <x-slot:actions>
            @auth
                <a href="{{ route('dashboard') }}" class="landing-btn-primary group relative overflow-hidden px-8 py-3.5 text-base shadow-lg shadow-brand-600/20">
                    Go to Dashboard
                    <svg class="ml-2 inline h-4 w-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                </a>
            @else
                <a href="{{ route('register') }}" class="landing-btn-primary group relative overflow-hidden px-8 py-3.5 text-base shadow-lg shadow-brand-600/20">
                    Get Started
                </a>
            @endauth
            <a href="#how-it-works" class="landing-btn-secondary px-8 py-3.5 text-base">
                Learn More
            </a>
        </x-slot:actions>
    </x-landing.hero>
    <x-landing.stats />

    <div class="section-muted">
        <x-landing.content-block
            tagline="Digital Profile"
            title="One Profile, Endless Connections"
            description="Create your digital identity once with all your contact information, social links, and professional details. Share it instantly with anyone who taps your NFC card or scans your QR code."
            :features="[
                'Update your profile anytime',
                'No need to reprogram your card',
                'Control your privacy settings',
            ]"
            :image="asset('images/hero.png')"
            image-alt="Linkadi NFC card sharing a digital profile"
            image-side="left"
            image-class="w-full max-h-[420px] rounded-2xl object-contain drop-shadow-2xl"
        />
    </div>

    <x-landing.how-it-works />
    <x-landing.pricing :packages="$packages" />
@endsection
