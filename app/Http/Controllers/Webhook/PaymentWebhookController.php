<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentWebhookController extends Controller
{
    protected $paymentService;
    
    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }
    
    /**
     * Handle M-Pesa webhook.
     */
    public function mpesa(Request $request)
    {
        Log::info('M-Pesa webhook received', $request->all());
        
        $success = $this->paymentService->handleWebhook('mpesa', $request->all());
        
        return response()->json([
            'success' => $success,
            'message' => $success ? 'Webhook processed' : 'Webhook processing failed',
        ]);
    }
    
    /**
     * Handle Stripe webhook.
     */
    public function stripe(Request $request)
    {
        Log::info('Stripe webhook received', $request->all());
        
        $success = $this->paymentService->handleWebhook('stripe', $request->all());
        
        return response()->json([
            'success' => $success,
            'message' => $success ? 'Webhook processed' : 'Webhook processing failed',
        ]);
    }

    /**
     * Handle ZenoPay payment webhook.
     */
    public function zenopay(Request $request)
    {
        $apiKey = config('zenopay.api_key');
        $incomingKey = (string) $request->header('x-api-key', '');
        if (empty($apiKey) || $incomingKey === '' || !hash_equals((string) $apiKey, $incomingKey)) {
            Log::warning('ZenoPay webhook unauthorized', ['has_header' => $request->hasHeader('x-api-key')]);

            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $payload = $request->all();
        Log::info('ZenoPay webhook received', $payload);

        $orderId = $payload['order_id'] ?? null;
        $paymentStatus = strtoupper(trim((string) ($payload['payment_status'] ?? '')));
        $reference = $payload['reference'] ?? null;

        if (!$orderId || !$paymentStatus) {
            return response()->json(['error' => 'Missing required fields'], 400);
        }

        $result = DB::transaction(function () use ($orderId, $paymentStatus, $reference) {
            $order = \App\Models\Order::where('zenopay_order_id', $orderId)->lockForUpdate()->first();

            if (!$order) {
                Log::warning('ZenoPay webhook order not found', ['zenopay_order_id' => $orderId]);

                return ['http' => 404, 'payload' => ['error' => 'Order not found']];
            }

            if (in_array($paymentStatus, ['COMPLETED', 'SUCCESS', 'PAID'], true)) {
                if ($order->payment_status === 'paid') {
                    return ['http' => 200, 'payload' => ['message' => 'Already processed']];
                }

                $success = $this->paymentService->processPayment($order, [
                    'method' => 'zenopay',
                    'reference' => $reference,
                ]);

                if (!$success) {
                    Log::error('ZenoPay webhook processPayment failed', ['order_id' => $order->id]);

                    return ['http' => 500, 'payload' => ['error' => 'Internal server error']];
                }

                return [
                    'http' => 200,
                    'payload' => [
                        'message' => 'Payment processed successfully',
                        'payment_id' => $order->id,
                        'order_id' => $orderId,
                    ],
                ];
            }

            if (in_array($paymentStatus, ['FAILED', 'CANCELLED', 'EXPIRED', 'REJECTED'], true)) {
                $mappedStatus = $paymentStatus === 'CANCELLED' ? 'cancelled' : 'failed';
                if ($order->payment_status === 'pending') {
                    $order->update([
                        'payment_status' => $mappedStatus,
                        'payment_method' => $order->payment_method ?: 'zenopay',
                        'payment_reference' => $order->payment_reference ?: $reference,
                    ]);
                }

                return ['http' => 200, 'payload' => ['message' => 'Payment status recorded']];
            }

            return ['http' => 200, 'payload' => ['message' => 'Status ignored']];
        });

        return response()->json($result['payload'], $result['http']);
    }
    
    /**
     * Manual payment confirmation (admin only).
     */
    public function manualConfirm(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'payment_reference' => 'required|string|max:255',
        ]);
        
        $order = \App\Models\Order::findOrFail($validated['order_id']);
        
        $success = $this->paymentService->processPayment($order, [
            'method' => 'manual',
            'reference' => $validated['payment_reference'],
        ]);
        
        if ($success) {
            return redirect()->back()->with('success', 'Payment confirmed successfully.');
        }
        
        return redirect()->back()->with('error', 'Failed to confirm payment.');
    }
}
