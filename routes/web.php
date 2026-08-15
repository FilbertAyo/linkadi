<?php

use App\Http\Controllers\PublicProfileController;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\EventsController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\Client\CardController;
use App\Http\Controllers\Client\OrderController;
use App\Http\Controllers\Client\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WelcomeController::class, 'index'])->name('welcome');
Route::get('/events', [EventsController::class, 'index'])->name('events');
Route::get('/contact', [App\Http\Controllers\ContactController::class, 'index'])->name('contact');
Route::post('/contact', [App\Http\Controllers\ContactController::class, 'store'])->name('contact.store');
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
Route::post('g/{inviteCode}/rsvp', [App\Http\Controllers\Public\InvitationController::class, 'rsvpByCode'])
    ->where('inviteCode', '[A-Za-z0-9]+')
    ->middleware('throttle:10,1')
    ->name('invitation.short.rsvp');
Route::get('g/{inviteCode}/status', [App\Http\Controllers\Public\InvitationController::class, 'statusByCode'])
    ->where('inviteCode', '[A-Za-z0-9]+')
    ->middleware('throttle:120,1')
    ->name('invitation.short.status');
Route::get('i/{event:slug}', [App\Http\Controllers\Public\InvitationController::class, 'show'])
    ->name('invitation.show');
Route::post('i/{event:slug}/rsvp', [App\Http\Controllers\Public\InvitationController::class, 'rsvp'])
    ->middleware('throttle:10,1')
    ->name('invitation.rsvp');
Route::get('e/{event:slug}', [App\Http\Controllers\Public\EventStoryController::class, 'show'])
    ->name('event.story');

// Dashboard routes - protected with auth
Route::middleware(['auth'])->prefix('dashboard')->name('dashboard.')->group(function () {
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
});

