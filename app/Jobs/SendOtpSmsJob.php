<?php

namespace App\Jobs;

use App\Models\OtpChallenge;
use App\Services\OtpService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendOtpSmsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public int $challengeId,
        public string $plainCode,
    ) {}

    public function handle(OtpService $otp): void
    {
        $challenge = OtpChallenge::query()->find($this->challengeId);

        if (! $challenge instanceof OtpChallenge || ! $challenge->isUsable()) {
            return;
        }

        $result = $otp->deliverSms($challenge, $this->plainCode);

        if (! $result['ok']) {
            Log::warning('OTP SMS send failed', [
                'challenge_id' => $challenge->id,
                'error' => $result['error'],
            ]);
        }
    }
}
