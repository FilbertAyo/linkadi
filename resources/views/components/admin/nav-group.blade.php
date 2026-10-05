@props(['label', 'active' => false])

<div x-data="{ open: {{ $active ? 'true' : 'false' }} }">
    <button type="button" @click="open = !open" :aria-expanded="open.toString()" class="admin-nav-link flex w-full items-center justify-between {{ $active ? 'admin-nav-link-active' : '' }}">
        {{ $label }}
        <svg :class="open ? 'rotate-180' : ''" class="h-4 w-4 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
    </button>
    <div x-show="open" x-collapse class="ml-3 mt-1 space-y-1 border-l border-gray-200 pl-3 dark:border-neutral-800">
        {{ $slot }}
    </div>
</div>
