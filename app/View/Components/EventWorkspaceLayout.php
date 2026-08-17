<?php

namespace App\View\Components;

use App\Support\EventWorkspace;
use Illuminate\View\Component;
use Illuminate\View\View;

class EventWorkspaceLayout extends Component
{
    public function render(): View
    {
        return view(EventWorkspace::isClient() ? 'layouts.client' : 'layouts.admin');
    }
}
