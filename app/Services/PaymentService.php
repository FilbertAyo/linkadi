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
                
                // Activate all NFC cards and their profiles
                $nfcCards = NfcCard::where('order_id', $lockedOrder->id)->lockForUpdate()->get();
                
                foreach ($nfcCards as $card) {
                    $cardStartDate = $card->expires_at && $card->expires_at->isFuture()
                        ? $card->expires_at->copy()
                        : now();

                    // Activate card
                    $card->update([
                        'status' => 'pending_production',
                        'activated_at' => $card->activated_at ?? now(),
                        'expires_at' => $cardStartDate->addMonths(12),
                    ]);
                    
                    // Activate profile
                    $profile = $card->profile;
                    if ($profile) {
                        $profile->renew(12);
                    }
                }
                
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

