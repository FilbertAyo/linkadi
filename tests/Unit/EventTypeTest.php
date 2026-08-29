<?php

namespace Tests\Unit;

use App\Enums\EventType;
use PHPUnit\Framework\TestCase;

class EventTypeTest extends TestCase
{
    public function test_wedding_engagement_and_anniversary_use_gold_accent(): void
    {
        $this->assertTrue(EventType::Wedding->usesGoldAccent());
        $this->assertTrue(EventType::Engagement->usesGoldAccent());
        $this->assertTrue(EventType::Anniversary->usesGoldAccent());
        $this->assertFalse(EventType::Memorial->usesGoldAccent());
        $this->assertFalse(EventType::Birthday->usesGoldAccent());
    }

    public function test_types_share_a_quiet_badge_class(): void
    {
        $this->assertSame('bg-gray-100 text-gray-600', EventType::Wedding->badgeClass());
        $this->assertSame(EventType::Wedding->badgeClass(), EventType::Memorial->badgeClass());
    }

    public function test_every_type_has_a_committee_label(): void
    {
        foreach (EventType::cases() as $type) {
            $this->assertNotSame('', $type->committeeLabel());
            $this->assertStringContainsString('Committee', $type->committeeLabel());
        }

        $this->assertSame('Wedding Committee', EventType::Wedding->committeeLabel());
        $this->assertSame('Send-Off Committee', EventType::SendOff->committeeLabel());
        $this->assertSame('Celebration Committee', EventType::Celebration->committeeLabel());
    }

    public function test_every_type_has_badge_class_and_default_invite_icon_asset(): void
    {
        foreach (EventType::cases() as $type) {
            $this->assertNotSame('', $type->badgeClass());
            $this->assertSame('images/events/'.$type->value.'.svg', $type->defaultInviteIconAsset());
        }
    }
}
