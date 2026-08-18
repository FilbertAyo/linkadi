<x-admin-layout>
    <div class="pt-6">
        <div class="mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Settings</h1>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    Manage core platform configuration and access legal documents.
                </p>
            </div>
        </div>

        @if (session('success'))
            <div class="mb-4 rounded-md bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <div class="space-y-6">
            <!-- General settings card -->
            <div class="landing-card p-6">
                <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">
                    @csrf

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                        <div class="md:col-span-1">
                            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Platform Version</h2>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Optional version label for internal reference (e.g. release notes or admin footer).
                            </p>
                        </div>
                        <div class="md:col-span-2">
                            <input
                                type="text"
                                name="platform_version"
                                id="platform_version"
                                value="{{ old('platform_version', $version) }}"
                                class="block w-full rounded-lg border border-gray-200 dark:border-neutral-700 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-brand-500 focus:ring-brand-500"
                                placeholder="e.g. 1.0.0"
                            >
                            @error('platform_version')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-end gap-3 pt-4 border-t border-gray-200 dark:border-neutral-800">
                        <button
                            type="submit"
                            class="inline-flex items-center rounded-lg border border-transparent bg-brand-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2"
                        >
                            Save general settings
                        </button>
                    </div>
                </form>
            </div>

            <!-- Legal settings card -->
            <div class="landing-card p-6 flex flex-col md:flex-row gap-4">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Legal & Policies</h2>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Edit the Privacy Policy and Terms of Service shown on public pages and during registration.
                    </p>
                </div>
                <div class="flex gap-3">
                 
                    <a
                        href="{{ route('admin.settings.legal.edit') }}"
                        class="inline-flex items-center rounded-lg border border-gray-200 dark:border-neutral-700 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 dark:hover:bg-neutral-900"
                    >
                        Manage legal content
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>

