<?php

use App\Http\Controllers\Client\CardController;
use App\Http\Controllers\Client\OrderController;
use App\Http\Controllers\Client\SubscriptionController;
use App\Http\Controllers\EventsController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PublicProfileController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');

Route::get('/', [EventsController::class, 'index'])->name('welcome');
Route::get('/cards', [WelcomeController::class, 'index'])->name('cards');
Route::permanentRedirect('/events', '/')->name('events');
Route::get('/contact', [App\Http\Controllers\ContactController::class, 'index'])->name('contact');
Route::post('/contact', [App\Http\Controllers\ContactController::class, 'store'])->name('contact.store');
Route::post('/test-card', [App\Http\Controllers\TestCardController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('test-card.store');
Route::post('/package-request', [App\Http\Controllers\EventServiceRequestController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('package-request.store');
Route::get('privacy', [App\Http\Controllers\LegalController::class, 'privacy'])->name('privacy');
Route::get('terms', [App\Http\Controllers\LegalController::class, 'terms'])->name('terms');

Route::get('packages/{package:slug}', [PackageController::class, 'show'])
    ->name('packages.show');

Route::get('p/{slug}', [PublicProfileController::class, 'show'])
    ->name('profile.public');

Route::get('p/{slug}/vcard', [PublicProfileController::class, 'downloadVCard'])
    ->name('profile.vcard');

Route::get('/scanner-sw.js', function () {
    $path = public_path('js/scanner-sw.js');
    abort_unless(is_file($path), 404);

    return response(file_get_contents($path), 200, [
        'Content-Type' => 'application/javascript; charset=utf-8',
        'Service-Worker-Allowed' => '/',
        'Cache-Control' => 'no-cache',
    ]);
})->name('scanner.sw');

// Public event invitation & story pages
Route::get('g/{inviteCode}', [App\Http\Controllers\Public\InvitationController::class, 'showByCode'])
    ->where('inviteCode', '[A-Za-z0-9]+')
    ->middleware('throttle:60,1')
    ->name('invitation.short');
Route::get('g/{inviteCode}/poster.jpg', [App\Http\Controllers\Public\InvitationController::class, 'posterByCode'])
    ->where('inviteCode', '[A-Za-z0-9]+')
    ->middleware('throttle:60,1')
    ->name('invitation.short.poster');
Route::get('g/{inviteCode}/card.jpg', [App\Http\Controllers\Public\InvitationController::class, 'cardByCode'])
    ->where('inviteCode', '[A-Za-z0-9]+')
    ->middleware('throttle:60,1')
    ->name('invitation.short.card');
Route::post('g/{inviteCode}/rsvp', [App\Http\Controllers\Public\InvitationController::class, 'rsvpByCode'])
    ->where('inviteCode', '[A-Za-z0-9]+')
    ->middleware('throttle:10,1')
    ->name('invitation.short.rsvp');
Route::get('g/{inviteCode}/status', [App\Http\Controllers\Public\InvitationController::class, 'statusByCode'])
    ->where('inviteCode', '[A-Za-z0-9]+')
    ->middleware('throttle:120,1')
    ->name('invitation.short.status');
Route::get('g/{inviteCode}/calendar.ics', [App\Http\Controllers\Public\InvitationController::class, 'calendarByCode'])
    ->where('inviteCode', '[A-Za-z0-9]+')
    ->middleware('throttle:30,1')
    ->name('invitation.short.ics');
Route::get('i/{event:slug}', [App\Http\Controllers\Public\InvitationController::class, 'show'])
    ->name('invitation.show');
Route::post('i/{event:slug}/rsvp', [App\Http\Controllers\Public\InvitationController::class, 'rsvp'])
    ->middleware('throttle:10,1')
    ->name('invitation.rsvp');
Route::get('e/{event:slug}', [App\Http\Controllers\Public\EventStoryController::class, 'show'])
    ->name('event.story');

// Dashboard routes - protected with auth
Route::middleware(['auth', 'phone.verified', 'name.present'])->prefix('dashboard')->name('dashboard.')->group(function () {
    // Cards & Packages
    Route::prefix('cards')->name('cards.')->group(function () {
        Route::get('/packages', [CardController::class, 'packages'])
            ->name('packages');
        Route::get('/checkout/{package:slug}', [CardController::class, 'checkout'])
            ->name('checkout');
        Route::post('/order', [CardController::class, 'store'])
            ->name('store');
    });

    // Orders
    Route::prefix('orders')->name('orders.')->group(function () {
        Route::get('/', [OrderController::class, 'index'])
            ->name('index');
        Route::get('/{order}', [OrderController::class, 'show'])
            ->name('show');
        Route::get('/{order}/payment', [OrderController::class, 'payment'])
            ->name('payment');
        Route::get('/{order}/payment-status', [OrderController::class, 'paymentStatus'])
            ->name('payment-status');
        Route::post('/{order}/process-payment', [OrderController::class, 'processPayment'])
            ->name('process-payment');
        Route::match(['get', 'post'], '/{order}/cancel-payment', [OrderController::class, 'cancelPayment'])
            ->name('cancel-payment');
    });

    // Subscriptions
    Route::prefix('subscriptions')->name('subscriptions.')->group(function () {
        Route::get('/', [SubscriptionController::class, 'index'])
            ->name('index');
        Route::get('/{profile}', [SubscriptionController::class, 'show'])
            ->name('show');
        Route::post('/{profile}/renew', [SubscriptionController::class, 'renew'])
            ->name('renew');
        Route::post('/bulk-renew', [SubscriptionController::class, 'bulkRenew'])
            ->name('bulk-renew');
    });

    Route::view('/help', 'client.help.index')->name('help');

    Route::prefix('events')->name('events.')->group(function () {
        Route::get('managed', [App\Http\Controllers\Admin\EventController::class, 'managed'])
            ->name('managed');
        require __DIR__.'/event-workspace.php';
    });
});

Route::get('dashboard', [App\Http\Controllers\DashboardController::class, 'index'])
    ->middleware(['auth', 'verified', 'phone.verified', 'name.present'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth', 'phone.verified', 'name.present'])
    ->name('profile');

// Profile Builder routes - CRUD style
Route::prefix('profile/builder')->name('profile.builder.')->middleware(['auth', 'phone.verified', 'name.present'])->group(function () {
    Route::get('/', [App\Http\Controllers\ProfileBuilderController::class, 'index'])
        ->name('index');
    Route::get('/create', [App\Http\Controllers\ProfileBuilderController::class, 'create'])
        ->name('create');
    Route::get('/{id}/edit', [App\Http\Controllers\ProfileBuilderController::class, 'edit'])
        ->name('edit');
});

// Profile Package Selection routes
Route::middleware(['auth', 'phone.verified', 'name.present'])->group(function () {
    Route::get('profile/{profile}/select-package', [App\Http\Controllers\Client\ProfilePackageController::class, 'selectPackage'])
        ->name('profile.select-package');
    Route::get('profile/{profile}/order/{package}', [App\Http\Controllers\Client\ProfilePackageController::class, 'orderForm'])
        ->name('profile.order-form');
    Route::post('profile/{profile}/create-order', [App\Http\Controllers\Client\ProfilePackageController::class, 'createOrder'])
        ->name('profile.create-order');
});

// Profile publishing routes
Route::middleware(['auth', 'phone.verified', 'name.present'])->group(function () {
    Route::post('profile/publish', [App\Http\Controllers\ProfileController::class, 'publish'])
        ->name('profile.publish');
    Route::post('profile/unpublish', [App\Http\Controllers\ProfileController::class, 'unpublish'])
        ->name('profile.unpublish');

    // QR Code routes
    Route::get('profile/{slug}/qr/download', [App\Http\Controllers\QrCodeController::class, 'download'])
        ->name('profile.qr.download');
    Route::get('profile/{slug}/qr/card', [App\Http\Controllers\QrCodeController::class, 'generateCard'])
        ->name('profile.qr.card');
});

// Webhook routes (no auth - verified via signature/key)
Route::prefix('webhooks')->name('webhooks.')->group(function () {
    Route::post('/mpesa', [App\Http\Controllers\Webhook\PaymentWebhookController::class, 'mpesa'])
        ->middleware('throttle:60,1')
        ->name('mpesa');
    Route::post('/stripe', [App\Http\Controllers\Webhook\PaymentWebhookController::class, 'stripe'])
        ->middleware('throttle:60,1')
        ->name('stripe');
    Route::post('/zenopay', [App\Http\Controllers\Webhook\PaymentWebhookController::class, 'zenopay'])
        ->middleware('throttle:60,1')
        ->name('zenopay');
    Route::post('/twilio/whatsapp/inbound', [App\Http\Controllers\Webhook\TwilioWhatsAppWebhookController::class, 'inbound'])
        ->middleware('throttle:600,1')
        ->name('twilio.whatsapp.inbound');
    Route::post('/twilio/whatsapp/status', [App\Http\Controllers\Webhook\TwilioWhatsAppWebhookController::class, 'status'])
        ->middleware('throttle:600,1')
        ->name('twilio.whatsapp.status');
    Route::get('/meta/whatsapp', [App\Http\Controllers\Webhook\MetaWhatsAppWebhookController::class, 'verify'])
        ->middleware('throttle:60,1')
        ->name('meta.whatsapp.verify');
    Route::post('/meta/whatsapp', [App\Http\Controllers\Webhook\MetaWhatsAppWebhookController::class, 'handle'])
        ->middleware('throttle:600,1')
        ->name('meta.whatsapp.handle');
});

// Admin routes - protected with admin middleware and rate limiting
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\Admin\DashboardController::class, 'index'])
        ->name('dashboard');

    Route::resource('users', App\Http\Controllers\Admin\UserController::class);

    // Separate routes for admins and clients
    Route::get('/admins', [App\Http\Controllers\Admin\UserController::class, 'adminsIndex'])->name('admins.index');
    Route::put('/admins/email-otp', [App\Http\Controllers\Admin\UserController::class, 'updateEmailOtp'])->name('admins.email-otp.update');
    Route::get('/clients', [App\Http\Controllers\Admin\UserController::class, 'clientsIndex'])->name('clients.index');

    Route::resource('profiles', App\Http\Controllers\Admin\ProfileController::class)->except(['create', 'store']);

    // Profile email reminders
    Route::post('profiles/{profile}/remind-payment', [App\Http\Controllers\Admin\ProfileController::class, 'remindPayment'])
        ->name('profiles.remind-payment');
    Route::post('profiles/{profile}/remind-expiry', [App\Http\Controllers\Admin\ProfileController::class, 'remindExpiry'])
        ->name('profiles.remind-expiry');
    Route::post('profiles/{profile}/remind-draft', [App\Http\Controllers\Admin\ProfileController::class, 'remindDraft'])
        ->name('profiles.remind-draft');

    // Package management routes
    Route::resource('packages', App\Http\Controllers\Admin\PackageController::class);
    Route::post('packages/{package}/toggle-active', [App\Http\Controllers\Admin\PackageController::class, 'toggleActive'])
        ->name('packages.toggle-active');
    Route::post('packages/{package}/pricing-tiers', [App\Http\Controllers\Admin\PackageController::class, 'storePricingTier'])
        ->name('packages.pricing-tiers.store');
    Route::delete('packages/{package}/pricing-tiers/{tier}', [App\Http\Controllers\Admin\PackageController::class, 'destroyPricingTier'])
        ->name('packages.pricing-tiers.destroy');

    // Order management routes
    Route::get('orders', [App\Http\Controllers\Admin\OrderController::class, 'index'])
        ->name('orders.index');
    Route::get('orders/{order}', [App\Http\Controllers\Admin\OrderController::class, 'show'])
        ->name('orders.show');
    Route::patch('orders/{order}/status', [App\Http\Controllers\Admin\OrderController::class, 'updateStatus'])
        ->name('orders.update-status');
    Route::post('orders/{order}/mark-paid', [App\Http\Controllers\Admin\OrderController::class, 'markAsPaid'])
        ->name('orders.mark-paid');
    Route::post('orders/{order}/refund', [App\Http\Controllers\Admin\OrderController::class, 'refund'])
        ->name('orders.refund');

    // Payment transaction monitoring
    Route::get('transactions', [App\Http\Controllers\Admin\TransactionController::class, 'index'])
        ->name('transactions.index');

    // SMS balances and usage. Sends use the default service (Linkadi SMS unless changed), and fall back to the other when its credits reach zero.
    Route::get('sms', [App\Http\Controllers\Admin\SmsController::class, 'index'])
        ->name('sms.index');
    Route::post('sms/default-provider', [App\Http\Controllers\Admin\SmsController::class, 'updateDefaultProvider'])
        ->name('sms.default-provider');

    // Inventory (cards by color)
    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/cards', [App\Http\Controllers\Admin\InventoryCardController::class, 'index'])
            ->name('cards.index');
        Route::post('/cards', [App\Http\Controllers\Admin\InventoryCardController::class, 'store'])
            ->name('cards.store');
        Route::put('/cards/{card}', [App\Http\Controllers\Admin\InventoryCardController::class, 'update'])
            ->name('cards.update');

        // Assign inventory to staff
        Route::get('/assignments', [App\Http\Controllers\Admin\CardAssignmentController::class, 'index'])
            ->name('assignments.index');
        Route::get('/assignments/create', [App\Http\Controllers\Admin\CardAssignmentController::class, 'create'])
            ->name('assignments.create');
        Route::post('/assignments', [App\Http\Controllers\Admin\CardAssignmentController::class, 'store'])
            ->name('assignments.store');

        // Usage / retirement & delivery expenses (deduct from assignee balance)
        Route::post('/usages', [App\Http\Controllers\Admin\CardAssignmentController::class, 'storeUsage'])
            ->name('usages.store');

        // Pending usage queue (unfinished retirement)
        Route::post('/usage-tasks', [App\Http\Controllers\Admin\CardAssignmentController::class, 'storeUsageTask'])
            ->name('usage-tasks.store');
        Route::post('/usage-tasks/{task}/complete', [App\Http\Controllers\Admin\CardAssignmentController::class, 'completeUsageTask'])
            ->name('usage-tasks.complete');
        Route::post('/usage-tasks/{task}/cancel', [App\Http\Controllers\Admin\CardAssignmentController::class, 'cancelUsageTask'])
            ->name('usage-tasks.cancel');
    });

    // NFC Card management routes
    Route::prefix('nfc-cards')->name('nfc-cards.')->group(function () {
        Route::get('/production-queue', [App\Http\Controllers\Admin\NfcCardController::class, 'productionQueue'])
            ->name('production-queue');
        Route::get('/{card}', [App\Http\Controllers\Admin\NfcCardController::class, 'show'])
            ->name('show');
        Route::post('/{card}/start-production', [App\Http\Controllers\Admin\NfcCardController::class, 'startProduction'])
            ->name('start-production');
        Route::post('/{card}/mark-produced', [App\Http\Controllers\Admin\NfcCardController::class, 'markProduced'])
            ->name('mark-produced');
        Route::post('/{card}/ship', [App\Http\Controllers\Admin\NfcCardController::class, 'ship'])
            ->name('ship');
        Route::post('/{card}/mark-delivered', [App\Http\Controllers\Admin\NfcCardController::class, 'markDelivered'])
            ->name('mark-delivered');
        Route::post('/bulk-update', [App\Http\Controllers\Admin\NfcCardController::class, 'bulkUpdateStatus'])
            ->name('bulk-update');
    });

    // Manual payment confirmation
    Route::post('/payment/manual-confirm', [App\Http\Controllers\Webhook\PaymentWebhookController::class, 'manualConfirm'])
        ->name('payment.manual-confirm');

    // Settings - legal & platform
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\SettingsController::class, 'index'])
            ->name('index');
        Route::post('/', [App\Http\Controllers\Admin\SettingsController::class, 'updateGeneral'])
            ->name('update');
        Route::get('/legal', [App\Http\Controllers\Admin\SettingsController::class, 'editLegal'])
            ->name('legal.edit');
        Route::post('/legal', [App\Http\Controllers\Admin\SettingsController::class, 'updateLegal'])
            ->name('legal.update');
    });

    Route::prefix('event-settings')->name('event-settings.')->group(function () {
        Route::get('types', [App\Http\Controllers\Admin\EventTypeSettingsController::class, 'index'])->name('types.index');
        Route::put('types/{eventType}', [App\Http\Controllers\Admin\EventTypeSettingsController::class, 'update'])->name('types.update');
        Route::get('sample-cards', [App\Http\Controllers\Admin\SampleInvitationController::class, 'index'])->name('sample-cards.index');
        Route::get('whatsapp-templates', [App\Http\Controllers\Admin\WhatsAppTemplateController::class, 'index'])->name('whatsapp-templates.index');
        Route::post('whatsapp-templates', [App\Http\Controllers\Admin\WhatsAppTemplateController::class, 'store'])->name('whatsapp-templates.store');
        Route::put('whatsapp-templates/{whatsappTemplate}', [App\Http\Controllers\Admin\WhatsAppTemplateController::class, 'update'])->name('whatsapp-templates.update');
        Route::delete('whatsapp-templates/{whatsappTemplate}', [App\Http\Controllers\Admin\WhatsAppTemplateController::class, 'destroy'])->name('whatsapp-templates.destroy');
    });

    Route::get('event-service-requests', [App\Http\Controllers\Admin\EventServiceRequestController::class, 'index'])
        ->name('event-service-requests.index');

    // Event Billing Panel (Linkadi charges & staff payments per event)
    Route::prefix('event-billing')->name('event-billing.')->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\EventBillingController::class, 'index'])->name('index');
        Route::get('/{event}', [App\Http\Controllers\Admin\EventBillingController::class, 'show'])->name('show');
        Route::post('/{event}/charges', [App\Http\Controllers\Admin\EventBillingController::class, 'storeCharge'])->name('charges.store');
        Route::post('/{event}/charges/{charge}/paid', [App\Http\Controllers\Admin\EventBillingController::class, 'markChargePaid'])->name('charges.mark-paid');
        Route::delete('/{event}/charges/{charge}', [App\Http\Controllers\Admin\EventBillingController::class, 'destroyCharge'])->name('charges.destroy');
        Route::post('/{event}/expenses', [App\Http\Controllers\Admin\EventBillingController::class, 'storeExpense'])->name('expenses.store');
        Route::delete('/{event}/expenses/{expense}', [App\Http\Controllers\Admin\EventBillingController::class, 'destroyExpense'])->name('expenses.destroy');
    });

    // Wedding & Event Management
    Route::prefix('events')->name('events.')->group(function () {
        Route::get('/create', [App\Http\Controllers\Admin\EventController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\Admin\EventController::class, 'store'])->name('store');
        Route::delete('/{event}', [App\Http\Controllers\Admin\EventController::class, 'destroy'])->name('destroy');

        require __DIR__.'/event-workspace.php';

        Route::prefix('{event}')->group(function () {
            Route::get('sms', [App\Http\Controllers\Admin\EventSmsController::class, 'index'])->name('sms.index');
            Route::post('sms/template', [App\Http\Controllers\Admin\EventSmsController::class, 'updateTemplate'])->name('sms.template');
            Route::post('sms/test', [App\Http\Controllers\Admin\EventSmsController::class, 'test'])->name('sms.test');
            Route::post('sms/provider', [App\Http\Controllers\Admin\EventSmsController::class, 'updateProvider'])->name('sms.provider');
            Route::post('sms/send-batch', [App\Http\Controllers\Admin\EventSmsController::class, 'sendBatch'])->name('sms.send-batch');
            Route::get('sms/{guest}/preview', [App\Http\Controllers\Admin\EventSmsController::class, 'preview'])->name('sms.preview');
            Route::post('sms/{guest}/send', [App\Http\Controllers\Admin\EventSmsController::class, 'send'])->name('sms.send');
        });
    });
});

require __DIR__.'/auth.php';
