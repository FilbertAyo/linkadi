<?php

namespace App\Support;

use Illuminate\Http\RedirectResponse;

class EventWorkspace
{
    public static function isClient(): bool
    {
        return request()->routeIs('dashboard.events.*');
    }

    public static function routeName(string $name): string
    {
        $short = preg_replace('/^(admin|dashboard)\.events\./', '', $name) ?: $name;
        $prefix = self::isClient() ? 'dashboard.events.' : 'admin.events.';

        return $prefix.$short;
    }

    public static function route(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        return route(self::routeName($name), $parameters, $absolute);
    }

    public static function redirect(string $name, mixed $parameters = []): RedirectResponse
    {
        return redirect()->route(self::routeName($name), $parameters);
    }
}
