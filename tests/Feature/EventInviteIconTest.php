<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Event;
use App\Models\EventType as EventTypeSetting;
use App\Models\User;
use App\Services\GuestQrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EventInviteIconTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('public');

        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        Role::create(['name' => 'client', 'guard_name' => 'web']);
        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    public function test_create_form_shows_invitation_emblem_from_event_type(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.events.create'))
            ->assertOk()
            ->assertSee('Invitation emblem')
            ->assertSee('images/events/wedding.svg', false)
            ->assertSee('name="invite_icon"', false);
    }

    public function test_admin_can_upload_custom_emblem_for_one_event(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'status' => EventStatus::Published->value,
            'description' => 'Join us.',
        ]));

        $event = Event::firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('admin.events.update', $event), $this->ownerPayload([
                'status' => EventStatus::Published->value,
                'description' => 'Join us.',
                'invite_icon' => UploadedFile::fake()->image('crest.png', 300, 300),
            ]))
            ->assertSessionHasNoErrors();

        $event->refresh();
        $this->assertTrue($event->hasCustomInviteIcon());
        Storage::disk('public')->assertExists($event->invite_icon_path);

        $guest = $event->guests()->create(['full_name' => 'Crest Guest']);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        $this->get('/g/'.$result['invite_code'])
            ->assertOk()
            ->assertSee('storage/'.$event->invite_icon_path, false);

        $otherType = EventTypeSetting::query()->where('slug', 'wedding')->first();
        $this->assertNull($otherType?->invite_icon_path);
    }

    public function test_emblem_upload_rejects_non_image_files(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload());
        $event = Event::firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('admin.events.update', $event), $this->ownerPayload([
                'status' => EventStatus::Draft->value,
                'invite_icon' => UploadedFile::fake()->create('emblem.pdf', 10, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('invite_icon');
    }

    public function test_new_event_uses_type_default_invite_icon(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload());

        $event = Event::first();
        $this->assertNotNull($event);
        $this->assertNull($event->invite_icon_path);
        $this->assertFalse($event->hasCustomInviteIcon());
        $this->assertStringContainsString('images/events/wedding.svg', $event->invite_icon_url);
    }

    public function test_default_invite_icon_files_exist(): void
    {
        foreach (EventType::cases() as $type) {
            $this->assertFileExists(public_path($type->defaultInviteIconAsset()));
        }

        $this->assertFileExists(public_path('images/events/default.svg'));
    }

    public function test_event_type_setting_emblem_appears_on_events(): void
    {
        $type = EventTypeSetting::query()->where('slug', 'wedding')->first();
        $this->assertNotNull($type);

        $this->actingAs($this->admin)
            ->put(route('admin.event-settings.types.update', $type), [
                'name' => $type->name,
                'committee_label' => $type->committee_label ?: 'Wedding Committee',
                'invite_icon' => $this->svgUpload('rings.svg'),
            ])
            ->assertRedirect(route('admin.event-settings.types.index'));

        $type->refresh();
        $this->assertNotNull($type->invite_icon_path);
        Storage::disk('public')->assertExists($type->invite_icon_path);

        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload());

        $event = Event::first();
        $this->assertNotNull($event);
        $this->assertNull($event->invite_icon_path);
        $this->assertStringContainsString('storage/'.$type->invite_icon_path, $event->invite_icon_url);
    }

    public function test_can_remove_custom_invite_icon_and_restore_type_emblem(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload());

        $event = Event::first();
        $this->assertNotNull($event);
        $path = 'event-invite-icons/custom.svg';
        Storage::disk('public')->put($path, '<svg xmlns="http://www.w3.org/2000/svg"></svg>');
        $event->update(['invite_icon_path' => $path]);

        $this->actingAs($this->admin)
            ->put(route('admin.events.update', $event), $this->ownerPayload([
                'status' => EventStatus::Draft->value,
                'remove_invite_icon' => '1',
            ]))
            ->assertSessionHasNoErrors();

        $event->refresh();
        $this->assertNull($event->invite_icon_path);
        $this->assertFalse($event->hasCustomInviteIcon());
        $this->assertStringContainsString('images/events/wedding.svg', $event->invite_icon_url);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_invitation_shows_default_emblem_without_description(): void
    {
        $this->actingAs($this->admin)->post(route('admin.events.store'), $this->ownerPayload([
            'status' => EventStatus::Published->value,
        ]));

        $event = Event::first();
        $this->assertNotNull($event);
        $event->update(['status' => EventStatus::Published]);

        $guest = $event->guests()->create(['full_name' => 'Emblem Guest']);
        $result = app(GuestQrCodeService::class)->generateForGuest($guest);

        $this->get('/g/'.$result['invite_code'])
            ->assertOk()
            ->assertSee('Weddings')
            ->assertSee('images/events/wedding.svg', false)
            ->assertDontSee('event-type-icon')
            ->assertDontSee('About the event');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function ownerPayload(array $payload = []): array
    {
        return array_merge([
            'event_type' => EventType::Wedding->value,
            'bride_name' => 'Amina',
            'groom_name' => 'Juma',
            'title' => 'Amina & Juma Wedding',
            'event_date' => now()->addMonth()->format('Y-m-d\TH:i'),
            'venue' => 'Dar es Salaam',
            'rsvp_enabled' => '1',
            'owner_name' => 'Amina Owner',
            'owner_email' => 'amina.owner@example.com',
        ], $payload);
    }

    protected function svgUpload(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"></svg>',
        );
    }
}
