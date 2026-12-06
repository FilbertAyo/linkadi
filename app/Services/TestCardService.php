<?php

namespace App\Services;

use App\Mail\AdminTestCardRequestedMail;
use App\Models\Guest;
use App\Models\SampleInvitation;
use App\Models\SmsLog;
use App\Models\TestCardRequest;
use App\Models\WhatsAppTemplate;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class TestCardService
{
    public const WHATSAPP_TEMPLATE = 'event_invite_v1';

    public function __construct(
        protected SmsGateway $sms,
        protected EventInvitationService $invitationService,
        protected EventWhatsAppInvitationService $whatsappInvites,
        protected GuestQrCodeService $qrCodeService,
        protected PhoneNumberService $phones,
        protected WhatsAppGateway $whatsapp,
        protected AdminNotifier $admins,
    ) {}

    /**
     * @return array{ok: bool, code: string, message: string}
     */
    public function request(string $name, string $phone, ?string $ipAddress = null, string $slug = SampleInvitation::SLUG_WEDDING): array
    {
        $normalized = $this->sms->normalizePhone($phone);

        if ($normalized === null) {
            return $this->result(false, 'invalid_phone', 'Use a 10-digit number starting with 06 or 07.');
        }

        $sample = $this->resolveSample($slug);

        if (! $sample) {
            return $this->result(false, 'unavailable', 'The sample invitation is not available right now.');
        }

        try {
            $result = DB::transaction(function () use ($sample, $name, $normalized, $ipAddress) {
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

                $guest = $this->attachToSampleEvent($sample, $row, $name, $normalized);

                $dispatched = $this->dispatchSms($sample, $row, $name, $normalized);

                if (! $dispatched['ok']) {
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
                }

                $this->invitationService->recordInvitationSent(
                    $guest->fresh(),
                    'sms',
                    $dispatched['url'],
                );

                $row->update([
                    'status' => TestCardRequest::STATUS_SENT,
                    'sms_log_id' => $dispatched['log']?->id,
                    'sent_at' => now(),
                ]);

                return [
                    'ok' => true,
                    'code' => 'sent',
                    'message' => 'A sample invitation is on its way by SMS. If this number is on WhatsApp, you will get it there too.',
                    'row' => $row->fresh(),
                    'guest' => $guest->fresh(['event', 'qrCode']),
                ];
            });
        } catch (UniqueConstraintViolationException) {
            return $this->alreadySent();
        }

        if ($result['ok'] && isset($result['row'], $result['guest'])) {
            $this->dispatchWhatsApp($result['row'], $result['guest']);
            $this->admins->send(new AdminTestCardRequestedMail($result['row']->fresh(['sampleInvitation.event'])));
        }

        return $this->result($result['ok'], $result['code'], $result['message']);
    }

    public function attachToSampleEvent(SampleInvitation $sample, TestCardRequest $row, string $name, string $normalizedPhone): Guest
    {
        $event = $sample->event;
        $e164 = $this->phones->normalize($normalizedPhone) ?: '+'.$normalizedPhone;

        $guest = $event->guests()
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->where(function ($query) use ($e164, $normalizedPhone) {
                $query->where('phone', $e164)
                    ->orWhere('phone', $normalizedPhone)
                    ->orWhere('phone', ltrim($e164, '+'));
            })
            ->first();

        if ($guest) {
            $guest->update([
                'full_name' => $name,
                'phone' => $e164,
            ]);
        } else {
            $guest = $event->guests()->create([
                'full_name' => $name,
                'phone' => $e164,
                'guest_category' => 'Single',
            ]);
        }

        $guest->loadMissing('qrCode');
        if (! $guest->qrCode) {
            $this->qrCodeService->generateForGuest($guest);
        }

        $row->update(['guest_id' => $guest->id]);

        return $guest->fresh('qrCode');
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
     * WhatsApp is best-effort: SMS already succeeded, and numbers not on WhatsApp are skipped.
     * Landing test cards always use Meta Cloud API (not Twilio).
     */
    protected function dispatchWhatsApp(TestCardRequest $row, Guest $guest): void
    {
        $guest->loadMissing('event');

        if ($row->whatsapp_sent_at || ! $guest->event) {
            return;
        }

        $provider = WhatsAppGateway::PROVIDER_META;

        if (! $this->whatsapp->isConfigured($provider)) {
            return;
        }

        $templateId = WhatsAppTemplate::query()
            ->active()
            ->where('name', self::WHATSAPP_TEMPLATE)
            ->value('id');

        try {
            $result = $this->whatsappInvites->sendToGuest(
                $guest->event,
                $guest,
                $templateId,
                false,
                null,
                $provider,
            );

            if ($result['status'] !== 'sent') {
                Log::info('Test card WhatsApp not sent', [
                    'request_id' => $row->id,
                    'guest_id' => $guest->id,
                    'status' => $result['status'],
                    'reason' => $result['reason'] ?? null,
                ]);
            }
        } catch (Throwable $e) {
            Log::warning('Test card WhatsApp failed', [
                'request_id' => $row->id,
                'guest_id' => $guest->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @return array{ok: bool, error: ?string, log: ?SmsLog, url: ?string}
     */
    protected function dispatchSms(SampleInvitation $sample, TestCardRequest $request, string $name, string $normalizedPhone): array
    {
        $event = $sample->event;
        $inviteCode = $sample->inviteCode();
        $invitationUrl = $this->invitationService->buildSmsShortUrl((string) $inviteCode);

        if ($urlError = $this->invitationService->localSmsUrlError($invitationUrl)) {
            return ['ok' => false, 'error' => $urlError, 'log' => null, 'url' => null];
        }

        $recipient = new Guest([
            'full_name' => $name,
            'guest_code' => $sample->sampleGuest()?->guest_code ?: 'G-00001',
        ]);
        $recipient->setRelation('event', $event);

        $template = $event->sms_template ?: SampleInvitation::DEFAULT_SMS_TEMPLATE;
        $message = $this->invitationService->buildSmsMessage($recipient, $invitationUrl, $template, requireGuestCode: false);

        $result = $this->sms->sendSms($normalizedPhone, $message, [
            'event_id' => $event->id,
            'context_type' => TestCardRequest::class,
            'context_id' => $request->id,
        ]);

        return [
            'ok' => $result['ok'],
            'error' => $result['error'],
            'log' => $result['log'],
            'url' => $invitationUrl,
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
