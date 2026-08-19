@extends('emails.layout')

@section('title', 'New Contact Message')
@section('header_title', 'New contact message')

@section('content')
    <h2>New contact message</h2>

    <table class="info-table" role="presentation">
        <tr>
            <th>From</th>
            <td>{{ $email }}</td>
        </tr>
        <tr>
            <th>Service</th>
            <td>{{ $service->label() }}</td>
        </tr>
        <tr>
            <th>Subject</th>
            <td>{{ $subjectLine }}</td>
        </tr>
    </table>

    <div class="panel">
        <p style="white-space: pre-wrap;">{{ $messageBody }}</p>
    </div>
@endsection
