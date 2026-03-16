<button
    type="submit"
    {{ $attributes->merge(['class' => 'text-white bg-brand-600 hover:bg-brand-700 focus:ring-4 focus:ring-brand-200 font-medium rounded-lg text-base px-5 py-3 w-full sm:w-auto text-center inline-flex items-center justify-center disabled:opacity-75 disabled:cursor-not-allowed']) }}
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
