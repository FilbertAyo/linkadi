<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WhatsAppTemplateAdminTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    public function test_admin_can_view_whatsapp_templates(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.event-settings.whatsapp-templates.index'))
            ->assertOk()
            ->assertSee('event_invite_v2')
            ->assertSee('HX2c9286b4c43b6540813ad9c3c86c1e55');
    }

    public function test_admin_can_add_template(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.event-settings.whatsapp-templates.store'), [
                'label' => 'Kitchen party',
                'name' => 'kitchen_party_invite',
                'content_sid' => 'HXaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa1',
                'language' => 'sw',
                'category' => 'marketing',
                'body' => 'Habari {{1}}',
                'button_text' => 'Angalia mwaliko',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('whatsapp_templates', [
            'name' => 'kitchen_party_invite',
            'content_sid' => 'HXaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa1',
        ]);
    }

    public function test_organizer_cannot_manage_templates(): void
    {
        Role::firstOrCreate(['name' => 'organizer', 'guard_name' => 'web']);
        $organizer = User::factory()->create();
        $organizer->assignRole('organizer');
        $this->withVerifiedPhone($organizer);

        $this->actingAs($organizer)
            ->get(route('admin.event-settings.whatsapp-templates.index'))
            ->assertForbidden();
    }
}
