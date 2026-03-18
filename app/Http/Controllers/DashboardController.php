<?php

namespace App\Http\Controllers;

use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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

        $isAdminOrStaff = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', \App\Models\User::class)
            ->where('model_has_roles.model_id', $user->id)
            ->whereIn('roles.name', ['admin', 'moderator'])
            ->exists();

        // Redirect admin/staff to admin dashboard
        if ($isAdminOrStaff) {
            return redirect()->route('admin.dashboard');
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
