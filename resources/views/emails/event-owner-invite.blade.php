@extends('emails.layout')

@section('title', 'Your event is ready')
@section('header_title', 'Event access on Linkadi')

@section('content')
    <h2>Hi {{ $user->name }},</h2>

    <p>You are the owner of <strong>{{ $event->title }}</strong> on Linkadi.</p>

    <p>Sign in to manage guests, invitations, and staff for this event. You can also use the same account for NFC cards and profiles.</p>

    @if($password)
        <div class="panel-accent">
            <p><strong>Your login details</strong></p>
            <p>Email: {{ $user->email }}</p>
            <p>Password: {{ $password }}</p>
        </div>
        <p>Please sign in and change your password after your first login.</p>
    @else
        <p>Sign in with your existing Linkadi account to get started.</p>
    @endif

    <p class="cta-wrap" style="text-align: center;">
        <a href="{{ route('login') }}" class="cta-button">Sign in to Linkadi</a>
    </p>

    <p class="muted">If you were not expecting this email, please contact us.</p>

    <p class="signoff">
        Best regards,<br>
        <strong>The Linkadi Team</strong>
    </p>
@endsection

@section('footer')
    <p><strong style="color: #111111;">Linkadi</strong></p>
    <p>{{ parse_url(config('app.url'), PHP_URL_HOST) ?: config('app.url') }}</p>
    <p>You received this email because you were assigned as the owner of a Linkadi event.</p>
@endsection
