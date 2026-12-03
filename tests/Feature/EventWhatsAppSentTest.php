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
        $this->assertStringContainsString('unakuja na kadi hii', $response->json('message'));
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

    public function test_unselected_event_defaults_to_invite_v1(): void
    {
        $v1 = WhatsAppTemplate::query()->where('name', 'event_invite_v1')->first();
        $v2 = WhatsAppTemplate::query()->where('name', 'event_invite_v2')->first();
        $this->assertNotNull($v1);
        $this->assertNotNull($v2);
        $this->assertTrue($v1->is_active);
        $this->assertFalse($v2->is_active);
        $this->assertSame('HX1634427e329f50aa5d1a1fd6c74de7fb', $v1->content_sid);
        $this->assertNull($this->event->whatsapp_template_id);

        $service = app(EventWhatsAppInvitationService::class);

        $this->assertSame(WhatsAppTemplate::DEFAULT_NAME, $service->resolveTemplate($this->event)?->name);
        $this->assertSame('event_invite_v1', $service->resolveTemplate($this->event)?->name);

        $this->event->update(['whatsapp_template_id' => $v2->id]);

        $this->assertSame('event_invite_v1', $service->resolveTemplate($this->event->fresh())?->name);

        $v3 = WhatsAppTemplate::query()->where('name', 'event_invite_v3')->first();
        $this->assertTrue($v3->is_active);
        $this->event->update(['whatsapp_template_id' => $v3->id]);

        $this->assertSame('event_invite_v3', $service->resolveTemplate($this->event->fresh())?->name);
    }

    public function test_new_templates_are_active_with_twilio_sids(): void
    {
        $expected = [
            'event_invite_v1' => 'HX1634427e329f50aa5d1a1fd6c74de7fb',
            'event_invite_v4' => 'HXd8e841223ced0c1bc8ba0f4bc3db9ccd',
            'event_contribution_v1' => 'HX1c13ca04ac9983b5bd6f047d69c72eb4',
            'event_contribution_v2' => 'HX0fea4bdc71329b090307fc301ea3f9e7',
            'event_contribution_v3' => 'HXa5568e5a49aa636cd697098ff7c8ea21',
        ];

        foreach ($expected as $name => $sid) {
            $template = WhatsAppTemplate::query()->where('name', $name)->first();
            $this->assertNotNull($template, $name);
            $this->assertTrue($template->is_active, $name);
            $this->assertSame($sid, $template->content_sid, $name);
        }
    }

    public function test_rsvp_invite_variables_match_twilio_placeholders(): void
    {
        $template = WhatsAppTemplate::query()->where('name', 'event_invite_v4')->firstOrFail();

        $variables = app(EventWhatsAppInvitationService::class)
            ->contentVariables($this->guest, 'https://www.linkadi.co.tz/g/ABC123', $template);

        $this->assertSame([1, 2, 3, 4, 5, 6, 8], array_keys($variables));
        $this->assertSame('images/og-image.png', $variables['8']);
    }

    public function test_contribution_template_variables_use_family_name_and_skip_guest_qr(): void
    {
        $template = WhatsAppTemplate::query()->where('name', 'event_contribution_v1')->first();
        $invite = WhatsAppTemplate::query()->where('name', 'event_invite_v1')->first();
        $this->assertNotNull($template);
        $this->assertNotNull($invite);

        $this->event->update([
            'family_name' => 'DAVID MDOKE',
            'contribution_deadline' => '2026-10-01',
            'event_date' => '2026-10-10 14:00:00',
            'settings' => ['message_title' => 'HARUSI YA HABILI MDOKE'],
        ]);
        $this->event->refresh();
        $this->guest->setRelation('event', $this->event);

        $service = app(EventWhatsAppInvitationService::class);
        $variables = $service->contentVariables($this->guest, 'https://www.linkadi.co.tz/g/ABC123', $template);

        $this->assertSame($this->guest->full_name, $variables['1']);
        $this->assertSame('DAVID MDOKE', $variables['2']);
        $this->assertSame('HARUSI YA HABILI MDOKE', $variables['3']);
        $this->assertStringContainsString('Jumamosi', $variables['4']);
        $this->assertStringContainsString('Oktoba', $variables['4']);
        $this->assertStringContainsString('2026', $variables['4']);
        $this->assertSame('01 Oktoba 2026', $variables['5']);
        $this->assertSame('images/og-image.png', $variables['6']);
        $this->assertArrayNotHasKey('7', $variables);
        $this->assertDoesNotMatchRegularExpression('#^g/#', $variables['6']);

        $inviteVariables = $service->contentVariables($this->guest, 'https://www.linkadi.co.tz/g/ABC123', $invite);
        $this->assertStringContainsString('Jumamosi', $inviteVariables['3']);
        $this->assertArrayHasKey('8', $inviteVariables);
        $this->assertSame('images/og-image.png', $inviteVariables['8']);

        $blocked = $template->replicate();
        $blocked->content_sid = 'HXcontributiontest00000000000001';
        $this->event->family_name = null;

        $this->assertSame(
            'Add a family name on the event before sending a contribution message.',
            $service->sendBlockReason($this->event, $blocked)
        );
    }

    public function test_swahili_template_receives_swahili_clock_time(): void
    {
        $service = app(EventWhatsAppInvitationService::class);
        $swahili = WhatsAppTemplate::query()->where('name', 'event_invite_v1')->firstOrFail();
        $english = $swahili->replicate();
        $english->name = 'event_invite_en';
        $english->content_sid = 'HXenglishtime000000000000000001';
        $english->language = 'en';
        $english->save();

        $this->event->update(['event_date' => '2026-10-10 19:00:00']);
        $this->event->refresh();
        $this->guest->setRelation('event', $this->event);

        $variables = $service->contentVariables($this->guest, 'https://www.linkadi.co.tz/g/ABC123', $swahili);
        $this->assertSame('1:00 usiku', $variables['4']);

        $englishVariables = $service->contentVariables($this->guest, 'https://www.linkadi.co.tz/g/ABC123', $english);
        $this->assertSame('07:00 PM', $englishVariables['4']);

        $this->event->update(['event_date' => '2026-10-10 14:30:00']);
        $this->event->refresh();
        $this->guest->setRelation('event', $this->event);

        $afternoon = $service->contentVariables($this->guest, 'https://www.linkadi.co.tz/g/ABC123', $swahili);
        $this->assertSame('8:30 mchana', $afternoon['4']);

        $this->assertSame([
            '1:00 asubuhi',
            '6:00 mchana',
            '8:00 mchana',
            '10:00 jioni',
            '12:00 jioni',
            '1:00 usiku',
            '6:00 usiku',
        ], [
            $service->swahiliTime('2026-10-10 07:00:00'),
            $service->swahiliTime('2026-10-10 12:00:00'),
            $service->swahiliTime('2026-10-10 14:00:00'),
            $service->swahiliTime('2026-10-10 16:00:00'),
            $service->swahiliTime('2026-10-10 18:00:00'),
            $service->swahiliTime('2026-10-10 19:00:00'),
            $service->swahiliTime('2026-10-10 00:00:00'),
        ]);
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
