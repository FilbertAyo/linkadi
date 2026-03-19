@extends('emails.layout')

@section('title', 'Draft Profile Reminder')
@section('header_title', 'Draft Reminder - Linkadi')

@section('content')
    <h2>Hi {{ $profile->user?->name ?? 'there' }},</h2>

    <p>We noticed your Linkadi profile is still saved as a <strong>Draft</strong>.</p>

    <div class="divider"></div>

    <table class="info-table">
        <tr>
            <th>Profile</th>
            <td>{{ $profile->profile_name ?? $profile->title ?? $profile->company ?? 'N/A' }}</td>
        </tr>
        <tr>
            <th>Status</th>
            <td>Draft</td>
        </tr>
    </table>

    <p style="margin-top: 20px;">
        Please continue from where you left off, and when you are ready you can order your NFC card so you can share your profile easily.
        We included a couple of helpful links below.
    </p>

    <p style="text-align: center;">
        <a href="{{ config('app.url') }}/dashboard" class="cta-button">Continue Profile</a>
        <a href="{{ config('app.url') }}/dashboard/cards/packages" class="cta-button" style="margin-left: 8px;">Order NFC Cards</a>
    </p>

    <p style="margin-top: 30px;">
        If you have any questions, just reply to this email—we are happy to help.
    </p>

    <p style="margin-top: 20px;">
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

