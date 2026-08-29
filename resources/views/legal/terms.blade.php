@extends('layouts.landing')

@section('title')
Terms of Service | Linkadi
@endsection

@section('meta_description', 'Linkadi Terms of Service. Rules and guidelines for using our digital event invitations and NFC card platform.')

@section('content')
    <section class="pt-20 lg:pt-0">
        <div class="max-w-screen-xl px-4 pt-0 pb-8 mx-auto lg:py-24 lg:px-6">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white md:text-4xl">Terms of Service</h1>
            <p class="mt-2 text-gray-500 dark:text-gray-400">Last updated: {{ now()->format('F j, Y') }}</p>

            <div class="mt-10 text-gray-700 dark:text-gray-300 prose prose-gray dark:prose-invert max-w-none">
                @if(!empty($content))
                    {!! nl2br(e($content)) !!}
                @else
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Terms of Service content has not been configured yet. Please ask an administrator to update it in the admin settings panel.
                    </p>
                @endif
            </div>
          
        </div>
    </section>
@endsection
