<?php

namespace Tests\Unit;

use App\Services\SmsSegmentCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SmsSegmentCalculatorTest extends TestCase
{
    /**
     * @return array<string, array{string, int, string}>
     */
    public static function messages(): array
    {
        return [
            '160 gsm' => [str_repeat('a', 160), 1, 'gsm'],
            '161 gsm' => [str_repeat('a', 161), 2, 'gsm'],
            '306 gsm' => [str_repeat('a', 306), 2, 'gsm'],
            '307 gsm' => [str_repeat('a', 307), 3, 'gsm'],
            '70 unicode' => [str_repeat('ā', 70), 1, 'unicode'],
            '71 unicode' => [str_repeat('ā', 71), 2, 'unicode'],
            'extended chars count twice' => [str_repeat('a', 159).'{', 2, 'gsm'],
            'emoji forces unicode' => ['Karibu 🎉', 1, 'unicode'],
        ];
    }

    #[DataProvider('messages')]
    public function test_credits(string $message, int $credits, string $encoding): void
    {
        $result = (new SmsSegmentCalculator)->calculate($message);

        $this->assertSame($credits, $result['credits']);
        $this->assertSame($encoding, $result['encoding']);
    }
}
