<button
    type="submit"
    {{ $attributes->merge(['class' => 'inline-flex items-center justify-center gap-2 px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-500 active:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition ease-in-out duration-150 disabled:opacity-75 disabled:cursor-not-allowed']) }}
    wire:loading.attr="disabled"
    wire:loading.class="opacity-75 cursor-not-allowed"
>
    <span wire:loading.remove class="inline-flex items-center gap-2">
        {{ $slot }}
    </span>
    <span wire:loading class="inline-flex items-center gap-2">
     
        Processing...
    </span>
</button>
