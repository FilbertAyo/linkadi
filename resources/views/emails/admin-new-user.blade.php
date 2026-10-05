@extends('emails.layout')

@section('title', 'New User Registered')
@section('header_title', 'New user registered')

@section('content')
    <h2>New user registered</h2>

    <table class="info-table" role="presentation">
        <tr>
            <th>Name</th>
            <td>{{ $user->name ?: 'Not set yet' }}</td>
        </tr>
        <tr>
            <th>Phone</th>
            <td>{{ $user->phone ?: 'Not provided' }}</td>
        </tr>
        <tr>
            <th>Email</th>
            <td>{{ $user->email ?: 'Not provided' }}</td>
        </tr>
        <tr>
            <th>Registered</th>
            <td>{{ $user->created_at?->timezone(config('app.timezone'))->format('d M Y, H:i') }}</td>
        </tr>
    </table>

    <div class="cta-wrap">
        <a href="{{ route('admin.users.show', $user) }}" class="cta-button">View user</a>
    </div>
@endsection

@section('footer')
    <p>Linkadi — automated notification for administrators.</p>
@endsection
