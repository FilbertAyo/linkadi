@props(['type'])

@if($type instanceof \App\Enums\EventType)
<svg {{ $attributes->merge([
    'class' => 'shrink-0',
    'viewBox' => '0 0 24 24',
    'fill' => 'none',
    'xmlns' => 'http://www.w3.org/2000/svg',
    'aria-hidden' => 'true',
]) }} stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
    @switch($type)
        @case(\App\Enums\EventType::Wedding)
            <circle cx="8.75" cy="13" r="5.25"/>
            <circle cx="15.25" cy="13" r="5.25"/>
            @break
        @case(\App\Enums\EventType::Engagement)
            <path d="M12 2.75 14.15 6.4 12 8.15 9.85 6.4Z"/>
            <path d="M12 8.15v1.6"/>
            <circle cx="12" cy="15.5" r="5"/>
            @break
        @case(\App\Enums\EventType::SendOff)
            <path d="M2.75 12.25 21.25 4.75 14.5 21.25 12.25 13.75 2.75 12.25Z"/>
            <path d="M12.25 13.75 21.25 4.75"/>
            @break
        @case(\App\Enums\EventType::Memorial)
            <path d="M12 3.25c1.6 2.2 2.5 3.7 2.5 5.4A2.5 2.5 0 0 1 12 11.15 2.5 2.5 0 0 1 9.5 8.65c0-1.7.9-3.2 2.5-5.4Z"/>
            <path d="M8.5 13.25h7v6.5H8.5z"/>
            <path d="M7.25 19.75h9.5"/>
            @break
        @case(\App\Enums\EventType::Birthday)
            <path d="M12 7.5v3"/>
            <path d="M12 4.75c.7.9.9 1.6.9 2.25a.9.9 0 1 1-1.8 0c0-.65.2-1.35.9-2.25Z"/>
            <path d="M5.5 13.25h13v6.5H5.5z"/>
            <path d="M5.5 16.5h13"/>
            @break
        @case(\App\Enums\EventType::Anniversary)
            <path d="M12 20.25S4.75 15.1 4.75 9.9A3.9 3.9 0 0 1 12 7.4a3.9 3.9 0 0 1 7.25 2.5c0 5.2-7.25 10.35-7.25 10.35Z"/>
            @break
        @case(\App\Enums\EventType::Graduation)
            <path d="M3.5 10.25 12 6.25l8.5 4-8.5 4-8.5-4Z"/>
            <path d="M7.25 12.25v4.2c0 .2 2.1 2.3 4.75 2.3s4.75-2.1 4.75-2.3v-4.2"/>
            <path d="M20.5 10.5v5.25"/>
            @break
        @case(\App\Enums\EventType::Baptism)
            <path d="M12 3.5c2.4 3.4 5.25 6.05 5.25 9.15A5.25 5.25 0 0 1 12 17.9a5.25 5.25 0 0 1-5.25-5.25C6.75 9.55 9.6 6.9 12 3.5Z"/>
            @break
        @case(\App\Enums\EventType::PriestlyAnniversary)
            <path d="M12 3.5v17"/>
            <path d="M7.25 8.5h9.5"/>
            @break
        @case(\App\Enums\EventType::Corporate)
            <path d="M4.75 8.75h14.5v10.5H4.75z"/>
            <path d="M9.25 8.75V6.5A1.75 1.75 0 0 1 11 4.75h2a1.75 1.75 0 0 1 1.75 1.75v2.25"/>
            <path d="M4.75 13.25h14.5"/>
            @break
        @default
            <path d="M16.5 20.25v-1.7a3.25 3.25 0 0 0-3.25-3.25h-6.5A3.25 3.25 0 0 0 3.5 18.55v1.7"/>
            <circle cx="9.75" cy="8.25" r="3"/>
            <path d="M20.5 20.25v-1.7a3.25 3.25 0 0 0-2.45-3.15"/>
            <path d="M16.5 5.2a3 3 0 0 1 0 5.85"/>
    @endswitch
</svg>
@endif
