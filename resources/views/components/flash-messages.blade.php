@props(['position' => 'top-right'])

@php
    $positionClass = match ($position) {
        'top-left' => 'top-4 left-4',
        'bottom-right' => 'bottom-4 right-4',
        'bottom-left' => 'bottom-4 left-4',
        default => 'top-4 right-4',
    };

    $enter = 'transform transition ease-out duration-300';
    $enterStart = 'opacity-0 -translate-y-3';
    $enterEnd = 'opacity-100 translate-y-0';
    $leave = 'transform transition ease-in duration-200';
    $leaveStart = 'opacity-100 translate-y-0';
    $leaveEnd = 'opacity-0 -translate-y-3';
@endphp

{{-- Flash Messages Component --}}
<div x-data="flashMessages()"
     x-cloak
     @flash-message.window="addMessage($event.detail)"
     class="pointer-events-none fixed z-[100] {{ $positionClass }} w-[min(100vw-2rem,28rem)] space-y-3">

    {{-- Success Message --}}
    @if (session('success'))
        <div x-data="{ show: false }"
             x-show="show"
             x-cloak
             x-transition:enter="{{ $enter }}"
             x-transition:enter-start="{{ $enterStart }}"
             x-transition:enter-end="{{ $enterEnd }}"
             x-transition:leave="{{ $leave }}"
             x-transition:leave-start="{{ $leaveStart }}"
             x-transition:leave-end="{{ $leaveEnd }}"
             x-init="$nextTick(() => { show = true; setTimeout(() => show = false, 5000) })"
             class="pointer-events-auto flex items-center p-4 text-sm text-green-800 border border-green-300 rounded-lg bg-green-50 dark:bg-gray-800 dark:text-green-400 dark:border-green-800 shadow-lg"
             role="alert">
            <svg class="flex-shrink-0 inline w-5 h-5 mr-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 20 20">
                <path d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5Zm3.707 8.207-4 4a1 1 0 0 1-1.414 0l-2-2a1 1 0 0 1 1.414-1.414L9 10.586l3.293-3.293a1 1 0 0 1 1.414 1.414Z"/>
            </svg>
            <div class="flex-1">
                <span class="font-medium">Success!</span> {{ session('success') }}
            </div>
            <button @click="show = false"
                    type="button"
                    class="ml-auto -mx-1.5 -my-1.5 bg-green-50 text-green-500 rounded-lg focus:ring-2 focus:ring-green-400 p-1.5 hover:bg-green-200 inline-flex items-center justify-center h-8 w-8 dark:bg-gray-800 dark:text-green-400 dark:hover:bg-gray-700"
                    aria-label="Close">
                <span class="sr-only">Close</span>
                <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6"/>
                </svg>
            </button>
        </div>
    @endif

    {{-- Error Message --}}
    @if (session('error'))
        <div x-data="{ show: false }"
             x-show="show"
             x-cloak
             x-transition:enter="{{ $enter }}"
             x-transition:enter-start="{{ $enterStart }}"
             x-transition:enter-end="{{ $enterEnd }}"
             x-transition:leave="{{ $leave }}"
             x-transition:leave-start="{{ $leaveStart }}"
             x-transition:leave-end="{{ $leaveEnd }}"
             x-init="$nextTick(() => { show = true; setTimeout(() => show = false, 7000) })"
             class="pointer-events-auto flex items-center p-4 text-sm text-red-800 border border-red-300 rounded-lg bg-red-50 dark:bg-gray-800 dark:text-red-400 dark:border-red-800 shadow-lg"
             role="alert">
            <svg class="flex-shrink-0 inline w-5 h-5 mr-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 20 20">
                <path d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5Zm3.707 11.793a1 1 0 1 1-1.414 1.414L10 11.414l-2.293 2.293a1 1 0 0 1-1.414-1.414L8.586 10 6.293 7.707a1 1 0 0 1 1.414-1.414L10 8.586l2.293-2.293a1 1 0 0 1 1.414 1.414L11.414 10l2.293 2.293Z"/>
            </svg>
            <div class="flex-1">
                <span class="font-medium">Error!</span> {{ session('error') }}
            </div>
            <button @click="show = false"
                    type="button"
                    class="ml-auto -mx-1.5 -my-1.5 bg-red-50 text-red-500 rounded-lg focus:ring-2 focus:ring-red-400 p-1.5 hover:bg-red-200 inline-flex items-center justify-center h-8 w-8 dark:bg-gray-800 dark:text-red-400 dark:hover:bg-gray-700"
                    aria-label="Close">
                <span class="sr-only">Close</span>
                <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6"/>
                </svg>
            </button>
        </div>
    @endif

    {{-- Warning Message --}}
    @if (session('warning'))
        <div x-data="{ show: false }"
             x-show="show"
             x-cloak
             x-transition:enter="{{ $enter }}"
             x-transition:enter-start="{{ $enterStart }}"
             x-transition:enter-end="{{ $enterEnd }}"
             x-transition:leave="{{ $leave }}"
             x-transition:leave-start="{{ $leaveStart }}"
             x-transition:leave-end="{{ $leaveEnd }}"
             x-init="$nextTick(() => { show = true; setTimeout(() => show = false, 6000) })"
             class="pointer-events-auto flex items-center p-4 text-sm text-yellow-800 border border-yellow-300 rounded-lg bg-yellow-50 dark:bg-gray-800 dark:text-yellow-400 dark:border-yellow-800 shadow-lg"
             role="alert">
            <svg class="flex-shrink-0 inline w-5 h-5 mr-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 20 20">
                <path d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5ZM10 15a1 1 0 1 1 0-2 1 1 0 0 1 0 2Zm1-4a1 1 0 0 1-2 0V6a1 1 0 0 1 2 0v5Z"/>
            </svg>
            <div class="flex-1">
                <span class="font-medium">Warning!</span> {{ session('warning') }}
            </div>
            <button @click="show = false"
                    type="button"
                    class="ml-auto -mx-1.5 -my-1.5 bg-yellow-50 text-yellow-500 rounded-lg focus:ring-2 focus:ring-yellow-400 p-1.5 hover:bg-yellow-200 inline-flex items-center justify-center h-8 w-8 dark:bg-gray-800 dark:text-yellow-400 dark:hover:bg-gray-700"
                    aria-label="Close">
                <span class="sr-only">Close</span>
                <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6"/>
                </svg>
            </button>
        </div>
    @endif

    {{-- Info Message --}}
    @if (session('info'))
        <div x-data="{ show: false }"
             x-show="show"
             x-cloak
             x-transition:enter="{{ $enter }}"
             x-transition:enter-start="{{ $enterStart }}"
             x-transition:enter-end="{{ $enterEnd }}"
             x-transition:leave="{{ $leave }}"
             x-transition:leave-start="{{ $leaveStart }}"
             x-transition:leave-end="{{ $leaveEnd }}"
             x-init="$nextTick(() => { show = true; setTimeout(() => show = false, 5000) })"
             class="pointer-events-auto flex items-center p-4 text-sm text-blue-800 border border-blue-300 rounded-lg bg-blue-50 dark:bg-gray-800 dark:text-blue-400 dark:border-blue-800 shadow-lg"
             role="alert">
            <svg class="flex-shrink-0 inline w-5 h-5 mr-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 20 20">
                <path d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5ZM9.5 4a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM12 15H8a1 1 0 0 1 0-2h1v-3H8a1 1 0 0 1 0-2h2a1 1 0 0 1 1 1v4h1a1 1 0 0 1 0 2Z"/>
            </svg>
            <div class="flex-1">
                <span class="font-medium">Info!</span> {{ session('info') }}
            </div>
            <button @click="show = false"
                    type="button"
                    class="ml-auto -mx-1.5 -my-1.5 bg-blue-50 text-blue-500 rounded-lg focus:ring-2 focus:ring-blue-400 p-1.5 hover:bg-blue-200 inline-flex items-center justify-center h-8 w-8 dark:bg-gray-800 dark:text-blue-400 dark:hover:bg-gray-700"
                    aria-label="Close">
                <span class="sr-only">Close</span>
                <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6"/>
                </svg>
            </button>
        </div>
    @endif

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div x-data="{ show: false }"
             x-show="show"
             x-cloak
             x-transition:enter="{{ $enter }}"
             x-transition:enter-start="{{ $enterStart }}"
             x-transition:enter-end="{{ $enterEnd }}"
             x-transition:leave="{{ $leave }}"
             x-transition:leave-start="{{ $leaveStart }}"
             x-transition:leave-end="{{ $leaveEnd }}"
             x-init="$nextTick(() => { show = true })"
             class="pointer-events-auto flex flex-col p-4 text-sm text-red-800 border border-red-300 rounded-lg bg-red-50 dark:bg-gray-800 dark:text-red-400 dark:border-red-800 shadow-lg"
             role="alert">
            <div class="flex items-center mb-2">
                <svg class="flex-shrink-0 inline w-5 h-5 mr-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5Zm3.707 11.793a1 1 0 1 1-1.414 1.414L10 11.414l-2.293 2.293a1 1 0 0 1-1.414-1.414L8.586 10 6.293 7.707a1 1 0 0 1 1.414-1.414L10 8.586l2.293-2.293a1 1 0 0 1 1.414 1.414L11.414 10l2.293 2.293Z"/>
                </svg>
                <div class="flex-1">
                    <span class="font-medium">Validation Errors!</span>
                </div>
                <button @click="show = false"
                        type="button"
                        class="ml-auto -mx-1.5 -my-1.5 bg-red-50 text-red-500 rounded-lg focus:ring-2 focus:ring-red-400 p-1.5 hover:bg-red-200 inline-flex items-center justify-center h-8 w-8 dark:bg-gray-800 dark:text-red-400 dark:hover:bg-gray-700"
                        aria-label="Close">
                    <span class="sr-only">Close</span>
                    <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6"/>
                    </svg>
                </button>
            </div>
            <ul class="list-disc list-inside space-y-1 ml-8">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Dynamic Messages Container --}}
    <template x-for="(message, index) in messages" :key="index">
        <div x-show="message.show"
             x-transition:enter="{{ $enter }}"
             x-transition:enter-start="{{ $enterStart }}"
             x-transition:enter-end="{{ $enterEnd }}"
             x-transition:leave="{{ $leave }}"
             x-transition:leave-start="{{ $leaveStart }}"
             x-transition:leave-end="{{ $leaveEnd }}"
             :class="{
                'text-green-800 border-green-300 bg-green-50 dark:text-green-400 dark:border-green-800': message.type === 'success',
                'text-red-800 border-red-300 bg-red-50 dark:text-red-400 dark:border-red-800': message.type === 'error',
                'text-yellow-800 border-yellow-300 bg-yellow-50 dark:text-yellow-400 dark:border-yellow-800': message.type === 'warning',
                'text-blue-800 border-blue-300 bg-blue-50 dark:text-blue-400 dark:border-blue-800': message.type === 'info'
             }"
             class="pointer-events-auto flex items-center p-4 text-sm border rounded-lg dark:bg-gray-800 shadow-lg"
             role="alert">
            <div class="flex-1" x-text="message.text"></div>
            <button @click="removeMessage(index)"
                    type="button"
                    class="ml-auto -mx-1.5 -my-1.5 rounded-lg focus:ring-2 p-1.5 inline-flex items-center justify-center h-8 w-8"
                    aria-label="Close">
                <span class="sr-only">Close</span>
                <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6"/>
                </svg>
            </button>
        </div>
    </template>
</div>

<script>
function flashMessages() {
    return {
        messages: [],

        addMessage(detail) {
            const message = {
                text: detail.message,
                type: detail.type || 'info',
                show: false
            };

            this.messages.push(message);

            this.$nextTick(() => {
                message.show = true;
            });

            const duration = detail.duration || (detail.type === 'error' ? 7000 : 5000);
            setTimeout(() => {
                const index = this.messages.indexOf(message);
                if (index > -1) {
                    this.removeMessage(index);
                }
            }, duration);
        },

        removeMessage(index) {
            this.messages[index].show = false;
            setTimeout(() => {
                this.messages.splice(index, 1);
            }, 300);
        }
    }
}
</script>
