<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            abort(403, 'Unauthorized access.');
        }

        $user = Auth::user();

        if (! $user instanceof User || ! $user->canAccessAdminPanel()) {
            Log::warning('Unauthorized admin access attempt', [
                'user_id' => Auth::id(),
                'ip' => $request->ip(),
                'url' => $request->fullUrl(),
            ]);

            abort(403, 'You do not have permission to access this area.');
        }

        if (! $request->session()->has('auth.admin_mfa_confirmed_at')) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login');
        }

        if (! $request->routeIs('admin.events.scanner.*')) {
            $userId = $user->id;
            $key = 'admin:'.$request->ip().':'.$userId;

            if (RateLimiter::tooManyAttempts($key, 60)) {
                $seconds = RateLimiter::availableIn($key);

                Log::warning('Admin rate limit exceeded', [
                    'user_id' => $userId,
                    'ip' => $request->ip(),
                ]);

                abort(429, 'Too many requests. Please try again in '.ceil($seconds / 60).' minute(s).');
            }

            RateLimiter::hit($key, 60);
        }

        return $next($request);
    }
}
