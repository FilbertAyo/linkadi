@extends('emails.layout')

@section('title', 'Subscription Expiry Reminder')
@section('header_title', 'Your Linkadi subscription is ending soon')

@section('content')
    <h2>Hi {{ $profile->user?->name ?? 'there' }},</h2>

    <p>Your Linkadi profile subscription is coming to an end soon.</p>

    <table class="info-table" role="presentation">
        <tr>
            <th>Profile</th>
            <td>{{ $profile->profile_name ?? $profile->title ?? $profile->company ?? 'N/A' }}</td>
        </tr>
        <tr>
            <th>Expires</th>
            <td>{{ $profile->expires_at?->format('M d, Y') ?? 'N/A' }}</td>
        </tr>
        <tr>
            <th>Status</th>
            <td>{{ $profile->status ?? 'published' }}</td>
        </tr>
    </table>

    <p>Renew from your dashboard to keep your profile active.</p>

    <p class="cta-wrap" style="text-align: center;">
        <a href="{{ config('app.url') }}/dashboard" class="cta-button">Renew on dashboard</a>
    </p>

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
