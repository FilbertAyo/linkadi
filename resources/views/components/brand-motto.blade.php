@props([
    'as' => 'p',
])

<{{ $as }} {{ $attributes->class(['text-sm font-semibold uppercase tracking-[0.22em] text-brand-600']) }}>
    {{ config('seo.motto') }}
</{{ $as }}>
