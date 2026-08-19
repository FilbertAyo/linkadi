@extends('emails.layout')

@section('title', 'Draft Profile Reminder')
@section('header_title', 'Your Linkadi profile is still a draft')

@section('content')
    <h2>Hi {{ $profile->user?->name ?? 'there' }},</h2>

    <p>Your Linkadi profile is still saved as a <strong>draft</strong>.</p>

    <table class="info-table" role="presentation">
        <tr>
            <th>Profile</th>
            <td>{{ $profile->profile_name ?? $profile->title ?? $profile->company ?? 'N/A' }}</td>
        </tr>
        <tr>
            <th>Status</th>
            <td>Draft</td>
        </tr>
    </table>

    <p>Continue from where you left off. When you are ready, you can order an NFC card to share your profile easily.</p>

    <p class="cta-wrap" style="text-align: center;">
        <a href="{{ config('app.url') }}/dashboard" class="cta-button">Continue profile</a>
        &nbsp;
        <a href="{{ config('app.url') }}/dashboard/cards/packages" class="cta-button-outline">Order NFC cards</a>
    </p>

    <p class="muted">If you have any questions, just reply to this email.</p>

    <p class="signoff">
        Best regards,<br>
        <strong>The Linkadi Team</strong>
    </p>
@endsection

@section('footer')
    <p><strong style="color: #111111;">Linkadi</strong></p>
    <p>{{ parse_url(config('app.url'), PHP_URL_HOST) ?: config('app.url') }}</p>
    <p>This is an automated reminder email.</p>
@endsection