Route::get('dashboard', [App\Http\Controllers\DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

// Profile Builder routes - CRUD style
Route::prefix('profile/builder')->name('profile.builder.')->middleware(['auth'])->group(function () {
    Route::get('/', [App\Http\Controllers\ProfileBuilderController::class, 'index'])
        ->name('index');
    Route::get('/create', [App\Http\Controllers\ProfileBuilderController::class, 'create'])
        ->name('create');
    Route::get('/{id}/edit', [App\Http\Controllers\ProfileBuilderController::class, 'edit'])
        ->name('edit');
});

// Profile Package Selection routes
Route::middleware(['auth'])->group(function () {
    Route::get('profile/{profile}/select-package', [App\Http\Controllers\Client\ProfilePackageController::class, 'selectPackage'])
        ->name('profile.select-package');
    Route::get('profile/{profile}/order/{package}', [App\Http\Controllers\Client\ProfilePackageController::class, 'orderForm'])
        ->name('profile.order-form');
    Route::post('profile/{profile}/create-order', [App\Http\Controllers\Client\ProfilePackageController::class, 'createOrder'])
        ->name('profile.create-order');
});

// Profile publishing routes
Route::middleware(['auth'])->group(function () {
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
});

// Admin routes - protected with admin middleware and rate limiting
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\Admin\DashboardController::class, 'index'])
        ->name('dashboard');
    
    Route::resource('users', App\Http\Controllers\Admin\UserController::class);
    
    // Separate routes for admins and clients
    Route::get('/admins', [App\Http\Controllers\Admin\UserController::class, 'adminsIndex'])->name('admins.index');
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

    // Wedding & Event Management
    Route::prefix('events')->name('events.')->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\EventController::class, 'index'])->name('index');
        Route::get('/create', [App\Http\Controllers\Admin\EventController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\Admin\EventController::class, 'store'])->name('store');
        Route::get('/{event}', [App\Http\Controllers\Admin\EventController::class, 'show'])->name('show');
        Route::get('/{event}/edit', [App\Http\Controllers\Admin\EventController::class, 'edit'])->name('edit');
        Route::put('/{event}', [App\Http\Controllers\Admin\EventController::class, 'update'])->name('update');
        Route::delete('/{event}', [App\Http\Controllers\Admin\EventController::class, 'destroy'])->name('destroy');

        Route::prefix('{event}')->group(function () {
            Route::delete('guests/bulk', [App\Http\Controllers\Admin\EventGuestController::class, 'bulkDestroy'])->name('guests.bulk-destroy');
            Route::get('guests', [App\Http\Controllers\Admin\EventGuestController::class, 'index'])->name('guests.index');
            Route::get('guests/create', [App\Http\Controllers\Admin\EventGuestController::class, 'create'])->name('guests.create');
            Route::post('guests', [App\Http\Controllers\Admin\EventGuestController::class, 'store'])->name('guests.store');
            Route::get('guests/{guest}/edit', [App\Http\Controllers\Admin\EventGuestController::class, 'edit'])->name('guests.edit');
            Route::put('guests/{guest}', [App\Http\Controllers\Admin\EventGuestController::class, 'update'])->name('guests.update');
            Route::delete('guests/{guest}', [App\Http\Controllers\Admin\EventGuestController::class, 'destroy'])->name('guests.destroy');

            Route::get('import', [App\Http\Controllers\Admin\EventGuestImportController::class, 'show'])->name('import.show');
            Route::post('import', [App\Http\Controllers\Admin\EventGuestImportController::class, 'store'])->name('import.store');
            Route::get('import/template', [App\Http\Controllers\Admin\EventGuestImportController::class, 'downloadTemplate'])->name('import.template');
            Route::post('import/{import}/process', [App\Http\Controllers\Admin\EventGuestImportController::class, 'processPending'])->name('import.process');
            Route::get('import/{import}/errors', [App\Http\Controllers\Admin\EventGuestImportController::class, 'downloadErrors'])->name('import.errors');
            Route::delete('import/guests', [App\Http\Controllers\Admin\EventGuestImportController::class, 'destroyAll'])->name('import.destroy-all');

            Route::get('qr', [App\Http\Controllers\Admin\EventQrController::class, 'index'])->name('qr.index');
            Route::post('qr/generate-all', [App\Http\Controllers\Admin\EventQrController::class, 'generateAll'])->name('qr.generate-all');
            Route::post('qr/{guest}/generate', [App\Http\Controllers\Admin\EventQrController::class, 'generate'])->name('qr.generate');
            Route::get('qr/{guest}/download', [App\Http\Controllers\Admin\EventQrController::class, 'download'])->name('qr.download');
            Route::get('qr/{guest}/share', [App\Http\Controllers\Admin\EventQrController::class, 'shareLinks'])->name('qr.share');
            Route::post('qr/{guest}/sent', [App\Http\Controllers\Admin\EventQrController::class, 'markShareSent'])->name('qr.sent');

            Route::get('whatsapp', [App\Http\Controllers\Admin\EventWhatsAppController::class, 'index'])->name('whatsapp.index');
            Route::post('whatsapp/template', [App\Http\Controllers\Admin\EventWhatsAppController::class, 'updateTemplate'])->name('whatsapp.template');
            Route::get('whatsapp/{guest}/preview', [App\Http\Controllers\Admin\EventWhatsAppController::class, 'preview'])->name('whatsapp.preview');
            Route::post('whatsapp/{guest}/sent', [App\Http\Controllers\Admin\EventWhatsAppController::class, 'markSent'])->name('whatsapp.sent');
            Route::delete('whatsapp/{guest}/sent', [App\Http\Controllers\Admin\EventWhatsAppController::class, 'revokeSent'])->name('whatsapp.revoke-sent');

            Route::get('scanner', [App\Http\Controllers\Admin\EventScannerController::class, 'index'])->name('scanner.index');
            Route::post('scanner/verify', [App\Http\Controllers\Admin\EventScannerController::class, 'verify'])->middleware('throttle:scanner-verify')->name('scanner.verify');
            Route::get('scanner/stats', [App\Http\Controllers\Admin\EventScannerController::class, 'stats'])->name('scanner.stats');
            Route::get('scanner/roster', [App\Http\Controllers\Admin\EventScannerController::class, 'roster'])->name('scanner.roster');
            Route::post('scanner/sync', [App\Http\Controllers\Admin\EventScannerController::class, 'sync'])->name('scanner.sync');

            Route::get('reports', [App\Http\Controllers\Admin\EventReportController::class, 'index'])->name('reports.index');
            Route::get('reports/analytics', [App\Http\Controllers\Admin\EventReportController::class, 'analytics'])->name('reports.analytics');
            Route::get('reports/download', [App\Http\Controllers\Admin\EventReportController::class, 'download'])->name('reports.download');

            Route::get('staff', [App\Http\Controllers\Admin\EventStaffController::class, 'index'])->name('staff.index');
            Route::post('staff', [App\Http\Controllers\Admin\EventStaffController::class, 'store'])->name('staff.store');
            Route::post('staff/{staff}/resend', [App\Http\Controllers\Admin\EventStaffController::class, 'resend'])->name('staff.resend');
            Route::post('staff/{staff}/reset-password', [App\Http\Controllers\Admin\EventStaffController::class, 'resetPassword'])->name('staff.reset-password');
            Route::delete('staff/{staff}', [App\Http\Controllers\Admin\EventStaffController::class, 'destroy'])->name('staff.destroy');

            Route::get('tables', [App\Http\Controllers\Admin\EventTableController::class, 'index'])->name('tables.index');
            Route::post('tables', [App\Http\Controllers\Admin\EventTableController::class, 'store'])->name('tables.store');
            Route::post('tables/assign', [App\Http\Controllers\Admin\EventTableController::class, 'assign'])->name('tables.assign');
            Route::delete('tables/{table}', [App\Http\Controllers\Admin\EventTableController::class, 'destroy'])->name('tables.destroy');

            Route::get('story', [App\Http\Controllers\Admin\EventStoryAdminController::class, 'edit'])->name('story.edit');
            Route::put('story', [App\Http\Controllers\Admin\EventStoryAdminController::class, 'update'])->name('story.update');

            Route::get('gift-registry', [App\Http\Controllers\Admin\GiftRegistryController::class, 'index'])->name('gift-registry.index');
            Route::post('gift-registry', [App\Http\Controllers\Admin\GiftRegistryController::class, 'store'])->name('gift-registry.store');
            Route::delete('gift-registry/{item}', [App\Http\Controllers\Admin\GiftRegistryController::class, 'destroy'])->name('gift-registry.destroy');
        });
    });
});

require __DIR__.'/auth.php';
