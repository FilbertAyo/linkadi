@props(['padding' => true])

<div {{ $attributes->merge(['class' => 'landing-card' . ($padding ? ' p-6' : '')]) }}>
    {{ $slot }}
</div>
