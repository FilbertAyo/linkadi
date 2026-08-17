@extends('emails.layout')

@section('title', 'Event staff access')
@section('header_title', 'Event access on Linkadi')

@push('styles')
    .credentials-box {
        background-color: #f8f9fa;
        border-left: 4px solid #8e1616;
        padding: 20px;
        margin: 25px 0;
    }
    .credentials-box p {
        margin-bottom: 8px;
    }
@endpush

@section('content')
    <h2>Hi {{ $user->name }},</h2>

    <p>You have been given access to <strong>{{ $event->title }}</strong> as <strong>{{ $role->label() }}</strong>.</p>

    <p>Sign in to your Linkadi account to open this event from My Events. The same account can also be used for NFC cards and profiles.</p>

    @if($password)
        <div class="credentials-box">
            <strong>Your login details</strong>
            <p>Email: {{ $user->email }}</p>
            <p>Password: {{ $password }}</p>
        </div>
        <p>Please sign in and change your password after your first login.</p>
    @else
        <p>Sign in with your existing Linkadi account to get started.</p>
    @endif

    <p style="text-align: center;">
        <a href="{{ route('login') }}" class="cta-button">Sign in to Linkadi</a>
    </p>

    <div class="divider"></div>

    <p>If you were not expecting this email, please contact us.</p>

    <p style="margin-top: 30px;">
        Best regards,<br>
        <strong>The Linkadi Team</strong>
    </p>
@endsection

@section('footer')
    <p><strong>Linkadi</strong></p>
    <p>{{ config('app.url') }}</p>
    <p style="margin-top: 15px;">
        <small>You received this email because you were added as staff on a Linkadi event.</small>
    </p>
@endsection
