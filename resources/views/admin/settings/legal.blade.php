<x-admin-layout>
    <div class="pt-6">
        <div class="mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Legal & Policies</h1>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    Update the Privacy Policy and Terms of Service content stored in the database.
                </p>
            </div>
        </div>

        @if (session('success'))
            <div class="mb-4 rounded-md bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <div class="landing-card p-6">
            <form method="POST" action="{{ route('admin.settings.legal.update') }}" class="space-y-8">
                @csrf

            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                <div class="md:col-span-1">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Privacy Policy</h2>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        This content is shown on the public Privacy Policy page.
                    </p>
                </div>
                <div class="md:col-span-2">
                    <textarea
                        name="privacy"
                        id="privacy"
                        rows="10"
                        class="block w-full rounded-lg border border-gray-200 dark:border-neutral-700 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-brand-500 focus:ring-brand-500"
                    >{{ old('privacy', $privacy) }}</textarea>
                    @error('privacy')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                <div class="md:col-span-1">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Terms of Service</h2>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        This content is shown on the public Terms of Service page.
                    </p>
                </div>
                <div class="md:col-span-2">
                    <textarea
                        name="terms"
                        id="terms"
                        rows="10"
                        class="block w-full rounded-lg border border-gray-200 dark:border-neutral-700 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-brand-500 focus:ring-brand-500"
                    >{{ old('terms', $terms) }}</textarea>
                    @error('terms')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex items-start gap-3">
                <div class="flex h-5 items-center">
                    <input
                        id="notify_users"
                        name="notify_users"
                        type="checkbox"
                        value="1"
                        @checked(old('notify_users'))
                        class="h-4 w-4 rounded border-gray-200 dark:border-neutral-700 text-brand-600 focus:ring-brand-500"
                    >
                </div>
                <div class="text-sm">
                    <label for="notify_users" class="font-medium text-gray-900">Send notification email</label>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        When checked, all client users will receive an email about the legal updates after saving.
                    </p>
                </div>
            </div>

            <div class="flex items-start gap-3">
                <div class="flex h-5 items-center">
                    <input
                        id="dry_run"
                        name="dry_run"
                        type="checkbox"
                        value="1"
                        @checked(old('dry_run'))
                        class="h-4 w-4 rounded border-gray-200 dark:border-neutral-700 text-brand-600 focus:ring-brand-500"
                    >
                </div>
                <div class="text-sm">
                    <label for="dry_run" class="font-medium text-gray-900">Preview only (no emails sent)</label>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        When checked together with the send option, the page will show how many client users would receive the email, but it won't actually send it.
                    </p>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-3 pt-4 border-t border-gray-200 dark:border-neutral-800">
                <a href="{{ route('admin.dashboard') }}" class="text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:text-gray-300">
                    Cancel
                </a>
                <button
                    type="submit"
                    class="inline-flex items-center rounded-lg border border-transparent bg-brand-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2"
                >
                    Save settings
                </button>
            </div>
            </form>
        </div>
    </div>
</x-admin-layout>

