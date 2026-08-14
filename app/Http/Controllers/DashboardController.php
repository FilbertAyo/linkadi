<?php

namespace App\Http\Controllers;

use App\Models\Package;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Display the user dashboard.
     */
    public function index()
    {
        $user = Auth::user();
        if (! $user instanceof \App\Models\User) {
            abort(403);
        }

        if ($user->isPlatformStaff()) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->canAccessAdminPanel()) {
            return redirect()->route('admin.events.index');
        }

        $packages = Package::active()
            ->ordered()
            ->with('pricingTiers')
            ->get();

        // Get profiles expiring soon (within 30 days)
        $expiringProfiles = $user->profiles()
            ->where('status', 'published')
            ->whereNotNull('expires_at')
            ->where('expires_at', '>', now())
            ->where('expires_at', '<=', now()->addDays(30))
            ->orderBy('expires_at')
            ->get();

        // Get pending payment orders
        $pendingOrders = $user->orders()
            ->where('payment_status', 'pending')
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard', compact('packages', 'expiringProfiles', 'pendingOrders'));
    }
}
