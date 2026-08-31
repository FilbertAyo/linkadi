@props(['event', 'alt' => null, 'preload' => 'auto'])

@if($event->poster_url)
    @if($event->posterIsVideo())
        {{-- Plays like an animated poster: no controls, silent, endless loop. --}}
        <video {{ $attributes }}
               src="{{ $event->poster_url }}"
               autoplay
               loop
               muted
               playsinline
               preload="{{ $preload }}"
               disablepictureinpicture
               tabindex="-1"
               aria-hidden="true"></video>
    @else
        <img {{ $attributes }} src="{{ $event->poster_url }}" alt="{{ $alt ?? $event->title }}">
    @endif
@endif
