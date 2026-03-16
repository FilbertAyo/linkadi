<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use Illuminate\Database\Seeder;

class LegalSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $systemUserId = null;

        AppSetting::updateOrCreate(
            ['key' => 'legal.privacy'],
            ['value' => <<<TEXT
Linkadi ("we", "our", or "us") is committed to protecting your privacy. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you use our website and services, including our digital identity and NFC business card platform.

We may collect:
- Account information (name, email, phone, password)
- Profile information (business name, title, contact details, social links, photos, etc.)
- Order information (shipping address, payment details processed by our providers, order history)
- Communications you send to us

We use this information to provide and improve our services, process orders, display your digital profile, send transactional emails, respond to support requests, and comply with legal obligations.

We do not sell your personal information. We share it only with service providers that support our operations, when required by law, or with your consent.

You can access, update, or delete your account and profile information via your dashboard, and you may contact us to exercise other rights in accordance with applicable law.
TEXT,
             'updated_by' => $systemUserId,
            ]
        );

        AppSetting::updateOrCreate(
            ['key' => 'legal.terms'],
            ['value' => <<<TEXT
By accessing or using Linkadi's website and services (the "Service"), you agree to be bound by these Terms of Service.

1. Description of Service
Linkadi provides a digital identity and NFC business card platform. You can create and manage a digital profile, order NFC cards and related products, and share your profile via NFC tap or QR code.

2. Accounts
You must provide accurate information and keep your login credentials secure. You are responsible for all activity under your account.

3. Acceptable Use
You may not use the Service to break any laws, infringe on others' rights, or interfere with the platform (for example by sending spam, attempting to hack accounts, or distributing malware).

4. Orders & Payments
Orders are subject to availability and our acceptance. Prices are generally in TZS unless stated otherwise. Payments are processed via our payment providers (e.g. mobile money). We are not responsible for delays outside our reasonable control.

5. Intellectual Property
You own the content you upload, but grant us a license to use it as needed to provide the Service. Linkadi’s name, logo, and platform technology remain our property.

6. Disclaimers & Limitation of Liability
The Service is provided "as is" and "as available" without warranties of any kind. To the fullest extent permitted by law, we are not liable for indirect or consequential damages arising from your use of the Service.

7. Changes
We may update these Terms from time to time. Continued use of the Service after changes means you accept the updated Terms.
TEXT,
             'updated_by' => $systemUserId,
            ]
        );
    }
}

