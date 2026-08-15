@extends('layouts.landing')

@section('title', 'Contact Us - Linkadi')

@section('meta_description', 'Get in touch with Linkadi. Have questions about NFC cards or event services? Reach out — we are happy to help.')

@push('meta')
    <meta property="og:title" content="Contact Us - Linkadi">
    <meta property="og:site_name" content="Linkadi">
    <meta property="og:url" content="{{ url('/contact') }}">
    <meta property="og:description" content="Have questions about NFC cards or event services? Reach out — we are happy to help.">
    <meta property="og:type" content="website">
@endpush

@section('content')
    <x-landing.contact />
@endsection
