<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryCardAssignment;
use App\Models\NfcCard;
use App\Models\Order;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Display the admin dashboard.
     */
    public function index()
    {
        $startOfMonth = now()->startOfMonth();
        $endOfMonth = now()->endOfMonth();
        $expiringTo = now()->copy()->addDays(30);

        $myAssignedCards = 0;
        if (Auth::check()) {
            $userId = Auth::id();
            $isAdminOrStaff = $userId
                ? DB::table('model_has_roles')
                    ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                    ->where('model_has_roles.model_type', User::class)
                    ->where('model_has_roles.model_id', $userId)
                    ->whereIn('roles.name', ['admin', 'moderator'])
                    ->exists()
                : false;

            if ($isAdminOrStaff) {
                $myAssignedCards = (int) InventoryCardAssignment::query()
                    ->where('staff_id', $userId)
                    ->sum('quantity');
            }
        }

        $stats = [
            'total_users' => User::count(),
            'total_profiles' => Profile::count(),
            'public_profiles' => Profile::where('is_public', true)->count(),
            'recent_users' => User::latest()->take(5)->get(),
            'recent_profiles' => Profile::with('user')->latest()->take(5)->get(),
            'users_this_month' => User::whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->count(),
            'profiles_this_month' => Profile::whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->count(),
            'my_assigned_cards' => $myAssignedCards,
            'total_collections' => (float) Order::paid()->sum('total_price'),
            'collections_this_month' => (float) Order::paid()
                ->whereBetween('paid_at', [$startOfMonth, $endOfMonth])
                ->sum('total_price'),
            'pending_receivables' => (float) Order::pendingPayment()->sum('total_price'),
            'paid_transactions' => Order::paid()->count(),
            'expiring_profiles' => Profile::with(['user', 'package'])
                ->where('status', 'published')
                ->whereNotNull('expires_at')
                ->whereBetween('expires_at', [now(), $expiringTo])
                ->orderBy('expires_at')
                ->take(8)
                ->get(),
            'expiring_cards' => NfcCard::with(['user', 'profile', 'order'])
                ->whereNotNull('expires_at')
                ->whereBetween('expires_at', [now(), $expiringTo])
                ->orderBy('expires_at')
                ->take(8)
                ->get(),
        ];

        return view('admin.dashboard', compact('stats'));
    }
}
