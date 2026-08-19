@extends('emails.layout')

@section('title', 'Legal Terms Updated')
@section('header_title', 'Important policy update')

@section('content')
    <h2>Hi {{ $user->name }},</h2>

    <p>We have updated our legal documents at Linkadi, including the Privacy Policy and Terms of Service.</p>

    <p>Please review the updated documents to stay informed about how we provide our services and handle your data.</p>

    <p class="cta-wrap" style="text-align: center;">
        <a href="{{ route('privacy') }}" class="cta-button">View Privacy Policy</a>
        &nbsp;
        <a href="{{ route('terms') }}" class="cta-button-outline">View Terms of Service</a>
    </p>

    <p class="muted">If you have questions about these changes, reply to this email and we will be happy to help.</p>

    <p class="signoff">
        Best regards,<br>
        <strong>The Linkadi Team</strong>
    </p>
@endsection

@section('footer')
    <p><strong style="color: #111111;">Linkadi</strong></p>
    <p>{{ parse_url(config('app.url'), PHP_URL_HOST) ?: config('app.url') }}</p>
    <p>This email was sent because our legal documents were updated.</p>
@endsection
