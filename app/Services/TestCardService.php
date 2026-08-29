<?php

namespace App\Services;

use App\Models\Guest;
use App\Models\SampleInvitation;
use App\Models\SmsLog;
use App\Models\TestCardRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class TestCardService
{
    public function __construct(
        protected BeemSmsService $beem,
        protected EventInvitationService $invitationService,
    ) {}

    /**
     * @return array{ok: bool, code: string, message: string}
     */
    public function request(string $name, string $phone, ?string $ipAddress = null, string $slug = SampleInvitation::SLUG_WEDDING): array
    {
        $normalized = $this->beem->normalizePhone($phone);

        if ($normalized === null) {
            return $this->result(false, 'invalid_phone', 'Use a 10-digit number starting with 06 or 07.');
        }

        $sample = $this->resolveSample($slug);

        if (! $sample) {
            return $this->result(false, 'unavailable', 'The sample invitation is not available right now.');
        }

        try {
            return DB::transaction(function () use ($sample, $name, $normalized, $ipAddress) {
                $row = TestCardRequest::query()
                    ->where('sample_invitation_id', $sample->id)
                    ->where('phone', $normalized)
                    ->lockForUpdate()
                    ->first();

                if ($row?->isSent()) {
                    return $this->alreadySent();
                }

                if (! $row) {
                    $row = TestCardRequest::query()->create([
                        'sample_invitation_id' => $sample->id,
                        'name' => $name,
                        'phone' => $normalized,
                        'status' => TestCardRequest::STATUS_PENDING,
                        'ip_address' => $ipAddress,
                    ]);
                } else {
                    $row->fill([
                        'name' => $name,
                        'status' => TestCardRequest::STATUS_PENDING,
                        'ip_address' => $ipAddress,
                    ])->save();
                }

                $dispatched = $this->dispatchSms($sample, $row, $name, $normalized);

                if ($dispatched['ok']) {
                    $row->update([
                        'status' => TestCardRequest::STATUS_SENT,
                        'sms_log_id' => $dispatched['log']?->id,
                        'sent_at' => now(),
                    ]);

                    return $this->result(true, 'sent', 'A sample invitation is on its way.');
                }

                $row->update([
                    'status' => TestCardRequest::STATUS_FAILED,
                    'sms_log_id' => $dispatched['log']?->id,
                    'sent_at' => null,
                ]);

                return $this->result(
                    false,
                    'sms_failed',
                    $dispatched['error'] ?: 'Could not send the test card. Please try again.',
                );
            });
        } catch (UniqueConstraintViolationException) {
            return $this->alreadySent();
        }
    }

    protected function resolveSample(string $slug): ?SampleInvitation
    {
        $sample = SampleInvitation::query()
            ->active()
            ->where('slug', $slug)
            ->with(['event.guests.qrCode'])
            ->first();

        if (! $sample?->event) {
            return null;
        }

        if (! $this->invitationService->isEventPubliclyAccessible($sample->event)) {
            return null;
        }

        if (! $sample->inviteCode()) {
            return null;
        }

        return $sample;
    }

    /**
     * @return array{ok: bool, error: ?string, log: ?SmsLog}
     */
    protected function dispatchSms(SampleInvitation $sample, TestCardRequest $request, string $name, string $normalizedPhone): array
    {
        $event = $sample->event;
        $inviteCode = $sample->inviteCode();
        $invitationUrl = $this->invitationService->buildSmsShortUrl((string) $inviteCode);

        if ($urlError = $this->invitationService->localSmsUrlError($invitationUrl)) {
            return ['ok' => false, 'error' => $urlError, 'log' => null];
        }

        $recipient = new Guest([
            'full_name' => $name,
            'guest_code' => $sample->sampleGuest()?->guest_code ?: 'G-00001',
        ]);
        $recipient->setRelation('event', $event);

        $template = $event->sms_template ?: SampleInvitation::DEFAULT_SMS_TEMPLATE;
        $message = $this->invitationService->buildSmsMessage($recipient, $invitationUrl, $template, requireGuestCode: false);

        if (mb_strlen($message) > EventInvitationService::SMS_MAX_LENGTH) {
            return ['ok' => false, 'error' => 'Message exceeds 160 characters.', 'log' => null];
        }

        $result = $this->beem->sendSms($normalizedPhone, $message, [
            'event_id' => $event->id,
            'context_type' => TestCardRequest::class,
            'context_id' => $request->id,
        ]);

        return [
            'ok' => $result['ok'],
            'error' => $result['error'],
            'log' => $result['log'],
        ];
    }

    /**
     * @return array{ok: bool, code: string, message: string}
     */
    protected function alreadySent(): array
    {
        return $this->result(false, 'already_sent', 'Test card already sent to this number.');
    }

    /**
     * @return array{ok: bool, code: string, message: string}
     */
    protected function result(bool $ok, string $code, string $message): array
    {
        return compact('ok', 'code', 'message');
    }
}
