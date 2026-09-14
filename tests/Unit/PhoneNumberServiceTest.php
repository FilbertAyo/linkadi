<?php

namespace Tests\Unit;

use App\Services\PhoneNumberService;
use Tests\TestCase;

class PhoneNumberServiceTest extends TestCase
{
    public function test_it_normalizes_tanzanian_numbers_to_e164(): void
    {
        $phones = app(PhoneNumberService::class);

        $this->assertSame('+255712345678', $phones->normalize('0712345678'));
        $this->assertSame('+255712345678', $phones->normalize('712345678'));
        $this->assertSame('+255712345678', $phones->normalize('255712345678'));
        $this->assertSame('+255712345678', $phones->normalize('+255712345678'));
        $this->assertSame('+255755237692', $phones->normalize('255755237692'));
        $this->assertSame('255755237692', $phones->toSms('255755237692'));
        $this->assertSame('255712345678', $phones->toSms('0712345678'));
        $this->assertSame('whatsapp:+255712345678', $phones->toWhatsAppAddress('0712345678'));
        $this->assertSame('whatsapp:+255783519451', $phones->toWhatsAppAddress('whatsapp:+255783519451'));
        $this->assertSame('+255783519451', $phones->fromWhatsAppAddress('whatsapp:+255783519451'));
        $this->assertNull($phones->normalize('0212345678'));
    }
}
