@extends('layouts.landing')

@section('title', 'Privacy Policy - Linkadi')

@section('meta_description', 'Linkadi Privacy Policy. How we collect, use, and protect your personal information.')

@section('body_class', 'bg-gray-50')

@section('content')
    <section class="bg-gray-50 pt-20 lg:pt-0">
        <div class="max-w-screen-xl px-4 pt-0 pb-8 mx-auto lg:py-24 lg:px-6">
            <h1 class="text-3xl font-bold text-gray-900 md:text-4xl">Privacy Policy</h1>
            <p class="mt-2 text-gray-500">Last updated: {{ now()->format('F j, Y') }}</p>

            <div class="mt-10 text-gray-700 prose prose-gray max-w-none">
                @if(!empty($content))
                    {!! nl2br(e($content)) !!}
                @else
                    <p class="text-sm text-gray-500">
                        Privacy Policy content has not been configured yet. Please ask an administrator to update it in the admin settings panel.
                    </p>
                @endif
            </div>
        </div>
    </section>
@endsection
