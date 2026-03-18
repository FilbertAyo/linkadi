@extends('emails.layout')

@section('title', 'Reset Your Password')
@section('header_title', '🔒 Password Reset Request')

@push('styles')
    .alert-box {
        background-color: #fff3cd;
        border-left: 4px solid #ffc107;
        padding: 15px;
        margin: 25px 0;
        border-radius: 4px;
    }
    .alert-box p {
        margin: 0;
        font-size: 14px;
        color: #856404;
    }
    .security-note {
        background-color: #f8f9fa;
        padding: 15px;
        border-radius: 4px;
        margin-top: 20px;
    }
    .security-note p {
        margin: 5px 0;
        font-size: 14px;
        color: #6c757d;
    }
@endpush

@section('content')
    <h2>Hi there,</h2>

    <p>We received a request to reset the password for your Linkadi account.</p>

    <p>Click the button below to choose a new password. This link will expire in {{ config('auth.passwords.'.config('auth.defaults.passwords').'.expire') }} minutes for security reasons.</p>

    <p style="text-align: center;">
        <a href="{{ $url }}" class="cta-button">Reset Your Password</a>
    </p>

    <div class="alert-box">
        <p><strong>⚠️ Security Notice:</strong> If you didn't request a password reset, please ignore this email. Your password will remain unchanged.</p>
    </div>

    <div class="divider"></div>

    <p><strong>Having trouble with the button?</strong></p>
    <p>Copy and paste this link into your browser:</p>
    <p style="word-break: break-all; color: #8e1616; font-size: 14px;">{{ $url }}</p>

    <div class="security-note">
        <p><strong>Security Tips:</strong></p>
        <p>• Never share your password with anyone</p>
        <p>• Use a strong, unique password</p>
        <p>• Consider using a password manager</p>
    </div>

    <p style="margin-top: 30px;">
        Best regards,<br>
        <strong>The Linkadi Team</strong>
    </p>
@endsection

@section('footer')
    <p><strong>Linkadi</strong></p>
    <p>{{ config('app.url') }}</p>
    <p style="margin-top: 15px;">
        <small>This is an automated security email from Linkadi.</small>
    </p>
@endsection
