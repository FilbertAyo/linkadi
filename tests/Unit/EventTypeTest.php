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

    public function test_gold_types_use_gold_icon_and_amber_badge(): void
    {
        $this->assertStringContainsString('C9A227', EventType::Wedding->iconClass());
        $this->assertStringContainsString('amber', EventType::Wedding->badgeClass());
        $this->assertSame(EventType::Wedding->iconClass(), EventType::Engagement->iconClass());
        $this->assertSame(EventType::Wedding->badgeClass(), EventType::Anniversary->badgeClass());
    }

    public function test_every_type_has_badge_and_icon_classes(): void
    {
        foreach (EventType::cases() as $type) {
            $this->assertNotSame('', $type->badgeClass());
            $this->assertNotSame('', $type->iconClass());
        }
    }
}
