@extends('emails.layout')

@section('title', 'Subscription Expiry Reminder')
@section('header_title', 'Subscription Expiry Reminder - Linkadi')

@section('content')
    <h2>Hi {{ $profile->user?->name ?? 'there' }},</h2>

    <p>Your Linkadi profile subscription is coming to an end soon.</p>

    <div class="divider"></div>

    <table class="info-table">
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

    <p style="margin-top: 20px;">
        To keep your profile active, please renew your subscription from your dashboard.
    </p>

    <p style="text-align: center;">
        <a href="{{ config('app.url') }}/dashboard" class="cta-button">Renew on Dashboard</a>
    </p>

    <p style="margin-top: 30px;">
        Best regards,<br>
        <strong>The Linkadi Team</strong>
    </p>
@endsection

@section('footer')
    <p><strong>Linkadi</strong></p>
    <p>{{ config('app.url') }}</p>
    <p style="margin-top: 15px;">
        <small>This is an automated reminder email.</small>
    </p>
@endsection

