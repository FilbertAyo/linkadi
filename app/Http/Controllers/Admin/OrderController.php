<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryCard;
use App\Models\InventoryCardAssignment;
use App\Models\InventoryCardUsage;
use App\Models\InventoryDeliveryExpense;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    /**
     * Display a listing of all orders.
     */
    public function index(Request $request)
    {
        $query = Order::with(['user', 'package'])->latest();

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', "%{$search}%")
                              ->orWhere('email', 'like', "%{$search}%");
                })
                ->orWhereHas('package', function ($packageQuery) use ($search) {
                    $packageQuery->where('name', 'like', "%{$search}%");
                })
                ->orWhere('id', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        // Filter by package type
        if ($request->has('package_type') && $request->package_type) {
            $query->whereHas('package', function ($q) use ($request) {
                $q->where('type', $request->package_type);
            });
        }

        // Filter by payment status
        if ($request->has('payment_status') && $request->payment_status) {
            $query->where('payment_status', $request->payment_status);
        }

        $orders = $query->paginate(15)->withQueryString();

        // Get statistics
        $stats = [
            'total' => Order::count(),
            'pending' => Order::where('status', 'pending')->count(),
            'processing' => Order::where('status', 'processing')->count(),
            'shipped' => Order::where('status', 'shipped')->count(),
            'delivered' => Order::where('status', 'delivered')->count(),
            'cancelled' => Order::where('status', 'cancelled')->count(),
        ];

        return view('admin.orders.index', compact('orders', 'stats'));
    }

    /**
     * Display the specified order.
     */
    public function show(Order $order)
    {
        $order->load([
            'user',
            'package',
            'package.pricingTiers',
            'inventoryCardUsages' => fn ($q) => $q->with(['staff', 'inventoryCard']),
            'inventoryDeliveryExpenses' => fn ($q) => $q->with(['staff', 'profile']),
        ]);
        return view('admin.orders.show', compact('order'));
    }

    /**
     * Update the order status.
     */
    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,processing,shipped,delivered,cancelled'],

            // Delivery inputs (only used when status becomes "delivered")
            'transport_amount' => ['nullable', 'required_if:status,delivered', 'numeric', 'min:0', 'max:100000000'],
            'transport_description' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $newStatus = $validated['status'];

        // Only deduct inventory and create transport expense once, when delivering.
        if ($newStatus !== 'delivered') {
            $order->update(['status' => $newStatus]);

            return redirect()->back()
                ->with('success', 'Order status updated successfully.');
        }

        $staff = $request->user();
        if (! $staff?->hasAnyRole(['admin', 'moderator'])) {
            return redirect()->back()->withErrors([
                'staff_id' => 'Only admin or staff can record inventory delivery.',
            ]);
        }

        $deliveryTransportAmount = $validated['transport_amount'] !== null ? (float) $validated['transport_amount'] : null;

        try {
            DB::transaction(function () use ($order, $staff, $validated, $deliveryTransportAmount) {
                $qtyTotal = (int) $order->quantity;

                $pricingBreakdown = is_array($order->pricing_breakdown) ? $order->pricing_breakdown : [];
                $cardConfigs = $pricingBreakdown['card_configurations'] ?? null;
                $quantitiesByColor = [];
                $firstProfileByColor = [];

                if (is_array($cardConfigs) && count($cardConfigs) > 0) {
                    foreach ($cardConfigs as $config) {
                        $color = isset($config['card_color']) ? strtolower((string) $config['card_color']) : null;
                        if (! $color) {
                            continue;
                        }

                        $quantitiesByColor[$color] = ($quantitiesByColor[$color] ?? 0) + 1;
                        if (! array_key_exists($color, $firstProfileByColor)) {
                            $firstProfileByColor[$color] = $config['profile_id'] ?? null;
                        }
                    }
                } else {
                    // Fallback for older orders (single card color)
                    if (! $order->card_color) {
                        throw ValidationException::withMessages([
                            'card_color' => 'This order is missing card color info; delivery inventory deduction cannot be performed automatically.',
                        ]);
                    }

                    $fallbackColor = strtolower((string) $order->card_color);
                    $quantitiesByColor[$fallbackColor] = $qtyTotal;
                    $firstProfileByColor[$fallbackColor] = $order->profile_id ?? null;
                }

                if (empty($quantitiesByColor)) {
                    throw ValidationException::withMessages([
                        'card_color' => 'This order has no card color configurations; delivery inventory deduction cannot be performed automatically.',
                    ]);
                }

                // Deduct per card color, idempotently per (order, color).
                foreach ($quantitiesByColor as $color => $qty) {
                    $card = InventoryCard::query()
                        ->where('color', $color)
                        ->lockForUpdate()
                        ->first();

                    if (! $card) {
                        throw ValidationException::withMessages([
                            'card_color' => "No inventory card found for color: {$color}.",
                        ]);
                    }

                    $usageAlreadyExists = InventoryCardUsage::query()
                        ->where('order_id', $order->id)
                        ->where('inventory_card_id', $card->id)
                        ->exists();

                    if ($usageAlreadyExists) {
                        continue;
                    }

                    $assignmentSum = InventoryCardAssignment::query()
                        ->where('staff_id', $staff->id)
                        ->where('inventory_card_id', (int) $card->id)
                        ->lockForUpdate()
                        ->sum('quantity');

                    $usageSum = InventoryCardUsage::query()
                        ->where('staff_id', $staff->id)
                        ->where('inventory_card_id', (int) $card->id)
                        ->lockForUpdate()
                        ->sum('quantity');

                    $remaining = $assignmentSum - $usageSum;
                    if ($remaining < (int) $qty) {
                        throw ValidationException::withMessages([
                            'quantity' => "Not enough assigned inventory for {$color}. Remaining: {$remaining}.",
                        ]);
                    }

                    if ((int) $card->total_quantity < (int) $qty) {
                        throw ValidationException::withMessages([
                            'quantity' => "Not enough total inventory for {$color}. Remaining total: {$card->total_quantity}.",
                        ]);
                    }

                    InventoryCardUsage::create([
                        'staff_id' => $staff->id,
                        'inventory_card_id' => (int) $card->id,
                        'quantity' => (int) $qty,
                        'profile_id' => $firstProfileByColor[$color] ?? null,
                        'order_id' => $order->id,
                        'used_at' => now(),
                        'notes' => $validated['notes'] ?? null,
                    ]);

                    $card->total_quantity = max(0, (int) $card->total_quantity - (int) $qty);
                    $card->save();
                }

                // Create transport expense (once per order).
                $expenseProfileId = $order->profile_id ?? reset($firstProfileByColor) ?? null;
                $expenseAlreadyExists = InventoryDeliveryExpense::query()
                    ->where('order_id', $order->id)
                    ->exists();

                if ($deliveryTransportAmount !== null && $deliveryTransportAmount > 0 && ! $expenseAlreadyExists) {
                    InventoryDeliveryExpense::create([
                        'staff_id' => $staff->id,
                        'profile_id' => $expenseProfileId,
                        'order_id' => $order->id,
                        'amount' => $deliveryTransportAmount,
                        'currency' => 'TZS',
                        'category' => 'transport',
                        'description' => $validated['transport_description'] ?? null,
                        'incurred_at' => now(),
                    ]);
                }

                $order->update(['status' => 'delivered']);
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->back()
            ->with('success', 'Delivery recorded and order marked as delivered successfully.');
    }

    /**
     * Mark order as paid (manual payment confirmation).
     */
    public function markAsPaid(Request $request, Order $order)
    {
        $validated = $request->validate([
            'payment_method' => ['nullable', 'string', 'max:50'],
            'payment_reference' => ['nullable', 'string', 'max:255'],
        ]);

        // Generate a default payment reference if none provided
        $paymentReference = $validated['payment_reference'] ?? 'MANUAL-' . $order->id . '-' . now()->format('YmdHis');

        $paymentService = app(\App\Services\PaymentService::class);
        
        $success = $paymentService->processPayment($order, [
            'method' => $validated['payment_method'] ?? 'manual',
            'reference' => $paymentReference,
        ]);

        if ($success) {
            return redirect()->back()
                ->with('success', 'Order marked as paid and profiles activated successfully.');
        }

        return redirect()->back()
            ->with('error', 'Failed to process payment.');
    }

    /**
     * Refund an order.
     */
    public function refund(Request $request, Order $order, OrderPaymentService $paymentService)
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $paymentService->handleRefund($order, $validated['reason'] ?? null);

            return redirect()->back()
                ->with('success', 'Order refunded successfully. Associated profile has been expired.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to refund order: ' . $e->getMessage());
        }
    }
}

