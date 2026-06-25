<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;
use App\Services\GuestQrCodeService;
use App\Services\GuestVerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EventVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->event = Event::create([
            'user_id' => $this->admin->id,
            'bride_name' => 'Jane',
            'groom_name' => 'John',
            'title' => 'Jane & John Wedding',
            'event_date' => now()->addMonth(),
            'venue' => 'Dar es Salaam',
            'status' => EventStatus::Active,
        ]);
    }

    public function test_valid_scan_returns_green_result(): void
    {
        $guest = $this->event->guests()->create(['full_name' => 'Test Guest', 'phone' => '+255712345678']);
        $qrService = app(GuestQrCodeService::class);
        $result = $qrService->generateForGuest($guest);
        $token = $result['plain_token'];

        $verifyService = app(GuestVerificationService::class);
        $response = $verifyService->verify($this->event, $token, $this->admin);

        $this->assertEquals('valid', $response['status']);
        $this->assertEquals('green', $response['color']);
        $this->assertTrue($guest->fresh()->isCheckedIn());
    }

    public function test_duplicate_scan_returns_orange_result(): void
    {
        $guest = $this->event->guests()->create(['full_name' => 'Test Guest 2']);
        $qrService = app(GuestQrCodeService::class);
        $token = $qrService->generateForGuest($guest)['plain_token'];

        $verifyService = app(GuestVerificationService::class);
        $verifyService->verify($this->event, $token, $this->admin);
        $response = $verifyService->verify($this->event, $token, $this->admin);

        $this->assertEquals('already_checked_in', $response['status']);
        $this->assertEquals('orange', $response['color']);
    }

    public function test_invalid_token_returns_red_result(): void
    {
        $verifyService = app(GuestVerificationService::class);
        $response = $verifyService->verify($this->event, str_repeat('x', 64), $this->admin);

        $this->assertEquals('invalid', $response['status']);
        $this->assertEquals('red', $response['color']);
    }

    public function test_admin_can_access_events_index(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.events.index'));

        $response->assertOk();
    }
}
