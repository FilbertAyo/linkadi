<?php

namespace App\Http\Controllers;

class EventsController extends Controller
{
    /**
     * Display the event services marketing page.
     */
    public function index()
    {
        return view('events');
    }
}
