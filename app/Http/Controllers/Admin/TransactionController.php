<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    /**
     * Display a listing of payment transactions.
     */
    public function index(Request $request)
    {
        $query = Order::with(['user', 'package'])
            ->whereNotNull('payment_method')
            ->latest('paid_at')
            ->latest('updated_at');

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->string('payment_status')->toString());
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->string('payment_method')->toString());
        }

        if ($request->filled('date_from')) {
            $query->whereDate('paid_at', '>=', $request->string('date_from')->toString());
        }

        if ($request->filled('date_to')) {
            $query->whereDate('paid_at', '<=', $request->string('date_to')->toString());
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($builder) use ($search) {
                $builder->where('id', 'like', '%' . $search . '%')
                    ->orWhere('payment_reference', 'like', '%' . $search . '%')
                    ->orWhere('zenopay_order_id', 'like', '%' . $search . '%')
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', '%' . $search . '%')
                            ->orWhere('email', 'like', '%' . $search . '%');
                    });
            });
        }

        $transactions = $query->paginate(20)->withQueryString();

        $summary = [
            'total_collections' => (float) Order::paid()->sum('total_price'),
            'month_collections' => (float) Order::paid()
                ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->sum('total_price'),
            'pending_total' => (float) Order::pendingPayment()->sum('total_price'),
            'paid_count' => Order::paid()->count(),
        ];

        return view('admin.transactions.index', [
            'transactions' => $transactions,
            'summary' => $summary,
            'filters' => $request->only(['payment_status', 'payment_method', 'date_from', 'date_to', 'search']),
        ]);
    }
}
