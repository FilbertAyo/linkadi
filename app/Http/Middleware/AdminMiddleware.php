<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\DB;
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
        // Check if user is authenticated
        if (!Auth::check()) {
            abort(403, 'Unauthorized access.');
        }

        $userId = Auth::id();
        $isAdminOrStaff = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', \App\Models\User::class)
            ->where('model_has_roles.model_id', $userId)
            ->whereIn('roles.name', ['admin', 'moderator'])
            ->exists();

        // Check if user has admin or staff (moderator) role
        if (! $isAdminOrStaff) {
            // Log unauthorized access attempt
            Log::warning('Unauthorized admin access attempt', [
                'user_id' => $userId,
                'ip' => $request->ip(),
                'url' => $request->fullUrl(),
            ]);

            abort(403, 'You do not have permission to access this area.');
        }

        // Rate limiting for admin routes (more strict)
        $key = 'admin:' . $request->ip() . ':' . $userId;
        
        if (RateLimiter::tooManyAttempts($key, 60)) { // 60 requests per minute
            $seconds = RateLimiter::availableIn($key);
            
            Log::warning('Admin rate limit exceeded', [
                'user_id' => Auth::id(),
                'ip' => $request->ip(),
            ]);

            abort(429, 'Too many requests. Please try again in ' . ceil($seconds / 60) . ' minute(s).');
        }

        RateLimiter::hit($key, 60); // 60 seconds decay

        return $next($request);
    }
}
