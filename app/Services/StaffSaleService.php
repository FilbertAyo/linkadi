<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\NfcCard;
use App\Models\Order;
use App\Models\Profile;
use App\Models\StaffSale;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StaffSaleService
{
    /**
     * Record a sale: card is assigned to staff, we mark it sold and optionally link to customer.
     *
     * @param int $staffId Staff member recording the sale (must own the card)
     * @param string $cardNumber Card number or QR identifier
     * @param array $payload payment_method, payment_reference, profile_id (optional), user_id (optional), notes
     */
    public function recordSale(int $staffId, string $cardNumber, array $payload): array
    {
        $card = NfcCard::where('card_number', $cardNumber)
            ->orWhere('qr_code', $cardNumber)
            ->first();

        if (!$card) {
            return ['success' => false, 'message' => 'Card not found.'];
        }

        if ((int) $card->assigned_staff_id !== (int) $staffId) {
            return ['success' => false, 'message' => 'This card is not assigned to you.'];
        }

        if (in_array($card->status, ['activated', 'expired'], true)) {
            return ['success' => false, 'message' => 'Card is already sold or activated.'];
        }

        $profileId = $payload['profile_id'] ?? null;
        $userId = $payload['user_id'] ?? null;
        $orderId = $payload['order_id'] ?? null;

        if ($profileId) {
            $profile = Profile::find($profileId);
            if ($profile) {
                $userId = $userId ?? $profile->user_id;
            }
        }

        DB::transaction(function () use ($card, $staffId, $payload, $profileId, $userId, $orderId) {
            $card->user_id = $userId;
            $card->profile_id = $profileId;
            $card->order_id = $orderId;
            $card->activated_at = $card->activated_at ?? now();
            $card->expires_at = $card->expires_at ?? now()->addMonths(12);
            $card->status = 'activated';
            $card->save();

            StaffSale::create([
                'staff_id' => $staffId,
                'nfc_card_id' => $card->id,
                'profile_id' => $profileId,
                'user_id' => $userId,
                'order_id' => $orderId,
                'payment_method' => $payload['payment_method'] ?? null,
                'payment_reference' => $payload['payment_reference'] ?? null,
                'sold_at' => now(),
                'notes' => $payload['notes'] ?? null,
            ]);

            AuditLog::log('inventory.cards.sold', $card, [], [
                'card_number' => $card->card_number,
                'staff_id' => $staffId,
                'profile_id' => $profileId,
            ], "Card {$card->card_number} sold by staff.");
        });

        return ['success' => true, 'card' => $card->fresh()];
    }
}
