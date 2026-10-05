@extends('emails.layout')

@section('title', 'Test Card Sent')
@section('header_title', 'Someone requested a test card')

@section('content')
    <h2>Someone requested a test card</h2>

    <table class="info-table" role="presentation">
        <tr>
            <th>Name</th>
            <td>{{ $testCard->name }}</td>
        </tr>
        <tr>
            <th>Phone</th>
            <td>{{ $testCard->phone }}</td>
        </tr>
        @if($testCard->sampleInvitation?->event)
            <tr>
                <th>Sample card</th>
                <td>{{ $testCard->sampleInvitation->event->title }}</td>
            </tr>
        @endif
        <tr>
            <th>Sent via</th>
            <td>{{ implode(', ', $testCard->sentViaLabels()) ?: 'Not sent' }}</td>
        </tr>
        <tr>
            <th>Requested</th>
            <td>{{ ($testCard->sent_at ?? $testCard->created_at)?->timezone(config('app.timezone'))->format('d M Y, H:i') }}</td>
        </tr>
    </table>

    <div class="cta-wrap">
        <a href="{{ route('admin.event-settings.sample-cards.index') }}" class="cta-button">View sample cards</a>
    </div>
@endsection

@section('footer')
    <p>Linkadi — automated notification for administrators.</p>
@endsection
