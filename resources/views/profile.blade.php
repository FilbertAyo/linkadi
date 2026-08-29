<x-client-layout>
    <div class="pt-6">
        <div class="w-full space-y-6">
            <div class="bg-white shadow rounded-lg p-4 sm:p-6 xl:p-8 border border-gray-200">
                <h2 class="text-xl font-bold text-gray-900 mb-6"> {{ __('Profile Information') }} </h2>
                <div class="max-w-xl"> <livewire:profile.update-profile-information-form /> </div>
            </div>
            <div class="bg-white shadow rounded-lg p-4 sm:p-6 xl:p-8 border border-gray-200">
                <h2 class="text-xl font-bold text-gray-900 mb-2">Phone number</h2>
                <p class="mb-4 text-sm text-gray-500">
                    @if (auth()->user()->hasVerifiedPhone())
                        {{ auth()->user()->phone }}
                    @else
                        Add a verified phone number to sign in more easily.
                    @endif
                </p>
                <a href="{{ route('phone.verify') }}" class="text-sm font-medium text-brand-600 hover:underline">
                    {{ auth()->user()->hasVerifiedPhone() ? 'Change phone number' : 'Verify phone number' }}
                </a>
            </div>
            {{-- <div class="bg-white shadow rounded-lg p-4 sm:p-6 xl:p-8 border border-gray-200">
                <h2 class="text-xl font-bold text-gray-900 mb-6"> {{ __('Update Password') }} </h2>
                <div class="max-w-xl"> <livewire:profile.update-password-form /> </div>
            </div> --}}
          
        </div>
    </div>
</x-client-layout>