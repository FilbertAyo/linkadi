@extends('layouts.landing')

@section('title')
Linkadi | NFC Business Cards & Digital Profiles
@endsection
@section('meta_description', 'Linkadi is a digital identity and NFC business card platform in Tanzania. Create your profile once, share it with a tap or QR code, and update it anytime.')
@section('canonical', url('/'))

@section('content')
    <x-landing.hero />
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
            :image="asset('images/feature-2.png')"
            image-alt="Linkadi NFC card technology"
            image-side="left"
        />
    </div>

    <x-landing.how-it-works />
    <x-landing.features-grid />
    <x-landing.pricing :packages="$packages" />
@endsection
