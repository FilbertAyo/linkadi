@extends('emails.layout')

@section('title', 'Welcome to Linkadi')
@section('header_title', 'Welcome to Linkadi')

@section('content')
    <h2>Hi {{ $user->name }},</h2>

    <p>Thank you for joining Linkadi — your all-in-one digital profile platform.</p>

    <p>You can now create digital profiles, share them instantly, and connect with others from one place.</p>

    <div class="panel">
        <p><strong>What you can do with Linkadi</strong></p>
        <ul>
            <li>Create and customize digital profiles</li>
            <li>Design professional profile pages</li>
            <li>Generate QR codes for easy sharing</li>
            <li>Order custom NFC cards</li>
            <li>Track profile views and engagement</li>
            <li>Update your information in real time</li>
        </ul>
    </div>

    <p class="cta-wrap" style="text-align: center;">
        <a href="{{ config('app.url') }}/dashboard" class="cta-button">Get started</a>
    </p>

    <p class="muted">Need help? Read our <a href="{{ route('dashboard.help') }}">step-by-step guide</a>, or reply to this email if you have questions.</p>

    <p class="signoff">
        Best regards,<br>
        <strong>The Linkadi Team</strong>
    </p>
@endsection

@section('footer')
    <p><strong style="color: #111111;">Linkadi</strong></p>
    <p>{{ parse_url(config('app.url'), PHP_URL_HOST) ?: config('app.url') }}</p>
    <p>You received this email because you registered an account at Linkadi.</p>
@endsection
