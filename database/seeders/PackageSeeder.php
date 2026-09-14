<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\PackagePricingTier;
use App\Models\PackageSubscriptionTier;
use Illuminate\Database\Seeder;

class PackageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // NFC Card Package
        $nfcCard = Package::query()->firstOrCreate(
            ['slug' => 'nfc-card'],
            [
                'name' => 'NFC Card',
                'description' => 'A simple, elegant NFC card that stores your digital profile URL. Perfect for professionals who want a clean, minimalist design. Includes 1 year subscription. Printing option available.',
                'type' => 'nfc_card',
                'is_active' => true,
                'display_order' => 1,
                'base_price' => 30000.00,
                'subscription_renewal_price' => 10000.00,
                'subscription_duration_days' => 365,
                'enable_multi_year_subscriptions' => true,
                'printing_fee' => 6000.00,
                'card_colors' => [
                    'white',
                    'black',
                    'blue',
                    'red',
                    'green',
                    'gold',
                    'silver',
                ],
                'features' => [
                    '1 year subscription included',
                    'Multi-year discounts available',
                    'Free shipping',
                    'QR code included',
                    'Lifetime profile updates',
                    'Works with all NFC-enabled devices',
                    'Multiple color options',
                ],
            ]
        );

        if ($nfcCard->subscriptionTiers()->doesntExist()) {
            PackageSubscriptionTier::create([
                'package_id' => $nfcCard->id,
                'years' => 1,
                'price' => 30000.00,
                'discount_percentage' => 0,
                'label' => null,
                'is_active' => true,
                'display_order' => 1,
            ]);

            PackageSubscriptionTier::create([
                'package_id' => $nfcCard->id,
                'years' => 2,
                'price' => 39500.00,
                'discount_percentage' => 5.00,
                'label' => 'Save 500 TZS',
                'is_active' => true,
                'display_order' => 2,
            ]);

            PackageSubscriptionTier::create([
                'package_id' => $nfcCard->id,
                'years' => 3,
                'price' => 48500.00,
                'discount_percentage' => 10.00,
                'label' => 'Best Value - Save 1,500 TZS',
                'is_active' => true,
                'display_order' => 3,
            ]);
        }

        // Classic Business Cards Package
        $classic = Package::query()->firstOrCreate(
            ['slug' => 'classic-business-card'],
            [
                'name' => 'Classic Business Card',
                'description' => 'Traditional business cards with QR codes linking to your digital profile. Perfect for bulk orders with volume discounts. Design service available.',
                'type' => 'classic',
                'is_active' => true,
                'display_order' => 2,
                'design_fee' => 10000.00,
                'features' => [
                    'Bulk pricing available',
                    'Free shipping on orders 100+',
                    'Custom printing included',
                    'QR code on every card',
                    'Design service available',
                    'Volume discounts',
                ],
            ]
        );

        if ($classic->pricingTiers()->doesntExist()) {
            PackagePricingTier::create([
                'package_id' => $classic->id,
                'min_quantity' => 1,
                'max_quantity' => 100,
                'price_per_unit' => 2500.00,
                'is_active' => true,
            ]);

            PackagePricingTier::create([
                'package_id' => $classic->id,
                'min_quantity' => 101,
                'max_quantity' => 500,
                'price_per_unit' => 2000.00,
                'is_active' => true,
            ]);

            PackagePricingTier::create([
                'package_id' => $classic->id,
                'min_quantity' => 501,
                'max_quantity' => null,
                'price_per_unit' => 1750.00,
                'is_active' => true,
            ]);
        }
    }
}
