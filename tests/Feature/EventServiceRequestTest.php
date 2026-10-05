<?php

namespace Tests\Feature;

use App\Mail\EventServiceRequestMail;
use App\Models\EventServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EventServiceRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
    }

    public function test_package_request_is_stored_and_emailed_to_info_and_admins(): void
    {
        Mail::fake();

        User::factory()->create(['email' => 'boss@example.com'])->assignRole('admin');

        $this->postJson(route('package-request.store'), [
            'name' => 'Amina Guest',
            'phone' => '0712345678',
            'email' => 'amina@example.com',
            'package' => 'Standard',
        ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseHas('event_service_requests', [
            'name' => 'Amina Guest',
            'phone' => '255712345678',
            'email' => 'amina@example.com',
            'package_name' => 'Standard',
        ]);

        Mail::assertSent(EventServiceRequestMail::class, function (EventServiceRequestMail $mail) {
            return $mail->serviceRequest->name === 'Amina Guest'
                && $mail->serviceRequest->package_name === 'Standard'
                && $mail->hasTo(config('mail.admin_order_notification_email'))
                && $mail->hasTo('boss@example.com')
                && $mail->hasReplyTo('amina@example.com')
                && $mail->assertHasSubject('Event package request [Standard]')
                && $mail->assertSeeInHtml('255712345678')
                && $mail->assertSeeInHtml('amina@example.com');
        });
    }

    public function test_package_request_allows_optional_email(): void
    {
        Mail::fake();

        $this->postJson(route('package-request.store'), [
            'name' => 'Juma Guest',
            'phone' => '0755555555',
            'package' => 'Starter',
        ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseHas('event_service_requests', [
            'name' => 'Juma Guest',
            'phone' => '255755555555',
            'email' => null,
            'package_name' => 'Starter',
        ]);

        Mail::assertSent(EventServiceRequestMail::class);
    }

    public function test_package_request_rejects_invalid_phone(): void
    {
        Mail::fake();

        $this->postJson(route('package-request.store'), [
            'name' => 'Amina Guest',
            'phone' => '12345',
            'package' => 'Premium',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('phone');

        $this->assertSame(0, EventServiceRequest::query()->count());
        Mail::assertNothingSent();
    }

    public function test_admin_can_view_service_requests(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        EventServiceRequest::query()->create([
            'name' => 'Amina Guest',
            'phone' => '255712345678',
            'email' => 'amina@example.com',
            'package_name' => 'Standard',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.event-service-requests.index'))
            ->assertOk()
            ->assertSee('Service Requests')
            ->assertSee('Amina Guest')
            ->assertSee('Standard')
            ->assertSee('255712345678');
    }

    public function test_client_cannot_view_service_requests(): void
    {
        $client = User::factory()->create();
        $client->assignRole('client');

        $this->actingAs($client)
            ->get(route('admin.event-service-requests.index'))
            ->assertForbidden();
    }
}
