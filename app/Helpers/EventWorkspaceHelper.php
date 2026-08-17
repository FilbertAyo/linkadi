<?php

use App\Support\EventWorkspace;

if (! function_exists('event_route')) {
    function event_route(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        return EventWorkspace::route($name, $parameters, $absolute);
    }
}
