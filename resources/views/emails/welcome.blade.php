@extends('emails.layout')

@section('title', 'Welcome to Linkadi')
@section('header_title', 'Welcome to Linkadi! 🎉')

@push('styles')
    .feature-list {
        background-color: #f8f9fa;
        border-left: 4px solid #8e1616;
        padding: 20px;
        margin: 25px 0;
    }
    .feature-list ul {
        margin: 0;
        padding-left: 20px;
    }
    .feature-list li {
        margin-bottom: 10px;
        font-size: 15px;
    }
@endpush

@section('content')
    <h2>Hi {{ $user->name }},</h2>

    <p>Thank you for joining <strong>Linkadi</strong> - your all-in-one digital profile platform!</p>

    <p>We're excited to have you on board. With Linkadi, you can create stunning digital profiles, share your information seamlessly, and connect with others like never before.</p>

    <div class="feature-list">
        <strong>Here's what you can do with Linkadi:</strong>
        <ul>
            <li>Create and customize multiple digital profiles</li>
            <li>Design beautiful, professional-looking profile pages</li>
            <li>Generate QR codes for easy sharing</li>
            <li>Order custom NFC cards for instant profile sharing</li>
            <li>Track profile views and engagement</li>
            <li>Update your information in real-time</li>
        </ul>
    </div>

    <p style="text-align: center;">
        <a href="{{ config('app.url') }}/dashboard" class="cta-button">Get Started Now</a>
    </p>

    <div class="divider"></div>

    <p><strong>Need help getting started?</strong></p>
    <p>Read our <a href="{{ route('dashboard.help') }}">step-by-step guide</a> in your dashboard. If you have any questions, our support team is here to help!</p>

    <p style="margin-top: 30px;">
        Best regards,<br>
        <strong>The Linkadi Team</strong>
    </p>
@endsection

@section('footer')
    <p><strong>Linkadi</strong></p>
    <p>{{ config('app.url') }}</p>
    <p style="margin-top: 15px;">
        <small>You received this email because you registered an account at Linkadi.</small>
    </p>
@endsection
