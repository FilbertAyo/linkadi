@extends('emails.layout')

@section('title', 'Event Package Request')
@section('header_title', 'New event package request')

@section('content')
    <h2>New event package request</h2>

    <table class="info-table" role="presentation">
        <tr>
            <th>Name</th>
            <td>{{ $serviceRequest->name }}</td>
        </tr>
        <tr>
            <th>Phone</th>
            <td>{{ $serviceRequest->phone }}</td>
        </tr>
        <tr>
            <th>Email</th>
            <td>{{ $serviceRequest->email ?: 'Not provided' }}</td>
        </tr>
        <tr>
            <th>Package</th>
            <td>{{ $serviceRequest->package_name }}</td>
        </tr>
    </table>
@endsection
