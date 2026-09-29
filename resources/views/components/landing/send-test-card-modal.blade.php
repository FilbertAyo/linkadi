<dialog
    id="send-test-card-modal"
    class="landing-modal"
    aria-labelledby="send-test-card-title"
    data-send-test-card
>
    <div class="landing-modal-header">
        <h2 id="send-test-card-title" class="landing-modal-title">Send a test card</h2>
        <button type="button" class="landing-modal-close" data-send-test-card-close aria-label="Close">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <div class="landing-modal-body" data-send-test-card-form>
       
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            Tutakutumia mfano wa mwaliko kupitia SMS. Ikiwa namba hii ipo WhatsApp, utaupata pia kupitia WhatsApp.
       </p>
        <form id="send-test-card-form" class="space-y-4" novalidate data-action="{{ route('test-card.store') }}">
            <div>
                <label for="test-card-name" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Name</label>
                <input
                    type="text"
                    id="test-card-name"
                    name="name"
                    autocomplete="name"
                    required
                    maxlength="40"
                    class="admin-input"
                    placeholder="Your name"
                />
                <p class="mt-1 hidden text-sm text-red-600" data-error-for="name"></p>
            </div>
            <div>
                <label for="test-card-phone" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Phone number</label>
                <input
                    type="tel"
                    id="test-card-phone"
                    name="phone"
                    autocomplete="tel"
                    inputmode="numeric"
                    required
                    class="admin-input"
                    placeholder="07XXXXXXXX"
                />
                <p class="mt-1 hidden text-sm text-red-600" data-error-for="phone"></p>
            </div>
            <button type="submit" class="landing-btn-primary mt-2 w-full gap-2" data-send-test-card-submit>
                <span class="landing-spinner hidden" data-spinner aria-hidden="true"></span>
                <span data-label>Send</span>
            </button>
        </form>
    </div>

    <div class="landing-modal-success hidden" data-send-test-card-success>
        <div class="landing-modal-success-icon" aria-hidden="true">
            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
        </div>
        <p class="mt-4 text-xl font-semibold text-gray-900 dark:text-white">Sent</p>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            A sample invitation is on its way by SMS, and on WhatsApp if that number is registered.
        </p>
        <button type="button" class="landing-btn-secondary mt-6 w-full" data-send-test-card-close>
            Close
        </button>
    </div>
</dialog>
