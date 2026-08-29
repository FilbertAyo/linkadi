<dialog
    id="request-package-modal"
    class="landing-modal"
    aria-labelledby="request-package-title"
    data-request-package
>
    <div class="landing-modal-header">
        <h2 id="request-package-title" class="landing-modal-title">Request a package</h2>
        <button type="button" class="landing-modal-close" data-request-package-close aria-label="Close">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <div class="landing-modal-body" data-request-package-form>
        <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">
            Share your details and we will set up the
            <span class="font-medium text-gray-900 dark:text-white" data-request-package-name>package</span>
            for your event.
        </p>
        <form id="request-package-form" class="space-y-4" novalidate data-action="{{ route('package-request.store') }}">
            <input type="hidden" name="package" id="request-package-value" value="">
            <div>
                <label for="request-package-name" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Name</label>
                <input
                    type="text"
                    id="request-package-name"
                    name="name"
                    autocomplete="name"
                    required
                    maxlength="80"
                    class="admin-input"
                    placeholder="Your name"
                />
                <p class="mt-1 hidden text-sm text-red-600" data-error-for="name"></p>
            </div>
            <div>
                <label for="request-package-phone" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Phone number</label>
                <input
                    type="tel"
                    id="request-package-phone"
                    name="phone"
                    autocomplete="tel"
                    inputmode="numeric"
                    required
                    class="admin-input"
                    placeholder="07XXXXXXXX"
                />
                <p class="mt-1 hidden text-sm text-red-600" data-error-for="phone"></p>
            </div>
            <div>
                <label for="request-package-email" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Email (optional)</label>
                <input
                    type="email"
                    id="request-package-email"
                    name="email"
                    autocomplete="email"
                    maxlength="120"
                    class="admin-input"
                    placeholder="you@example.com"
                />
                <p class="mt-1 hidden text-sm text-red-600" data-error-for="email"></p>
            </div>
            <button type="submit" class="landing-btn-primary mt-2 w-full gap-2" data-request-package-submit>
                <span class="landing-spinner hidden" data-spinner aria-hidden="true"></span>
                <span data-label>Send request</span>
            </button>
        </form>
    </div>

    <div class="landing-modal-success hidden" data-request-package-success>
        <div class="landing-modal-success-icon" aria-hidden="true">
            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
        </div>
        <p class="mt-4 text-xl font-semibold text-gray-900 dark:text-white">Message sent</p>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            We will get back to you soon.
        </p>
        <button type="button" class="landing-btn-secondary mt-6 w-full" data-request-package-close>
            Close
        </button>
    </div>
</dialog>
