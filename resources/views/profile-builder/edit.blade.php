<x-client-layout>
    <div class="pt-6">
        <livewire:profile.profile-builder-form :profileId="$profile->id" />
    </div>

    @push('scripts')
        @vite(['resources/js/company-location-picker.js'])
    @endpush
</x-client-layout>
