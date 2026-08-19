<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventExpense;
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

        $userEvents = Event::forUser($user)->latest()->take(5)->get();

        $staffPayments = EventExpense::with('event')
            ->where('staff_id', $user->id)
            ->orderByDesc('expense_date')
            ->get();
        $totalStaffEarnings = (float) $staffPayments->sum('amount');

        return view('dashboard', compact('expiringProfiles', 'pendingOrders', 'userEvents', 'staffPayments', 'totalStaffEarnings'));
    }
}
