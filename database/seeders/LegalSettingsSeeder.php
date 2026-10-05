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

        AppSetting::firstOrCreate(
            ['key' => 'legal.privacy'],
            ['value' => <<<TEXT
Linkadi ("we", "our", or "us") respects your privacy. This Privacy Policy explains how we collect, use, share, and protect personal information when you use the Linkadi website, dashboard, and services (the "Service"). Our main service is digital event invitations: creating invitation cards, managing guest lists, sending invitations by WhatsApp and SMS, collecting RSVPs, and checking guests in with QR codes. We also offer digital profiles and NFC cards.

This policy covers two groups of people:
- Users: people who create an account with us, such as event hosts, organizers, and NFC card customers.
- Guests: people whose details a host adds to an event so they can receive an invitation.

1. Information We Collect

From users:
- Account details: name, email address, phone number, and password (stored in encrypted form).
- Event details: event name, date, venue, host and honoree names, photos, designs, messages, and other content you add to an invitation.
- Guest lists you upload or enter: guest names, phone numbers, card types, number of seats, and notes.
- Order and payment details: packages purchased, amounts, order history, and the mobile number used to pay. Payments are processed by our payment provider. We do not store your mobile money PIN or card details.
- Profile and NFC card details (if you use them): business name, job title, contact details, social links, photos, and shipping address.
- Messages you send us through the contact form, email, WhatsApp, or phone.

About guests:
- Details provided by the host: name, phone number, card type, and number of seats.
- Details guests provide: RSVP response (attending or not), number of people attending, and any message to the host.
- Event activity: whether an invitation was delivered or opened, RSVP time, and QR check-in time at the event.

Collected automatically:
- Device and usage information, such as IP address, browser type, pages visited, and the date and time of visits.
- Cookies needed to keep you signed in, keep your account secure, and remember your preferences.

2. How We Use Information

We use personal information to:
- Create and manage accounts and events.
- Design and display digital invitation cards.
- Send invitations, reminders, and event updates to guests by WhatsApp, SMS, or email on the host's instructions.
- Collect RSVPs and show hosts their guest responses and attendance.
- Create QR codes and verify guests at the event entrance.
- Process payments, orders, and NFC card production and delivery.
- Send service messages such as one-time verification codes (OTP), receipts, and account notices.
- Provide customer support and respond to your messages.
- Prevent fraud, spam, and misuse, and keep the Service secure.
- Improve the Service and meet our legal obligations.

We do not use guest phone numbers for our own marketing. We contact guests only about the event they were invited to.

3. Hosts' Responsibility for Guest Information

When a host adds guests to an event, the host decides whose details to add and what messages to send. The host must have the right to share those details with us and to invite those guests. Linkadi processes guest information on behalf of the host, only to deliver the event service. A guest who does not want to receive messages about an event can contact the host or us.

4. How We Share Information

We do not sell personal information. We share it only as follows:
- With the event host: guest RSVP responses, messages, and check-in status are visible to the host and to the event staff the host authorizes.
- On the invitation page: event details on an invitation are visible to anyone who has the invitation link. Hosts should share links only with intended guests.
- With service providers who help us run the Service, including messaging providers (for example, Twilio and Meta for WhatsApp, and Beem for SMS), our payment provider (for example, ZenoPay for mobile money), email delivery providers, and hosting and storage providers. These providers may only use the information to perform services for us.
- When required by law, court order, or a government authority, or to protect the rights, safety, and property of Linkadi, our users, or the public.
- With your consent, or as part of a merger or sale of our business, in which case this policy will continue to apply.

Some of our providers may store or process information outside Tanzania. When this happens, we take reasonable steps to make sure the information remains protected.

5. How Long We Keep Information

We keep account information while your account is active. Event and guest information is kept for as long as the host needs it to manage and review the event, and is then deleted or anonymized within a reasonable time, unless we must keep it longer for legal, accounting, or dispute purposes. Payment records are kept as required by tax and accounting laws.

6. Security

We use reasonable technical and organizational measures to protect personal information, including encrypted connections (HTTPS), password encryption, and access controls. No system is completely secure, so please keep your password private and tell us right away if you suspect unauthorized access to your account.

7. Your Rights

Subject to applicable law, including the Personal Data Protection Act, 2022 of Tanzania, you may:
- Access the personal information we hold about you.
- Correct inaccurate information.
- Ask us to delete your information.
- Object to or restrict certain uses of your information.
- Withdraw consent where we rely on your consent.

Users can update most information from their dashboard. Guests can contact the event host or contact us directly. We may need to verify your identity before acting on a request.

8. Children

The Service is not intended for children under 18. Users must be at least 18 years old to create an account. Hosts may add guests under 18 only with the permission of a parent or guardian.

9. Changes to This Policy

We may update this Privacy Policy from time to time. If we make important changes, we will post the updated policy on this page and may notify users by email. Continuing to use the Service after changes are posted means you accept the updated policy.

10. Contact Us

For privacy questions or requests, contact us at:
Email: info@linkadi.co.tz
Phone / WhatsApp: +255 722 886 777
TEXT,
             'updated_by' => $systemUserId,
            ]
        );

        AppSetting::firstOrCreate(
            ['key' => 'legal.terms'],
            ['value' => <<<TEXT
These Terms of Service ("Terms") govern your access to and use of the Linkadi website, dashboard, and services (the "Service"). By creating an account, placing an order, or using the Service, you agree to these Terms. If you do not agree, do not use the Service.

1. The Service

Linkadi is a platform for digital event invitations. With Linkadi you can:
- Create digital invitation cards for weddings, send-offs, birthdays, conferences, and other events.
- Manage guest lists and card types (for example, single and double cards).
- Send invitations and reminders to guests by WhatsApp and SMS.
- Collect RSVPs and track guest responses.
- Check guests in at the event using QR codes.
- Order NFC cards and digital profiles (an additional service).

Some features depend on the package you choose. Package features, limits, and prices are shown on our website or in your dashboard.

2. Accounts

You must be at least 18 years old to create an account. You must give accurate information, including a working phone number, and keep your login details secure. You are responsible for all activity on your account, including activity by event staff you authorize. Tell us right away if you believe your account has been accessed without permission.

3. Your Events and Guest Lists

As an event host or organizer, you are responsible for:
- The accuracy of event details, such as the date, time, venue, and names.
- Having the right to share each guest's name and phone number with us and to send them invitations.
- The content of your invitations and messages.
- Checking your invitation design and details before sending. Once an invitation has been sent, it cannot be recalled.

You must not upload phone numbers of people you do not intend to invite to a real event.

4. Messages to Guests

When you send invitations, Linkadi delivers them through third-party WhatsApp and SMS providers. Delivery depends on these providers, the mobile networks, and whether the guest's number is correct and active. We will make reasonable efforts to deliver every message, but we cannot guarantee that every message will be delivered, delivered at a specific time, or read. Messages sent to an incorrect number provided by you may still count toward your package or message limits.

5. RSVP and QR Check-In

RSVP responses come from guests, and Linkadi is not responsible for whether guests attend. Each QR code is linked to a specific guest and card type. Hosts and their authorized staff are responsible for checking guests in at the entrance and for managing entry at the venue.

6. Free Test Cards

We may offer a free test card so you can see how an invitation looks and how it is delivered. Test cards are for evaluation only. You may request them only for your own phone number or with the recipient's permission. We may limit or stop test cards at any time to prevent misuse.

7. Prices, Payments, and Refunds

Prices are in Tanzanian Shillings (TZS) unless stated otherwise. Payments are processed by our payment providers, such as mobile money. An event package is activated, or an order is processed, once we receive full payment.

Because messages are sent and costs are incurred as soon as invitations go out, payments for messages already sent are not refundable. If you cancel before any invitations are sent, contact us and we will review your refund request case by case. NFC card orders cannot be refunded once production has started, unless the card is faulty or does not match your approved details.

8. NFC Cards and Delivery

NFC cards are produced after payment and after you approve the card details. Delivery times are estimates. If your card arrives damaged or faulty, contact us within 7 days of delivery, and we will repair or replace it.

9. Acceptable Use

You must not use the Service to:
- Send spam, unwanted bulk messages, or messages to people who have not agreed to be contacted.
- Send content that is unlawful, misleading, abusive, hateful, obscene, or that violates the rights of others.
- Pretend to be another person or organization, or create fake events.
- Collect other people's personal information without permission.
- Hack, overload, reverse engineer, or otherwise interfere with the platform.

We may suspend or remove events, cancel messages, or close accounts that break these rules, without a refund where the breach is serious.

10. Content and Intellectual Property

You own the content you upload, such as photos, names, and text. You give Linkadi a non-exclusive license to store, display, and send that content only as needed to provide the Service. You confirm that you have the right to use everything you upload. The Linkadi name, logo, invitation templates, designs, and platform technology belong to Linkadi and may not be copied or resold without our written permission.

11. Third-Party Services

The Service relies on third parties, including WhatsApp, SMS, payment, email, and hosting providers. Their services are governed by their own terms, and we are not responsible for their outages, delays, or decisions.

12. Disclaimers and Limitation of Liability

The Service is provided "as is" and "as available". To the fullest extent permitted by law, Linkadi is not liable for indirect, incidental, or consequential losses, including losses caused by message delivery failures, network problems, incorrect information provided by you, or guest attendance. Our total liability for any claim relating to the Service is limited to the amount you paid us for the specific event or order involved in the claim.

13. Suspension and Termination

You may stop using the Service and request deletion of your account at any time. We may suspend or terminate access if you break these Terms, if required by law, or to protect the Service or other users.

14. Changes to These Terms

We may update these Terms from time to time. If we make important changes, we will post them on this page and may notify users by email. Continuing to use the Service after changes are posted means you accept the updated Terms.

15. Governing Law

These Terms are governed by the laws of the United Republic of Tanzania. Any dispute will first be handled through good-faith discussion and, if not resolved, by the competent courts of Tanzania.

16. Contact Us

Email: info@linkadi.co.tz
Phone / WhatsApp: +255 722 886 777
TEXT,
             'updated_by' => $systemUserId,
            ]
        );
    }
}

