<?php

namespace Tests\Feature;

use App\Enums\EventStaffRole;
use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\User;
use App\Models\WhatsAppTemplate;
use App\Services\EventWhatsAppInvitationService;
use App\Services\GuestQrCodeService;
use App\Services\GuestSharePosterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EventWhatsAppSentTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Event $event;

    protected Guest $guest;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->event = Event::create([
            'user_id' => $this->admin->id,
            'event_type' => EventType::Wedding,
            'bride_name' => 'Jane',
            'groom_name' => 'John',
            'title' => 'Jane & John Wedding',
            'event_date' => now()->addMonth(),
            'venue' => 'Dar es Salaam',
            'status' => EventStatus::Active,
        ]);

        $this->guest = Guest::create([
            'event_id' => $this->event->id,
            'full_name' => 'Alice Guest',
            'phone' => '+255700000001',
        ]);
    }

    public function test_mark_sent_creates_whatsapp_invitation(): void
    {
        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.events.whatsapp.sent', [$this->event, $this->guest]));

        $response->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('invitations', [
            'guest_id' => $this->guest->id,
            'channel' => 'whatsapp',
            'sent_by' => $this->admin->id,
        ]);
    }

    public function test_revoke_sent_deletes_all_whatsapp_invitations_for_guest(): void
    {
        Invitation::create([
            'guest_id' => $this->guest->id,
            'channel' => 'whatsapp',
            'sent_at' => now()->subMinutes(5),
            'sent_by' => $this->admin->id,
            'link_snapshot' => 'https://example.test/g/abc',
        ]);
        Invitation::create([
            'guest_id' => $this->guest->id,
            'channel' => 'whatsapp',
            'sent_at' => now(),
            'sent_by' => $this->admin->id,
            'link_snapshot' => 'https://example.test/g/abc',
        ]);
        Invitation::create([
            'guest_id' => $this->guest->id,
            'channel' => 'sms',
            'sent_at' => now(),
            'sent_by' => $this->admin->id,
            'link_snapshot' => 'sms://x',
        ]);

        $response = $this->actingAs($this->admin)
            ->deleteJson(route('admin.events.whatsapp.revoke-sent', [$this->event, $this->guest]));

        $response->assertOk()->assertJson(['success' => true, 'revoked' => 2]);

        $this->assertSame(0, $this->guest->invitations()->where('channel', 'whatsapp')->count());
        $this->assertSame(1, $this->guest->invitations()->where('channel', 'sms')->count());
    }

    public function test_revoke_when_no_whatsapp_invitations_returns_zero_and_no_audit(): void
    {
        $response = $this->actingAs($this->admin)
            ->deleteJson(route('admin.events.whatsapp.revoke-sent', [$this->event, $this->guest]));

        $response->assertOk()->assertJson(['success' => true, 'revoked' => 0]);
    }

    public function test_preview_response_includes_has_sent_flag(): void
    {
        $before = $this->actingAs($this->admin)
            ->getJson(route('admin.events.whatsapp.preview', [$this->event, $this->guest]));

        $before->assertOk()->assertJson(['has_sent' => false]);

        Invitation::create([
            'guest_id' => $this->guest->id,
            'channel' => 'whatsapp',
            'sent_at' => now(),
            'sent_by' => $this->admin->id,
            'link_snapshot' => 'https://example.test/g/abc',
        ]);

        $after = $this->actingAs($this->admin)
            ->getJson(route('admin.events.whatsapp.preview', [$this->event, $this->guest]));

        $after->assertOk()->assertJson(['has_sent' => true]);
    }

    public function test_scanner_role_cannot_revoke_or_mark_sent(): void
    {
        $scanner = User::factory()->create();
        $this->event->staff()->create([
            'user_id' => $scanner->id,
            'role' => EventStaffRole::Scanner,
        ]);

        $this->actingAs($scanner)
            ->postJson(route('dashboard.events.whatsapp.sent', [$this->event, $this->guest]))
            ->assertForbidden();

        $this->actingAs($scanner)
            ->deleteJson(route('dashboard.events.whatsapp.revoke-sent', [$this->event, $this->guest]))
            ->assertForbidden();
    }

    public function test_revoke_on_guest_from_other_event_returns_404(): void
    {
        $otherEvent = Event::create([
            'user_id' => $this->admin->id,
            'event_type' => EventType::Wedding,
            'bride_name' => 'Amina',
            'groom_name' => 'Juma',
            'title' => 'Other Wedding',
            'event_date' => now()->addMonth(),
            'venue' => 'Dar',
            'status' => EventStatus::Active,
        ]);

        $this->actingAs($this->admin)
            ->deleteJson(route('admin.events.whatsapp.revoke-sent', [$otherEvent, $this->guest]))
            ->assertNotFound();
    }

    public function test_whatsapp_preview_includes_guest_code_in_message(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson(route('admin.events.whatsapp.preview', [$this->event, $this->guest]));

        $response->assertOk();
        $this->assertStringContainsString($this->guest->guest_code, $response->json('message'));
        $this->assertStringContainsString('Namba yako', $response->json('message'));
        $this->assertSame('Angalia mwaliko', $response->json('template_button_text'));
    }

    public function test_saved_template_selection_is_used_for_preview(): void
    {
        $other = \App\Models\WhatsAppTemplate::factory()->create([
            'label' => 'Alt invite',
            'body' => 'Karibu {{1}} kwenye {{2}}. Code {{6}}',
        ]);
        $this->event->update(['whatsapp_template_id' => $other->id]);

        $response = $this->actingAs($this->admin)
            ->getJson(route('admin.events.whatsapp.preview', [$this->event, $this->guest]));

        $response->assertOk();
        $this->assertStringContainsString($this->guest->full_name, $response->json('message'));
        $this->assertStringContainsString($this->guest->guest_code, $response->json('message'));
        $this->assertSame($other->id, $response->json('template_id'));
    }

    public function test_whatsapp_page_lets_admin_select_template(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.events.whatsapp.index', $this->event))
            ->assertOk()
            ->assertSee('WhatsApp template')
            ->assertSee('event_invite_v3', false)
            ->assertDontSee('Save Template', false)
            ->assertSee('cdn.jsdelivr.net/npm/alpinejs', false)
            ->assertSee('On a phone, Share sends the poster with this caption', false);
    }

    public function test_event_can_save_selected_whatsapp_template(): void
    {
        $other = \App\Models\WhatsAppTemplate::factory()->create(['label' => 'Second invite']);

        $this->actingAs($this->admin)
            ->post(route('admin.events.whatsapp.template', $this->event), [
                'whatsapp_template_id' => $other->id,
            ])
            ->assertRedirect();

        $this->assertSame($other->id, $this->event->fresh()->whatsapp_template_id);
    }

    public function test_unselected_event_defaults_to_invite_v3_when_v2_is_inactive(): void
    {
        $v2 = WhatsAppTemplate::query()->where('name', 'event_invite_v2')->first();
        $this->assertNotNull($v2);
        $this->assertFalse($v2->is_active);
        $this->assertNull($this->event->whatsapp_template_id);

        $service = app(EventWhatsAppInvitationService::class);

        $this->assertSame(WhatsAppTemplate::DEFAULT_NAME, $service->resolveTemplate($this->event)?->name);

        $this->event->update(['whatsapp_template_id' => $v2->id]);

        $resolved = $service->resolveTemplate($this->event->fresh());

        $this->assertSame(WhatsAppTemplate::DEFAULT_NAME, $resolved?->name);
        $this->assertSame('HXe0b94e0f5318e9bc94f40deea191db2e', $resolved?->content_sid);
    }

    public function test_preview_without_poster_cannot_share_poster(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson(route('admin.events.whatsapp.preview', [$this->event, $this->guest]));

        $response->assertOk()
            ->assertJson([
                'can_share_poster' => false,
                'poster_share_url' => null,
            ]);
        $this->assertNotEmpty($response->json('whatsapp_url'));
    }

    public function test_preview_with_still_poster_can_share_poster(): void
    {
        $this->skipWithoutGd();
        $this->attachStillPoster();

        $response = $this->actingAs($this->admin)
            ->getJson(route('admin.events.whatsapp.preview', [$this->event, $this->guest]));

        $response->assertOk()->assertJson(['can_share_poster' => true]);
        $this->assertStringContainsString('/share-poster', (string) $response->json('poster_share_url'));
        $this->assertNotEmpty($response->json('whatsapp_url'));
    }

    public function test_share_poster_returns_jpeg_for_still_poster(): void
    {
        $this->skipWithoutGd();
        $this->attachStillPoster();

        $response = $this->actingAs($this->admin)
            ->get(route('admin.events.whatsapp.share-poster', [$this->event, $this->guest]));

        $response->assertOk();
        $this->assertStringStartsWith("\xFF\xD8", $response->getContent());
        $this->assertStringContainsString('image/jpeg', (string) $response->headers->get('content-type'));
        Storage::disk('public')->assertExists(GuestSharePosterService::relativePath($this->guest));
    }

    public function test_share_poster_is_not_found_for_video_poster(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('event-posters/clip.mp4', 'fake-video');
        $this->event->update(['poster_path' => 'event-posters/clip.mp4']);

        $preview = $this->actingAs($this->admin)
            ->getJson(route('admin.events.whatsapp.preview', [$this->event, $this->guest]));

        $preview->assertOk()->assertJson([
            'can_share_poster' => false,
            'poster_share_url' => null,
        ]);
        $this->assertNotEmpty($preview->json('whatsapp_url'));

        $this->actingAs($this->admin)
            ->get(route('admin.events.whatsapp.share-poster', [$this->event, $this->guest]))
            ->assertNotFound();
    }

    public function test_share_poster_rebuilds_after_qr_regenerate(): void
    {
        $this->skipWithoutGd();
        $this->attachStillPoster();

        $service = app(GuestSharePosterService::class);
        $path = $service->ensureForGuest($this->guest);
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);

        app(GuestQrCodeService::class)->generateForGuest($this->guest, true);
        Storage::disk('public')->assertMissing($path);

        $rebuilt = $service->ensureForGuest($this->guest->fresh());
        $this->assertNotNull($rebuilt);
        Storage::disk('public')->assertExists($rebuilt);
    }

    public function test_public_poster_route_returns_jpeg_for_still_poster(): void
    {
        $this->skipWithoutGd();
        $this->attachStillPoster();

        $inviteCode = app(GuestQrCodeService::class)->generateForGuest($this->guest)['invite_code'];

        $response = $this->get(route('invitation.short.poster', $inviteCode));

        $response->assertOk();
        $this->assertStringStartsWith("\xFF\xD8", $response->getContent());
        $this->assertStringContainsString('image/jpeg', (string) $response->headers->get('content-type'));
    }

    public function test_public_poster_route_falls_back_to_og_image_without_event_poster(): void
    {
        $inviteCode = app(GuestQrCodeService::class)->generateForGuest($this->guest)['invite_code'];

        $response = $this->get(route('invitation.short.poster', $inviteCode));

        $response->assertOk();
        $this->assertStringContainsString('image/png', (string) $response->headers->get('content-type'));
    }

    public function test_public_poster_route_is_not_found_for_unknown_code(): void
    {
        $this->get(route('invitation.short.poster', 'NOCODEHERE'))
            ->assertNotFound();
    }

    public function test_scanner_cannot_download_share_poster(): void
    {
        $scanner = User::factory()->create();
        $this->event->staff()->create([
            'user_id' => $scanner->id,
            'role' => EventStaffRole::Scanner,
        ]);

        $this->actingAs($scanner)
            ->get(route('dashboard.events.whatsapp.share-poster', [$this->event, $this->guest]))
            ->assertForbidden();
    }

    protected function attachStillPoster(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->image('poster.png', 400, 320);
        $path = $file->store('event-posters', 'public');
        $this->event->update(['poster_path' => $path]);
        $this->event->refresh();
    }

    protected function skipWithoutGd(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD extension is required to compose share posters.');
        }
    }
}
