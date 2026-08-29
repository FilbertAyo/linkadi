<?php

namespace App\Providers;

use App\Listeners\SendWelcomeEmail;
use App\Models\Event as EventModel;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        foreach ([
            app_path('Helpers/ResponseHelper.php'),
            app_path('Helpers/EventWorkspaceHelper.php'),
        ] as $helper) {
            if (is_file($helper)) {
                require_once $helper;
            }
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('scanner-verify', function (Request $request) {
            $event = $request->route('event');
            $eventId = $event instanceof EventModel ? $event->id : (string) $event;

            return Limit::perMinute(120)->by(($request->user()?->id ?? $request->ip()).':'.$eventId);
        });

        // Register event listeners
        Event::listen(
            Registered::class,
            SendWelcomeEmail::class,
        );

        // Auto-create primary profile when user is created
        User::created(function (User $user) {
            if ($user->profiles()->count() === 0) {
                $slugBase = filled($user->name) ? $user->name : 'user-'.$user->id;
                $profile = new Profile([
                    'user_id' => $user->id,
                    'profile_name' => 'My Profile',
                    'slug' => Profile::generateUniqueSlug($slugBase),
                    'is_public' => true,
                    'is_primary' => true,
                    'display_mode' => 'personal_only',
                ]);
                $profile->save();
            }
        });

        // Make asset URLs work with network access (0.0.0.0)
        // This ensures assets work when accessing via network IP on mobile devices
        if (app()->runningInConsole() === false && request()->server('HTTP_HOST')) {
            $scheme = request()->getScheme();
            $host = request()->getHttpHost();
            $baseUrl = "{$scheme}://{$host}";
            config(['app.url' => $baseUrl]);
            // Also update storage URL for dynamic asset generation
            config(['filesystems.disks.public.url' => "{$baseUrl}/storage"]);
        }
    }
}
