<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ZenoPayService
{
    /**
     * Initiate a ZenoPay mobile money payment for an order.
     *
     * @return array{success: bool, message: string, order_id?: string}
     */
    public function initiatePayment(Order $order, string $phone, string $email, string $name, bool $force = false): array
    {
        $apiKey = config('zenopay.api_key');
        $apiUrl = config('zenopay.api_url');
        $webhookUrl = rtrim(config('app.url'), '/') . config('zenopay.webhook_path');

        if (empty($apiKey) || empty($apiUrl)) {
            Log::warning('ZenoPay config missing', ['has_key' => !empty($apiKey), 'has_url' => !empty($apiUrl)]);

            return [
                'success' => false,
                'message' => 'Payment provider is not configured. Please try again later.',
            ];
        }

        if ($order->payment_status === 'paid') {
            return [
                'success' => false,
                'message' => 'This order has already been paid.',
            ];
        }

        if (!$force && $order->payment_status === 'pending' && !empty($order->zenopay_order_id)) {
            return [
                'success' => true,
                'message' => 'Payment already initiated. Complete the prompt on your phone.',
                'order_id' => $order->zenopay_order_id,
            ];
        }

        $amount = (int) round((float) $order->total_price);
        if ($amount <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid order amount.',
            ];
        }

        // Enforce 07XXXXXXXX only (10 digits)
        $phone = preg_replace('/\s+/', '', $phone);
        if (str_starts_with($phone, '255') && strlen($phone) >= 12) {
            $phone = '0' . substr($phone, 3, 9);
        } elseif (str_starts_with($phone, '+255') && strlen($phone) >= 13) {
            $phone = '0' . substr($phone, 4, 9);
        }
        if (!preg_match('/^07[0-9]{8}$/', $phone)) {
            return [
                'success' => false,
                'message' => 'Phone must be 10 digits starting with 07 (e.g. 0755237692).',
            ];
        }

        $orderId = (string) Str::uuid();
        $payload = [
            'order_id' => $orderId,
            'buyer_email' => $email,
            'buyer_name' => $name,
            'buyer_phone' => $phone,
            'amount' => $amount,
            'webhook_url' => $webhookUrl,
        ];

        $attempt = 0;
        // Avoid duplicate push prompts caused by client-side/API retries.
        $maxAttempts = 1;

        while ($attempt < $maxAttempts) {
            $attempt++;

            try {
                $response = Http::timeout(25)
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                        'x-api-key' => $apiKey,
                    ])
                    ->post($apiUrl, $payload);

                $data = $response->json() ?? [];
                $zeno = $data['zenopay_response'] ?? [];
                $resultcode = $data['resultcode'] ?? $zeno['resultcode'] ?? null;
                $result = $data['result'] ?? $zeno['result'] ?? null;
                $status = $data['status'] ?? $zeno['status'] ?? null;
                $ok = $response->successful() && (
                    $resultcode === '000' ||
                    (is_string($result) && strtoupper($result) === 'SUCCESS') ||
                    (is_string($status) && strtolower($status) === 'success')
                );

                if ($ok) {
                    $order->update([
                        'zenopay_order_id' => $orderId,
                        'payment_method' => 'zenopay',
                        'payment_status' => 'pending',
                    ]);

                    Log::info('ZenoPay payment initiated', [
                        'order_id' => $order->id,
                        'zenopay_order_id' => $orderId,
                        'amount' => $amount,
                        'attempt' => $attempt,
                    ]);

                    $msg = $data['message'] ?? $zeno['message'] ?? 'Payment initiated. Check your phone for the prompt.';
                    return [
                        'success' => true,
                        'message' => $msg,
                        'order_id' => $orderId,
                    ];
                }

                $message = $data['message'] ?? $zeno['message'] ?? $data['msg'] ?? 'Payment initiation failed.';
                Log::warning('ZenoPay initiation failed', [
                    'order_id' => $order->id,
                    'zenopay_order_id' => $orderId,
                    'attempt' => $attempt,
                    'http_status' => $response->status(),
                    'full_response' => $data,
                ]);

                if ($attempt >= $maxAttempts) {
                    return [
                        'success' => false,
                        'message' => is_string($message) && strlen($message) > 0 ? $message : 'Payment prompt could not be sent. Please try again in a moment.',
                    ];
                }
            } catch (\Exception $e) {
                Log::error('ZenoPay API error', [
                    'order_id' => $order->id,
                    'zenopay_order_id' => $orderId,
                    'attempt' => $attempt,
                    'error' => $e->getMessage(),
                ]);

                if ($attempt >= $maxAttempts) {
                    return [
                        'success' => false,
                        'message' => 'Unable to reach payment provider. Please try again in a moment.',
                    ];
                }
            }
        }

        return [
            'success' => false,
            'message' => 'Payment prompt could not be sent. Please try again.',
        ];
    }

    /**
     * Check payment status from ZenoPay (for polling).
     *
     * @return array{success: bool, status?: string, reference?: string, transaction_id?: string, message?: string}
     */
    public function checkStatus(string $zenopayOrderId): array
    {
        $apiKey = config('zenopay.api_key');
        $statusUrl = config('zenopay.status_url');

        if (empty($apiKey) || empty($statusUrl)) {
            return ['success' => false, 'message' => 'Config missing'];
        }

        try {
            $url = rtrim($statusUrl, '?') . '?order_id=' . urlencode($zenopayOrderId);
            $response = Http::timeout(15)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'x-api-key' => $apiKey,
                ])
                ->get($url);

            $data = $response->json();

            if (!$response->successful()) {
                return [
                    'success' => false,
                    'message' => $data['message'] ?? 'Status check failed',
                ];
            }

            // Doc shows data as array of items
            $items = $data['data'] ?? [];
            $item = is_array($items) && isset($items[0]) ? $items[0] : (is_array($items) ? $items : []);
            $paymentStatus = $item['payment_status'] ?? $item['status'] ?? null;
            $reference = $item['reference'] ?? null;
            $transactionId = $item['transid'] ?? $item['transactionId'] ?? null;

            return [
                'success' => true,
                'status' => $paymentStatus,
                'reference' => $reference,
                'transaction_id' => $transactionId,
                'message' => $data['message'] ?? null,
            ];
        } catch (\Exception $e) {
            Log::warning('ZenoPay status check failed', [
                'zenopay_order_id' => $zenopayOrderId,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}
