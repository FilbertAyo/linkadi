<?php

namespace App\Http\Controllers;

use App\Models\Package;

class WelcomeController extends Controller
{
    /**
     * Display the digital cards marketing page with packages.
     */
    public function index()
    {
        $packages = Package::active()
            ->ordered()
            ->with('pricingTiers')
            ->get()
            ->groupBy('type');

        return view('welcome', compact('packages'));
    }
}
