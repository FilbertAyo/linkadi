@extends('emails.layout')

@section('title', 'Administration verification code')
@section('header_title', 'Linkadi Administration')

@section('content')
    <h2>Verification code</h2>
    <p>Use this code to finish signing in to Linkadi Administration. It expires in {{ $ttlMinutes }} minutes.</p>
    <div class="panel" style="text-align: center; letter-spacing: 0.35em; font-size: 28px; font-weight: 700;">
        {{ $code }}
    </div>
    <p>If you did not try to sign in, you can ignore this email.</p>
@endsection
