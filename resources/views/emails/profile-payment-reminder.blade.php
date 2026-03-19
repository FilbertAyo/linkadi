@extends('emails.layout')

@section('title', 'Payment Reminder')
@section('header_title', 'Payment Reminder - Linkadi')

@section('content')
    <h2>Hi {{ $profile->user?->name ?? 'there' }},</h2>

    <p>This is a friendly reminder that your Linkadi profile payment is pending.</p>

    <div class="divider"></div>

    <table class="info-table">
        <tr>
            <th>Profile</th>
            <td>{{ $profile->profile_name ?? $profile->title ?? $profile->company ?? 'N/A' }}</td>
        </tr>
        <tr>
            <th>Status</th>
            <td>{{ $profile->status ?? 'pending_payment' }}</td>
        </tr>
    </table>

    <p style="margin-top: 20px;">
        Please log in to your account and complete the payment to keep your profile active.
    </p>

    <p style="text-align: center;">
        <a href="{{ config('app.url') }}/dashboard" class="cta-button">Go to Dashboard</a>
        @if($profile->order)
            <a href="{{ route('dashboard.orders.payment', $profile->order) }}" class="cta-button" style="margin-left: 8px;">Pay Now</a>
        @endif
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

