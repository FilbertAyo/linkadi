<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

foreach ([
    __DIR__.'/../app/Helpers/ResponseHelper.php',
    __DIR__.'/../app/Helpers/EventWorkspaceHelper.php',
] as $helper) {
    if (is_file($helper)) {
        require_once $helper;
    }
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'permission' => \App\Http\Middleware\PermissionMiddleware::class,
            'phone.verified' => \App\Http\Middleware\EnsurePhoneVerified::class,
            'name.present' => \App\Http\Middleware\EnsureNamePresent::class,
        ]);
        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request) {
            if ($request->is('admin') || $request->is('admin/*')) {
                return route('admin.login');
            }

            return route('login');
        });
        $middleware->redirectUsersTo(function () {
            $user = auth()->user();
            if ($user instanceof \App\Models\User && $user->isPlatformStaff()) {
                return route('admin.dashboard');
            }

            return route('dashboard');
        });
        $middleware->validateCsrfTokens(except: [
            'webhooks/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
