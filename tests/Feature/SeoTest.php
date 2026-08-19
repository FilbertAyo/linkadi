<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertSee(asset('images/icon-dark.png'), false)
            ->assertSee(asset('images/og-image.png'), false)
            ->assertSee('favicon-48x48.png', false)
            ->assertSee('rel="icon"', false)
            ->assertSee('og:image', false)
            ->assertSee('Linkadi | NFC Business Cards & Digital Profiles', false);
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
            ->assertSee('<loc>'.route('events').'</loc>', false)
            ->assertSee('<loc>'.route('contact').'</loc>', false);
    }
}
