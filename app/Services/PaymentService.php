<?php

namespace App\Services;

use App\Models\NfcCard;
use App\Models\Order;
use App\Models\Profile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    /**
     * Process payment and activate profiles.
     */
    public function processPayment(Order $order, array $paymentData): bool
    {
        try {
            DB::transaction(function () use ($order, $paymentData) {
                $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->first();
                if (!$lockedOrder) {
                    throw new \RuntimeException('Order not found during payment processing.');
                }

                if ($lockedOrder->payment_status === 'paid') {
                    Log::info('Payment already processed, skipping duplicate', [
                        'order_id' => $lockedOrder->id,
                        'reference' => $paymentData['reference'] ?? null,
                    ]);
                    return;
                }

                // Update order payment status
                $lockedOrder->update([
                    'payment_status' => 'paid',
                    'payment_method' => $paymentData['method'] ?? $lockedOrder->payment_method ?? 'manual',
                    'payment_reference' => $paymentData['reference'] ?? $lockedOrder->payment_reference,
                    'paid_at' => now(),
                    'status' => 'processing',
                ]);

                // Activate NFC cards and every profile linked to this order
                // (covers new orders with cards AND renewal orders without cards).
                $this->activateOrderEntities($lockedOrder);

                Log::info('Payment processed successfully', [
                    'order_id' => $lockedOrder->id,
                    'amount' => $lockedOrder->total_price,
                    'method' => $paymentData['method'] ?? $lockedOrder->payment_method ?? 'manual',
                ]);
            });
            
            return true;
        } catch (\Exception $e) {
            Log::error('Payment processing failed', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
            
            return false;
        }
    }

    /**
     * Activate all NFC cards and profiles linked to a paid order.
     *
     * Handles three linkage patterns:
     *  - Profiles linked through NFC cards (initial card orders)
     *  - order->profile_id (single-profile renewal)
     *  - profiles with order_id = this order (bulk renewal)
     *
     * Safe to call more than once: each profile is only renewed once per call
     * and renew() extends from the current expiry when still in the future.
     *
     * @return int Number of profiles activated
     */
    public function activateOrderEntities(Order $order): int
    {
        $months = max(1, (int) ($order->subscription_years ?? 1)) * 12;
        $processedProfileIds = [];

        // 1. NFC cards and their profiles.
        $nfcCards = NfcCard::where('order_id', $order->id)->lockForUpdate()->get();
        foreach ($nfcCards as $card) {
            $cardStartDate = $card->expires_at && $card->expires_at->isFuture()
                ? $card->expires_at->copy()
                : now();

            $card->update([
                'status' => in_array($card->status, ['delivered', 'shipped', 'produced', 'in_production', 'activated'])
                    ? $card->status
                    : 'pending_production',
                'activated_at' => $card->activated_at ?? now(),
                'expires_at' => $cardStartDate->addMonths($months),
            ]);

            $profile = $card->profile;
            if ($profile && !in_array($profile->id, $processedProfileIds, true)) {
                $profile->renew($months);
                $processedProfileIds[] = $profile->id;
            }
        }

        // 2. Profiles linked directly to the order (renewals have no NFC card).
        $profileIds = Profile::where('order_id', $order->id)->pluck('id')->all();
        if ($order->profile_id) {
            $profileIds[] = $order->profile_id;
        }

        foreach (array_unique($profileIds) as $profileId) {
            if (in_array($profileId, $processedProfileIds, true)) {
                continue;
            }

            $profile = Profile::whereKey($profileId)->lockForUpdate()->first();
            if ($profile) {
                $profile->renew($months);
                $processedProfileIds[] = $profile->id;
            }
        }

        return count($processedProfileIds);
    }

    /**
     * Handle webhook from payment gateway.
     */
    public function handleWebhook(string $provider, array $payload): bool
    {
        try {
            // Verify webhook signature (implement per provider)
            $isValid = $this->verifyWebhookSignature($provider, $payload);
            
            if (!$isValid) {
                Log::warning('Invalid webhook signature', ['provider' => $provider]);
                return false;
            }
            
            // Extract order reference from payload
            $orderReference = $this->extractOrderReference($provider, $payload);
            $order = Order::find($orderReference);
            
            if (!$order) {
                Log::warning('Order not found in webhook', ['reference' => $orderReference]);
                return false;
            }
            
            // Check payment status
            $paymentStatus = $this->extractPaymentStatus($provider, $payload);
            
            if ($paymentStatus === 'success') {
                return $this->processPayment($order, [
                    'method' => $provider,
                    'reference' => $this->extractTransactionId($provider, $payload),
                ]);
            }
            
            return true;
        } catch (\Exception $e) {
            Log::error('Webhook processing failed', [
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);
            
            return false;
        }
    }
    
    /**
     * Verify webhook signature.
     */
    protected function verifyWebhookSignature(string $provider, array $payload): bool
    {
        // Implement signature verification per provider
        // For now, return true (implement in production)
        return true;
    }
    
    /**
     * Extract order reference from webhook payload.
     */
    protected function extractOrderReference(string $provider, array $payload): ?string
    {
        return match($provider) {
            'mpesa' => $payload['order_id'] ?? null,
            'stripe' => $payload['metadata']['order_id'] ?? null,
            default => null,
        };
    }
    
    /**
     * Extract payment status from webhook payload.
     */
    protected function extractPaymentStatus(string $provider, array $payload): string
    {
        return match($provider) {
            'mpesa' => $payload['status'] === 'completed' ? 'success' : 'failed',
            'stripe' => $payload['status'] === 'succeeded' ? 'success' : 'failed',
            default => 'unknown',
        };
    }
    
    /**
     * Extract transaction ID from webhook payload.
     */
    protected function extractTransactionId(string $provider, array $payload): ?string
    {
        return match($provider) {
            'mpesa' => $payload['transaction_id'] ?? null,
            'stripe' => $payload['id'] ?? null,
            default => null,
        };
    }
    
    /**
     * Initiate M-Pesa payment.
     */
    public function initiateMpesaPayment(Order $order, string $phoneNumber): array
    {
        // Placeholder for M-Pesa STK Push implementation
        return [
            'success' => false,
            'message' => 'M-Pesa integration coming soon',
            'checkout_request_id' => null,
        ];
    }
    
    /**
     * Initiate Stripe payment.
     */
    public function initiateStripePayment(Order $order): array
    {
        // Placeholder for Stripe payment intent
        return [
            'success' => false,
            'message' => 'Stripe integration coming soon',
            'client_secret' => null,
        ];
    }
}

