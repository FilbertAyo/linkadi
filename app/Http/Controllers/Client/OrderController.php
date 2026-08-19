<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ZenoPayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    /**
     * Display a listing of the user's orders.
     */
    public function index(Request $request)
    {
        $query = Auth::user()->orders()
            ->with(['package', 'nfcCards.profile'])
            ->latest();
        
        // Filter by status if provided
        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        
        // Filter by payment status if provided
        if ($request->has('payment_status') && $request->payment_status !== 'all') {
            $query->where('payment_status', $request->payment_status);
        }
        
        $orders = $query->paginate(15);
        
        // Get counts for filter badges
        $statusCounts = [
            'all' => Auth::user()->orders()->count(),
            'pending' => Auth::user()->orders()->where('status', 'pending')->count(),
            'processing' => Auth::user()->orders()->where('status', 'processing')->count(),
            'shipped' => Auth::user()->orders()->where('status', 'shipped')->count(),
            'delivered' => Auth::user()->orders()->where('status', 'delivered')->count(),
        ];
        
        $paymentStatusCounts = [
            'all' => Auth::user()->orders()->count(),
            'pending' => Auth::user()->orders()->where('payment_status', 'pending')->count(),
            'paid' => Auth::user()->orders()->where('payment_status', 'paid')->count(),
        ];
        
        return view('client.orders.index', compact('orders', 'statusCounts', 'paymentStatusCounts'));
    }

    /**
     * Display the specified order.
     */
    public function show(Order $order)
    {
        // Ensure user can only view their own orders
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Unauthorized access to this order.');
        }

        $order->load(['package', 'nfcCards.profile']);

        return view('client.orders.show', compact('order'));
    }
    
    /**
     * Show payment page for an order.
     */
    public function payment(Order $order)
    {
        // Ensure user can only pay for their own orders
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Unauthorized access to this order.');
        }
        
        // Check if order is already paid
        if ($order->payment_status === 'paid') {
            return redirect()->route('dashboard.orders.show', $order)
                ->with('info', 'This order has already been paid.');
        }
        
        // Check if order is cancelled
        if ($order->status === 'cancelled') {
            return redirect()->route('dashboard.orders.show', $order)
                ->with('error', 'This order has been cancelled.');
        }
        
        $order->load(['package', 'nfcCards.profile']);
        
        return view('client.orders.payment', compact('order'));
    }
    
    /**
     * Process payment for an order.
     */
    public function processPayment(Order $order, Request $request, ZenoPayService $zenopayService)
    {
        // Ensure user can only pay for their own orders
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Unauthorized access to this order.');
        }
        
        // Check if order is already paid
        if ($order->payment_status === 'paid') {
            return redirect()->route('dashboard.orders.show', $order)
                ->with('info', 'This order has already been paid.');
        }

        $paymentMethod = $request->input('payment_method');

        // ZenoPay online payment
        if ($paymentMethod === 'zenopay') {
            $validated = $request->validate([
                'payment_method' => ['required', 'in:zenopay'],
                'phone_number' => ['required', 'regex:/^0[67][0-9]{8}$/', 'size:10'],
                'buyer_email' => ['nullable', 'email'],
                'buyer_name' => ['nullable', 'string', 'max:255'],
                'retry' => ['nullable', 'boolean'],
            ], [
                'phone_number.regex' => 'Phone must be 10 digits starting with 06 or 07 (e.g. 0755237692 or 0655123456).',
                'phone_number.size' => 'Phone must be exactly 10 digits (e.g. 0755237692).',
            ]);
            $retry = (bool) ($validated['retry'] ?? false);
            $waiting = (bool) $request->session()->get('zenopay_waiting_'.$order->id);

            if ($waiting && !empty($order->zenopay_order_id) && !$retry) {
                return redirect()->route('dashboard.orders.payment', $order)
                    ->with('info', 'Payment is already in progress. If your phone did not receive a prompt, use "Resend prompt".');
            }

            // Clicking Pay again after leaving/cancelling is an explicit new prompt.
            if (!$retry && !$waiting && !empty($order->zenopay_order_id)) {
                $retry = true;
            }

            if ($retry && $order->updated_at && $order->updated_at->gt(now()->subSeconds(5))) {
                return redirect()->route('dashboard.orders.payment', $order)
                    ->with('info', 'Please wait a few seconds before sending another prompt.');
            }

            $email = $validated['buyer_email'] ?? Auth::user()->email ?? '';
            $name = $validated['buyer_name'] ?? Auth::user()->name ?? '';
            $result = $zenopayService->initiatePayment($order, $validated['phone_number'], $email, $name, $retry);
            $keepInputs = $request->only('phone_number', 'buyer_email', 'buyer_name');
            if ($result['success']) {
                $request->session()->put('zenopay_waiting_'.$order->id, true);

                return redirect()->route('dashboard.orders.payment', $order)
                    ->with('success', $result['message'])
                    ->withInput($keepInputs);
            }
            return redirect()->back()
                ->with('error', $result['message'])
                ->withInput($keepInputs);
        }

        // Legacy/mock: other mobile money methods (mpesa, tigo_pesa, etc.)
        $validated = $request->validate([
            'payment_method' => ['required', 'in:mpesa,tigo_pesa,airtel_money,halopesa'],
            'phone_number' => ['required', 'regex:/^0[67][0-9]{8}$/'],
        ]);
        
        // For now, simulate successful payment (mock data)
        // In production, this would integrate with actual payment gateway
        
        // Update order with payment info
        $order->update([
            'payment_method' => $validated['payment_method'],
            'payment_reference' => 'TXN' . strtoupper($validated['payment_method']) . time(),
            'payment_status' => 'paid',
            'paid_at' => now(),
            'status' => 'processing',
        ]);
        
        // Handle renewal orders vs new card orders
        $subscriptionYears = $order->subscription_years ?? 1;
        $durationDays = ($order->package->subscription_duration_days ?? 365) * $subscriptionYears;
        
        // Check if this is a renewal order (has profile_id directly)
        if ($order->profile_id) {
            // This is a subscription renewal
            $profile = \App\Models\Profile::find($order->profile_id);
            if ($profile && $profile->user_id === Auth::id()) {
                // Calculate new expiration date (extend from current expiration or now if expired)
                $startDate = $profile->expires_at && $profile->expires_at->isFuture()
                    ? $profile->expires_at
                    : now();
                
                $profile->update([
                    'status' => 'published',
                    'published_at' => $profile->published_at ?? now(),
                    'expires_at' => $startDate->copy()->addDays($durationDays),
                    'order_id' => $order->id,
                ]);
                
                // Log renewal
                \Illuminate\Support\Facades\Log::info('Subscription renewal payment processed', [
                    'order_id' => $order->id,
                    'profile_id' => $profile->id,
                    'user_id' => Auth::id(),
                    'years' => $subscriptionYears,
                    'new_expires_at' => $profile->expires_at,
                ]);
            }
        } else {
            // This is a new card order
            $breakdown = $order->pricing_breakdown ?? [];
            $cardConfigs = $breakdown['card_configurations'] ?? [];
            
            foreach ($cardConfigs as $config) {
                $profile = \App\Models\Profile::find($config['profile_id']);
                if ($profile && $profile->user_id === Auth::id()) {
                    $profile->update([
                        'status' => 'published',
                        'published_at' => $profile->published_at ?? now(),
                        'expires_at' => now()->addDays($durationDays),
                    ]);
                }
            }
        }
        
        // Log the payment
        \Illuminate\Support\Facades\Log::info('Payment processed', [
            'order_id' => $order->id,
            'user_id' => Auth::id(),
            'method' => $validated['payment_method'],
            'phone' => $validated['phone_number'],
            'amount' => $order->total_price,
            'is_renewal' => $order->profile_id !== null,
        ]);
        
        // Different success message for renewals
        $successMessage = $order->profile_id 
            ? "Payment successful! Your subscription has been renewed for {$subscriptionYears} " . \Illuminate\Support\Str::plural('year', $subscriptionYears) . "."
            : 'Payment successful! Your order is now being processed. Cards will be delivered in 5-7 business days.';
        
        return redirect()->route('dashboard.orders.show', $order)
            ->with('success', $successMessage);
    }
    
    /**
     * Cancel only the current ZenoPay STK session (not the order itself).
     * Clears zenopay_order_id so the payment page shows a fresh form; the order stays
     * 'pending' so the user can retry immediately. A late webhook can still flip the
     * order to 'paid' if the customer completes the STK push on their phone.
     */
    public function cancelPayment(Order $order, Request $request)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Unauthorized access to this order.');
        }

        // End this browser's waiting session only. Keep zenopay_order_id so a late
        // webhook can still mark the order paid. We never call ZenoPay again from here.
        $request->session()->forget('zenopay_waiting_'.$order->id);

        Log::info('User left or cancelled ZenoPay waiting session (order kept pending)', [
            'order_id' => $order->id,
            'user_id' => Auth::id(),
            'source' => $request->input('source', $request->query('source', 'link')),
        ]);

        if ($request->expectsJson() || $request->ajax() || $request->boolean('beacon')) {
            return response()->noContent();
        }

        return redirect()->route('dashboard.orders.payment', $order)
            ->with('info', 'Payment prompt cancelled. You can start a new payment anytime.');
    }

    /**
     * Return payment status as JSON (for polling).
     * Only reads from DB – does not call ZenoPay, so the phone prompt is never triggered by polling.
     */
    public function paymentStatus(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $order->refresh();

        return response()->json([
            'status' => $order->payment_status,
        ]);
    }

    /**
     * Show pending payment orders (cart/invoices).
     */
    public function pending()
    {
        $orders = Auth::user()->orders()
            ->where('payment_status', 'pending')
            ->with(['package'])
            ->latest()
            ->paginate(15);
        
        return view('client.orders.pending', compact('orders'));
    }
}
