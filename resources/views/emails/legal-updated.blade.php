@extends('emails.layout')

@section('title', 'Legal Terms Updated')
@section('header_title', 'Important Policy Update')

@section('content')
    <h2>Hi {{ $user->name }},</h2>

    <p>We have updated our legal documents at Linkadi, including the Privacy Policy and Terms of Service.</p>

    <p>Please review the updated documents to stay informed about how we provide our services and handle your data.</p>

    <p style="text-align: center;">
        <a href="{{ route('privacy') }}" class="cta-button" style="margin-right: 8px;">View Privacy Policy</a>
        <a href="{{ route('terms') }}" class="cta-button">View Terms of Service</a>
    </p>

    <div class="divider"></div>

    <p>If you have any questions about these changes, contact our support team and we will be happy to help.</p>

    <p style="margin-top: 30px;">
        Best regards,<br>
        <strong>The Linkadi Team</strong>
    </p>
@endsection

@section('footer')
    <p><strong>Linkadi</strong></p>
    <p>{{ config('app.url') }}</p>
    <p style="margin-top: 15px;">
        <small>This email was sent because our legal documents were updated.</small>
    </p>
@endsection
