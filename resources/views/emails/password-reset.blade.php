@extends('emails.layout')

@section('title', 'Reset Your Password')
@section('header_title', 'Password reset request')

@section('content')
    <h2>Reset your password</h2>

    <p>We received a request to reset the password for your Linkadi account.</p>

    <p>This link expires in {{ config('auth.passwords.'.config('auth.defaults.passwords').'.expire') }} minutes.</p>

    <p class="cta-wrap" style="text-align: center;">
        <a href="{{ $url }}" class="cta-button">Reset password</a>
    </p>

    <div class="panel-accent">
        <p>If you did not request a password reset, you can ignore this email. Your password will stay the same.</p>
    </div>

    <p class="muted">If the button does not work, copy and paste this link into your browser:</p>
    <p class="fallback-link">{{ $url }}</p>

    <p class="signoff">
        Best regards,<br>
        <strong>The Linkadi Team</strong>
    </p>
@endsection

@section('footer')
    <p><strong style="color: #111111;">Linkadi</strong></p>
    <p>{{ parse_url(config('app.url'), PHP_URL_HOST) ?: config('app.url') }}</p>
    <p>This is an automated security email from Linkadi.</p>
@endsection
