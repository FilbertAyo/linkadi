<?php

use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::middleware('guest')->group(function () {
    Volt::route('register', 'pages.auth.register')
        ->name('register');

    Volt::route('login', 'pages.auth.login')
        ->name('login');

    Volt::route('forgot-password', 'pages.auth.forgot-password')
        ->name('password.request');

    Volt::route('reset-password/{token}', 'pages.auth.reset-password')
        ->name('password.reset');
});

Route::prefix('admin')->name('admin.')->middleware('guest')->group(function () {
    Volt::route('login', 'pages.auth.admin.login')
        ->name('login');
    Volt::route('login/verify', 'pages.auth.admin.verify')
        ->name('login.verify');
    Volt::route('forgot-password', 'pages.auth.admin.forgot-password')
        ->name('password.request');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', \App\Http\Controllers\Auth\LogoutController::class)
        ->name('logout');

    Volt::route('verify-phone', 'pages.auth.verify-phone')
        ->name('phone.verify');

    Volt::route('complete-name', 'pages.auth.complete-name')
        ->middleware('phone.verified')
        ->name('name.complete');

    Volt::route('verify-email', 'pages.auth.verify-email')
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Volt::route('confirm-password', 'pages.auth.confirm-password')
        ->name('password.confirm');
});
