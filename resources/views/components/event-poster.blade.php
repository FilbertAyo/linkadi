@props(['event', 'alt' => null, 'preload' => 'auto'])

{{-- Images only. Legacy video posters are ignored on public views. --}}
@if($event->hasImagePoster())
    <img {{ $attributes }} src="{{ $event->poster_url }}" alt="{{ $alt ?? $event->title }}">
@endif
