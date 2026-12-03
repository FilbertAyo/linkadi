<?php

use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\EventFinanceController;
use App\Http\Controllers\Admin\EventGuestController;
use App\Http\Controllers\Admin\EventGuestImportController;
use App\Http\Controllers\Admin\EventReportController;
use App\Http\Controllers\Admin\EventScannerController;
use App\Http\Controllers\Admin\EventStaffController;
use App\Http\Controllers\Admin\EventStoryAdminController;
use App\Http\Controllers\Admin\EventTableController;
use App\Http\Controllers\Admin\EventWhatsAppController;
use Illuminate\Support\Facades\Route;

Route::get('/', [EventController::class, 'index'])->name('index');
Route::get('/{event}', [EventController::class, 'show'])->name('show');
Route::get('/{event}/edit', [EventController::class, 'edit'])->name('edit');
Route::put('/{event}', [EventController::class, 'update'])->name('update');

Route::prefix('{event}')->group(function () {
    Route::delete('guests/bulk', [EventGuestController::class, 'bulkDestroy'])->name('guests.bulk-destroy');
    Route::get('guests', [EventGuestController::class, 'index'])->name('guests.index');
    Route::get('guests/create', [EventGuestController::class, 'create'])->name('guests.create');
    Route::post('guests', [EventGuestController::class, 'store'])->name('guests.store');
    Route::get('guests/{guest}/edit', [EventGuestController::class, 'edit'])->name('guests.edit');
    Route::put('guests/{guest}', [EventGuestController::class, 'update'])->name('guests.update');
    Route::delete('guests/{guest}', [EventGuestController::class, 'destroy'])->name('guests.destroy');

    Route::get('import', [EventGuestImportController::class, 'show'])->name('import.show');
    Route::post('import', [EventGuestImportController::class, 'store'])->name('import.store');
    Route::get('import/template', [EventGuestImportController::class, 'downloadTemplate'])->name('import.template');
    Route::post('import/{import}/process', [EventGuestImportController::class, 'processPending'])->name('import.process');
    Route::get('import/{import}/errors', [EventGuestImportController::class, 'downloadErrors'])->name('import.errors');
    Route::delete('import/guests', [EventGuestImportController::class, 'destroyAll'])->name('import.destroy-all');

    Route::get('whatsapp', [EventWhatsAppController::class, 'index'])->name('whatsapp.index');
    Route::post('whatsapp/template', [EventWhatsAppController::class, 'updateTemplate'])->name('whatsapp.template');
    Route::post('whatsapp/provider', [EventWhatsAppController::class, 'updateProvider'])->name('whatsapp.provider');
    Route::post('whatsapp/test', [EventWhatsAppController::class, 'test'])->name('whatsapp.test');
    Route::post('whatsapp/send-batch', [EventWhatsAppController::class, 'sendBatch'])->name('whatsapp.send-batch');
    Route::post('whatsapp/download', [EventWhatsAppController::class, 'download'])->name('whatsapp.download');
    Route::get('whatsapp/{guest}/preview', [EventWhatsAppController::class, 'preview'])->name('whatsapp.preview');
    Route::post('whatsapp/{guest}/send', [EventWhatsAppController::class, 'send'])->name('whatsapp.send');
    Route::get('whatsapp/{guest}/share-poster', [EventWhatsAppController::class, 'sharePoster'])->name('whatsapp.share-poster');
    Route::post('whatsapp/{guest}/sent', [EventWhatsAppController::class, 'markSent'])->name('whatsapp.sent');
    Route::delete('whatsapp/{guest}/sent', [EventWhatsAppController::class, 'revokeSent'])->name('whatsapp.revoke-sent');

    Route::get('scanner', [EventScannerController::class, 'index'])->name('scanner.index');
    Route::post('scanner/verify', [EventScannerController::class, 'verify'])->middleware('throttle:scanner-verify')->name('scanner.verify');
    Route::get('scanner/stats', [EventScannerController::class, 'stats'])->name('scanner.stats');
    Route::get('scanner/roster', [EventScannerController::class, 'roster'])->name('scanner.roster');
    Route::post('scanner/sync', [EventScannerController::class, 'sync'])->name('scanner.sync');

    Route::get('reports', [EventReportController::class, 'index'])->name('reports.index');
    Route::get('reports/analytics', [EventReportController::class, 'analytics'])->name('reports.analytics');
    Route::get('reports/download', [EventReportController::class, 'download'])->name('reports.download');

    Route::get('staff', [EventStaffController::class, 'index'])->name('staff.index');
    Route::post('staff', [EventStaffController::class, 'store'])->name('staff.store');
    Route::post('staff/owner/resend', [EventStaffController::class, 'resendOwner'])->name('staff.owner.resend');
    Route::post('staff/owner/reset-password', [EventStaffController::class, 'resetOwnerPassword'])->name('staff.owner.reset-password');
    Route::post('staff/{staff}/resend', [EventStaffController::class, 'resend'])->name('staff.resend');
    Route::post('staff/{staff}/reset-password', [EventStaffController::class, 'resetPassword'])->name('staff.reset-password');
    Route::delete('staff/{staff}', [EventStaffController::class, 'destroy'])->name('staff.destroy');

    Route::get('tables', [EventTableController::class, 'index'])->name('tables.index');
    Route::post('tables', [EventTableController::class, 'store'])->name('tables.store');
    Route::post('tables/assign', [EventTableController::class, 'assign'])->name('tables.assign');
    Route::delete('tables/{table}', [EventTableController::class, 'destroy'])->name('tables.destroy');

    Route::get('story', [EventStoryAdminController::class, 'edit'])->name('story.edit');
    Route::put('story', [EventStoryAdminController::class, 'update'])->name('story.update');

    Route::get('finance', [EventFinanceController::class, 'index'])->name('finance.index');
    Route::post('finance', [EventFinanceController::class, 'store'])->name('finance.store');
    Route::delete('finance/{expense}', [EventFinanceController::class, 'destroy'])->name('finance.destroy');
});
