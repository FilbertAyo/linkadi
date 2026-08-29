<?php

namespace Tests\Unit;

use App\Models\EventMc;
use Tests\TestCase;

class EventMcTest extends TestCase
{
    public function test_social_urls_are_built_from_handles_and_empty_links_are_omitted(): void
    {
        $mc = new EventMc([
            'name' => 'DJ Hashim',
            'instagram' => '@djhashim',
            'whatsapp' => '0755111000',
        ]);

        $this->assertSame('https://www.instagram.com/djhashim', $mc->instagramUrl());
        $this->assertNull($mc->facebookUrl());
        $this->assertSame('https://wa.me/255755111000', $mc->whatsappUrl());
        $this->assertCount(2, $mc->socialLinks());
        $this->assertSame(['instagram', 'whatsapp'], array_column($mc->socialLinks(), 'platform'));
    }

    public function test_full_social_urls_are_kept(): void
    {
        $mc = new EventMc([
            'name' => 'DJ Hashim',
            'instagram' => 'https://instagram.com/dj.hashim',
            'facebook' => 'facebook.com/djhashim',
        ]);

        $this->assertSame('https://instagram.com/dj.hashim', $mc->instagramUrl());
        $this->assertSame('https://www.facebook.com/djhashim', $mc->facebookUrl());
    }
}
