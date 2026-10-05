<?php

namespace Tests\Feature;

use App\Mail\AdminNewUserMail;
use App\Mail\AdminOrderPaidMail;
use App\Mail\AdminOrderPlacedMail;
use App\Models\Order;
use App\Models\User;
use App\Services\AdminNotifier;
use App\Services\PaymentService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminNotificationEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);

        config()->set('mail.admin_order_notification_email', 'info@linkadi.co.tz');
    }

    public function test_recipients_are_admins_with_email_plus_info_deduplicated(): void
    {
        User::factory()->create(['email' => 'boss@example.com'])->assignRole('admin');
        User::factory()->create(['email' => 'INFO@linkadi.co.tz'])->assignRole('admin');
        User::factory()->create(['email' => null])->assignRole('admin');
        User::factory()->create(['email' => 'client@example.com'])->assignRole('client');
        User::factory()->create(['email' => 'nobody@example.com']);

        $recipients = app(AdminNotifier::class)->recipients();

        $this->assertEqualsCanonicalizing(['boss@example.com', 'info@linkadi.co.tz'], $recipients);
    }

    public function test_new_registration_emails_admins(): void
    {
        Mail::fake();

        User::factory()->create(['email' => 'boss@example.com'])->assignRole('admin');

        $user = User::factory()->create([
            'name' => null,
            'email' => null,
            'phone' => '+255712345678',
        ]);

        event(new Registered($user));

        Mail::assertSent(AdminNewUserMail::class, 1);
        Mail::assertSent(AdminNewUserMail::class, fn (AdminNewUserMail $mail) => $mail->user->is($user)
            && $mail->hasTo('boss@example.com')
            && $mail->hasTo('info@linkadi.co.tz')
            && $mail->assertHasSubject('New user registered - +255712345678')
            && $mail->assertSeeInHtml('Not set yet'));
    }

    public function test_renewal_order_emails_admins(): void
    {
        Mail::fake();

        User::factory()->create(['email' => 'boss@example.com'])->assignRole('admin');

        $order = Order::factory()->create([
            'shipping_address' => null,
            'payment_status' => 'pending',
        ]);

        Mail::assertSent(AdminOrderPlacedMail::class, fn (AdminOrderPlacedMail $mail) => $mail->order->is($order)
            && $mail->hasTo('boss@example.com')
            && $mail->hasTo('info@linkadi.co.tz')
            && str_starts_with($mail->envelope()->subject, 'New Renewal order #'.$order->id));
    }

    public function test_payment_received_emails_admins_once(): void
    {
        User::factory()->create(['email' => 'boss@example.com'])->assignRole('admin');

        $order = Order::factory()->create([
            'status' => 'pending',
            'payment_status' => 'pending',
        ]);

        Mail::fake();

        $this->assertTrue(app(PaymentService::class)->processPayment($order, [
            'method' => 'zenopay',
            'reference' => 'ZP-123',
        ]));

        // A duplicate webhook and an unrelated later update must not email again.
        app(PaymentService::class)->processPayment($order->fresh(), ['method' => 'zenopay', 'reference' => 'ZP-123']);
        $order->fresh()->update(['status' => 'shipped']);

        Mail::assertSent(AdminOrderPaidMail::class, 1);
        Mail::assertSent(AdminOrderPaidMail::class, fn (AdminOrderPaidMail $mail) => $mail->order->is($order)
            && $mail->hasTo('boss@example.com')
            && $mail->hasTo('info@linkadi.co.tz')
            && $mail->assertSeeInHtml('ZP-123'));
    }
}
