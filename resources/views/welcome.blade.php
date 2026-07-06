@extends('layouts.landing')

@section('title', 'Linkadi - Digital Identity & NFC Business Cards')

@section('meta_description', 'Linkadi is a digital identity and NFC business card platform. Create your digital profile once, share it with a tap using NFC cards or QR codes.')

@push('meta')
    <meta property="og:title" content="Linkadi - Digital Identity & NFC Business Cards">
    <meta property="og:site_name" content="Linkadi">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:description" content="Create your digital identity once, share it forever with NFC cards or QR codes. Update your profile anytime without reprogramming your card.">
    <meta property="og:type" content="website">
@endpush

@section('content')
    <x-landing.hero />
    <x-landing.stats />

    <x-landing.content-block
        tagline="Digital Profile"
        title="One Profile, Endless Connections"
        description="Create your digital identity once with all your contact information, social links, and professional details. Share it instantly with anyone who taps your NFC card or scans your QR code."
        :features="[
            'Update your profile anytime',
            'No need to reprogram your card',
            'Control your privacy settings',
        ]"
        :image="asset('images/feature-1.png')"
        image-alt="Linkadi digital profile on NFC card"
        image-side="right"
    />

    <div class="section-muted">
        <x-landing.content-block
            tagline="NFC Technology"
            title="Simple NFC Technology"
            description="Our NFC cards store only a URL — no personal data. When someone taps your card, it opens your live profile instantly. Simple, secure, and always up-to-date."
            :features="[
                'Works with any NFC-enabled device',
                'Instant profile sharing',
                'QR code included for universal access',
            ]"
            :image="asset('images/feature-2.png')"
            image-alt="Linkadi NFC card technology"
            image-side="left"
        />
    </div>

    <x-landing.how-it-works />
    <x-landing.features-grid />
    <x-landing.pricing :packages="$packages" />
    <x-landing.contact />
@endsection
