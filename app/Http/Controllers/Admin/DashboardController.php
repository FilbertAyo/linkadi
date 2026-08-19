<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryCardAssignment;
use App\Models\InventoryDeliveryExpense;
use App\Models\NfcCard;
use App\Models\Order;
use App\Models\Profile;
use App\Models\Event;
use App\Models\EventCharge;
use App\Models\EventExpense;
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
        $trendStart = now()->copy()->startOfMonth()->subMonths(5);

        $myAssignedCards = 0;
        $user = Auth::user();
        if ($user instanceof User && $user->isPlatformStaff()) {
            $myAssignedCards = (int) InventoryCardAssignment::query()
                ->where('staff_id', $user->id)
                ->sum('quantity');
        }

        // Current user only: paid order totals for deliveries they recorded (one sum per order).
        $userId = Auth::id();
        $myPerOrderTotals = DB::table('inventory_card_usages as icu')
            ->join('orders as o', 'o.id', '=', 'icu.order_id')
            ->where('o.payment_status', 'paid')
            ->where('icu.staff_id', $userId)
            ->select('o.id as order_id', DB::raw('MAX(o.total_price) as order_total'))
            ->groupBy('o.id');

        $myStaffCollectionTotal = (float) (DB::query()
            ->fromSub($myPerOrderTotals, 'order_totals')
            ->sum('order_total') ?? 0);

        $myOrdersDeliveredCount = (int) DB::query()
            ->fromSub($myPerOrderTotals, 'order_totals')
            ->count();

        // Event payments received by the current logged-in staff member.
        $myEventPayments = EventExpense::with('event')
            ->where('staff_id', $userId)
            ->orderByDesc('expense_date')
            ->get();
        $myEventPaymentsTotal = (float) $myEventPayments->sum('amount');

        // Transport / delivery expenses entered when marking orders delivered (admin order page).
        $totalDeliveryExpenses = (float) InventoryDeliveryExpense::query()->sum('amount');

        $myStaffExpenseTotal = (float) InventoryDeliveryExpense::query()
            ->where('staff_id', $userId)
            ->sum('amount');

        // Build 6-month trend series for dashboard line chart.
        $trendMonths = collect(range(0, 5))->map(function (int $offset) {
            return $this->monthKey(now()->copy()->startOfMonth()->subMonths(5 - $offset));
        });

        $trendLabels = $trendMonths->map(function (string $monthKey) {
            return \Carbon\Carbon::createFromFormat('Y-m', $monthKey)->format('M Y');
        })->values()->all();

        $collectionRows = Order::paid()
            ->whereNotNull('paid_at')
            ->where('paid_at', '>=', $trendStart)
            ->get(['paid_at', 'total_price']);

        $collectionsByMonth = [];
        foreach ($collectionRows as $row) {
            $key = $this->monthKey($row->paid_at);
            $collectionsByMonth[$key] = ($collectionsByMonth[$key] ?? 0) + (float) $row->total_price;
        }

        $expenseRows = InventoryDeliveryExpense::query()
            ->where('created_at', '>=', $trendStart)
            ->get(['created_at', 'amount']);

        $expensesByMonth = [];
        foreach ($expenseRows as $row) {
            $key = $this->monthKey($row->created_at);
            $expensesByMonth[$key] = ($expensesByMonth[$key] ?? 0) + (float) $row->amount;
        }

        $trendCollections = $trendMonths->map(fn (string $monthKey) => round($collectionsByMonth[$monthKey] ?? 0, 2))
            ->values()
            ->all();
        $trendExpenses = $trendMonths->map(fn (string $monthKey) => round($expensesByMonth[$monthKey] ?? 0, 2))
            ->values()
            ->all();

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
            'my_staff_collection_total' => $myStaffCollectionTotal,
            'my_staff_expense_total' => $myStaffExpenseTotal,
            'my_orders_delivered_count' => $myOrdersDeliveredCount,
            'total_delivery_expenses' => $totalDeliveryExpenses,
            'trend_labels' => $trendLabels,
            'trend_collections' => $trendCollections,
            'trend_expenses' => $trendExpenses,
            'total_event_charges_paid' => (float) EventCharge::where('payment_status', 'paid')->sum('amount'),
            'total_event_expenses' => (float) EventExpense::sum('amount'),
            'my_event_payments' => $myEventPayments,
            'my_event_payments_total' => $myEventPaymentsTotal,
        ];

        return view('admin.dashboard', compact('stats'));
    }

    private function monthKey($date): string
    {
        return \Carbon\Carbon::parse($date)->format('Y-m');
    }
}
