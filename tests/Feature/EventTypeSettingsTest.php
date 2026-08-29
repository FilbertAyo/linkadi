<?php

namespace Tests\Feature;

use App\Models\EventType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EventTypeSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        Role::create(['name' => 'client', 'guard_name' => 'web']);
        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    public function test_admin_can_view_seeded_event_types(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.event-settings.types.index'))
            ->assertOk()
            ->assertSee('Weddings')
            ->assertSee('Send-Offs')
            ->assertSee('Kitchen Parties')
            ->assertSee('Engagements')
            ->assertSee('Corporate Events')
            ->assertSee('Celebrations')
            ->assertSee('Anniversary')
            ->assertSee('edit-event-type', false)
            ->assertSee('Invitation emblem')
            ->assertDontSee('Back to event types');
    }

    public function test_event_type_edit_stays_on_the_types_page(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/event-settings/types/wedding/edit')
            ->assertNotFound();
    }

    public function test_invalid_update_returns_to_types_page(): void
    {
        $type = EventType::query()->where('slug', 'wedding')->first();
        $this->assertNotNull($type);

        $this->actingAs($this->admin)
            ->from(route('admin.event-settings.types.index'))
            ->put(route('admin.event-settings.types.update', $type), [
                'event_type_slug' => $type->slug,
                'name' => '',
            ])
            ->assertRedirect(route('admin.event-settings.types.index'))
            ->assertSessionHasErrors('name');
    }

    public function test_admin_can_rename_event_type_and_upload_emblem(): void
    {
        $type = EventType::query()->where('slug', 'kitchen_party')->first();
        $this->assertNotNull($type);

        $this->actingAs($this->admin)
            ->put(route('admin.event-settings.types.update', $type), [
                'name' => 'Kitchen Party',
                'committee_label' => $type->committee_label ?: 'Kitchen Party Committee',
                'invite_icon' => UploadedFile::fake()->createWithContent(
                    'kitchen.svg',
                    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"></svg>',
                ),
            ])
            ->assertRedirect(route('admin.event-settings.types.index'));

        $type->refresh();
        $this->assertSame('Kitchen Party', $type->name);
        $this->assertSame('Kitchen Party Committee', $type->committee_label);
        $this->assertNotNull($type->invite_icon_path);
        Storage::disk('public')->assertExists($type->invite_icon_path);

        $this->actingAs($this->admin)
            ->get(route('admin.events.create'))
            ->assertOk()
            ->assertSee('Kitchen Party');
    }

    public function test_client_cannot_access_event_type_settings(): void
    {
        $client = User::factory()->create();
        $client->assignRole('client');

        $this->actingAs($client)
            ->get(route('admin.event-settings.types.index'))
            ->assertForbidden();
    }
}
