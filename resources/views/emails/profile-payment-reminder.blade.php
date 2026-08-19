@extends('emails.layout')

@section('title', 'Payment Reminder')
@section('header_title', 'Your Linkadi profile payment is pending')

@section('content')
    <h2>Hi {{ $profile->user?->name ?? 'there' }},</h2>

    <p>This is a reminder that your Linkadi profile payment is still pending.</p>

    <table class="info-table" role="presentation">
        <tr>
            <th>Profile</th>
            <td>{{ $profile->profile_name ?? $profile->title ?? $profile->company ?? 'N/A' }}</td>
        </tr>
        <tr>
            <th>Status</th>
            <td>{{ $profile->status ?? 'pending_payment' }}</td>
        </tr>
    </table>

    <p>Complete payment from your account to keep your profile active.</p>

    <p class="cta-wrap" style="text-align: center;">
        @if($profile->order)
            <a href="{{ route('dashboard.orders.payment', $profile->order) }}" class="cta-button">Pay now</a>
            &nbsp;
            <a href="{{ config('app.url') }}/dashboard" class="cta-button-outline">Go to dashboard</a>
        @else
            <a href="{{ config('app.url') }}/dashboard" class="cta-button">Go to dashboard</a>
        @endif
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
