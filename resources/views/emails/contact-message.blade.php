@extends('emails.layout')

@section('header_title', 'New Contact Message')

@section('content')
    <p><strong>From:</strong> {{ $email }}</p>
    <p><strong>Service:</strong> {{ $service->label() }}</p>
    <p><strong>Subject:</strong> {{ $subjectLine }}</p>
    <hr style="border: none; border-top: 1px solid #e5e7eb; margin: 20px 0;">
    <p style="white-space: pre-wrap;">{{ $messageBody }}</p>
@endsection
