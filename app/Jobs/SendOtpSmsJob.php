<?php

namespace App\Jobs;

use App\Models\OtpChallenge;
use App\Services\BeemSmsService;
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

    public function handle(BeemSmsService $beem): void
    {
        $challenge = OtpChallenge::query()->find($this->challengeId);

        if (! $challenge instanceof OtpChallenge || $challenge->phone === null) {
            return;
        }

        $minutes = max(1, (int) ceil(((int) config('otp.ttl_seconds', 300)) / 60));
        $message = str_replace(
            [':code', ':minutes'],
            [$this->plainCode, (string) $minutes],
            (string) config('otp.sms_template'),
        );

        $result = $beem->sendSms($challenge->phone, $message, [
            'context_type' => OtpChallenge::class,
            'context_id' => $challenge->id,
            'user_id' => $challenge->user_id,
            'log_message' => (string) config('otp.sms_log_message'),
        ]);

        if (! $result['ok']) {
            Log::warning('OTP SMS send failed', [
                'challenge_id' => $challenge->id,
                'error' => $result['error'],
            ]);
        }
    }
}
