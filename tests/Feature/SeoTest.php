<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_includes_search_metadata_and_logo(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('application/ld+json', false)
            ->assertSee('https://schema.org', false)
            ->assertSee('"@type":"Organization"', false)
            ->assertSee('"@type":"Service"', false)
            ->assertSee(asset('images/icon-dark.png'), false)
            ->assertSee(asset('images/og-image.png'), false)
            ->assertSee('favicon-32x32.png', false)
            ->assertSee('favicon-48x48.png', false)
            ->assertSee('rel="icon"', false)
            ->assertSee('og:image', false)
            ->assertSee('Linkadi | Digital Event Invitations, RSVP &amp; Guest Management', false)
            ->assertSee('Your event, beautifully online.', false)
            ->assertSee('You Celebrate. We Connect', false)
            ->assertSee('"slogan":"You Celebrate. We Connect"', false)
            ->assertSee('Events Hosted', false)
            ->assertSee('Invitations', false)
            ->assertSee('Guests invited across all events', false)
            ->assertSee('24/7', false)
            ->assertSee('Active Support', false)
            ->assertSee('Send Test Card', false)
            ->assertSee('send-test-card-modal', false)
            ->assertSee('data-sample-card-demo', false)
            ->assertSee('Mrs. LINKADI', false)
            ->assertSee('Events we hold', false)
            ->assertSee('Send-Offs', false)
            ->assertSee('Kitchen party', false)
            ->assertSee('Kitchen Parties', false)
            ->assertSee('All Other', false)
            ->assertSee('Some of our events', false)
            ->assertSee('TZS 1,000', false)
            ->assertSee('TZS 1,500', false)
            ->assertSee('TZS 2,000', false)
            ->assertSee('Standard', false)
            ->assertSee('id="packages"', false)
            ->assertSee('Request Package', false)
            ->assertSee('request-package-modal', false)
            ->assertDontSee('id="how-it-works"', false);
    }

    public function test_homepage_stats_count_real_events_and_guests(): void
    {
        $user = User::factory()->create();

        $event = Event::create([
            'user_id' => $user->id,
            'event_type' => EventType::Wedding,
            'bride_name' => 'Amina',
            'groom_name' => 'Juma',
            'title' => 'Amina & Juma Wedding',
            'event_date' => now()->addMonth(),
            'venue' => 'Dar es Salaam',
            'status' => EventStatus::Published,
        ]);

        $event->guests()->create(['full_name' => 'Guest One']);
        $double = $event->guests()->create(['full_name' => 'Guest Two', 'guest_category' => 'Double']);
        DB::table('guests')->where('id', $double->id)->update(['party_size' => 1]);

        $sample = Event::create([
            'user_id' => $user->id,
            'event_type' => EventType::Wedding,
            'bride_name' => 'Sample',
            'groom_name' => 'Wedding',
            'title' => 'Sample Wedding',
            'event_date' => now()->addYear(),
            'venue' => 'Dar es Salaam',
            'status' => EventStatus::Published,
            'is_sample' => true,
        ]);
        $sample->guests()->create(['full_name' => 'Sample Guest']);

        $this->get('/')
            ->assertOk()
            ->assertSee('1+', false)
            ->assertSee('3+', false)
            ->assertSee('Events Hosted', false)
            ->assertSee('Invitations', false)
            ->assertSee('24/7', false)
            ->assertSee('Active Support', false)
            ->assertDontSee('2+', false);
    }

    public function test_robots_txt_points_to_sitemap_and_hides_private_areas(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Sitemap: '.url('/sitemap.xml'), false)
            ->assertSee('Disallow: /admin', false)
            ->assertSee('Disallow: /dashboard', false);
    }

    public function test_sitemap_includes_public_pages(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<loc>'.route('welcome').'</loc>', false)
            ->assertSee('<loc>'.route('cards').'</loc>', false)
            ->assertSee('<loc>'.route('contact').'</loc>', false)
            ->assertDontSee('<loc>'.url('/events').'</loc>', false);
    }

    public function test_digital_cards_page_keeps_card_specific_metadata(): void
    {
        $this->get(route('cards'))
            ->assertOk()
            ->assertSee('Linkadi | NFC Digital Cards &amp; Profiles', false)
            ->assertSee('One Profile, Endless Connections', false)
            ->assertSee(asset('images/hero.jpg'), false)
            ->assertSee('Your digital identity.', false);
    }

    public function test_legacy_events_url_permanently_redirects_to_the_homepage(): void
    {
        $this->get('/events')
            ->assertRedirect('/')
            ->assertStatus(301);
    }
}
