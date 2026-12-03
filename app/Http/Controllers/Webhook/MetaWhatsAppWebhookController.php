<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\TestCardRequest;
use App\Models\WhatsAppMessage;
use App\Services\MetaWhatsAppService;
use App\Services\PhoneNumberService;
use App\Services\WhatsAppQuickReplyService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class MetaWhatsAppWebhookController extends Controller
{
    public function __construct(
        protected MetaWhatsAppService $meta,
        protected PhoneNumberService $phones,
        protected WhatsAppQuickReplyService $quickReplies,
    ) {}

    public function verify(Request $request): Response
    {
        $challenge = $this->meta->verifyWebhook($request);

        if ($challenge === null) {
            return response('Forbidden', 403);
        }

        return response($challenge, 200)->header('Content-Type', 'text/plain');
    }

    public function handle(Request $request): Response
    {
        if (! $this->meta->signatureIsValid($request)) {
            Log::warning('Meta WhatsApp webhook signature invalid', [
                'app_secret_configured' => filled(config('whatsapp.meta.app_secret')),
                'has_signature_header' => $request->headers->has('X-Hub-Signature-256'),
            ]);

            return response('Invalid signature', 403);
        }

        $payload = $request->all();
        $entries = data_get($payload, 'entry', []);

        if (! is_array($entries)) {
            return response('OK', 200);
        }

        foreach ($entries as $entry) {
            $changes = data_get($entry, 'changes', []);
            if (! is_array($changes)) {
                continue;
            }

            foreach ($changes as $change) {
                if (data_get($change, 'field') !== 'messages') {
                    continue;
                }

                $value = data_get($change, 'value', []);
                if (! is_array($value)) {
                    continue;
                }

                $this->handleStatuses($value);
                $this->handleInbound($value);
            }
        }

        return response('OK', 200);
    }

    /**
     * @param  array<string, mixed>  $value
     */
    protected function handleStatuses(array $value): void
    {
        $statuses = data_get($value, 'statuses', []);
        if (! is_array($statuses) || $statuses === []) {
            return;
        }

        $this->meta->recordStatusWebhookReceived();

        foreach ($statuses as $status) {
            if (! is_array($status)) {
                continue;
            }

            $id = (string) ($status['id'] ?? '');
            if ($id === '') {
                continue;
            }

            $message = WhatsAppMessage::query()->where('twilio_sid', $id)->first();
            if ($message === null) {
                Log::info('Meta WhatsApp status webhook for unknown message', [
                    'wamid' => $id,
                    'status' => $status['status'] ?? null,
                ]);

                continue;
            }

            $mapped = $this->meta->mapOutboundStatus((string) ($status['status'] ?? ''));
            if ($mapped === null) {
                continue;
            }

            if (! $message->canTransitionStatusTo($mapped)) {
                continue;
            }

            $wasFailed = $message->isFailed();
            $errors = data_get($status, 'errors.0');
            $errorCode = is_array($errors) ? ($errors['code'] ?? null) : null;
            $errorDetail = is_array($errors)
                ? (data_get($errors, 'error_data.details')
                    ?? ($errors['message'] ?? ($errors['title'] ?? null)))
                : null;

            $payload = $message->payload ?? [];
            if (! is_array($payload)) {
                $payload = [];
            }

            $errorMessage = $mapped === WhatsAppMessage::STATUS_FAILED
                ? $this->meta->describeError($errorCode, is_string($errorDetail) ? $errorDetail : $message->error_message)
                : (in_array($mapped, [WhatsAppMessage::STATUS_DELIVERED, WhatsAppMessage::STATUS_READ], true) ? null : $message->error_message);

            $message->update([
                'status' => $mapped,
                'error_message' => $errorMessage,
                'payload' => array_merge($payload, ['status_webhook' => $status]),
            ]);

            if ($mapped === WhatsAppMessage::STATUS_FAILED && ! $wasFailed && $message->context_type === Guest::class && $message->context_id) {
                Invitation::query()
                    ->where('guest_id', $message->context_id)
                    ->where('channel', 'whatsapp')
                    ->orderByDesc('id')
                    ->limit(1)
                    ->delete();

                TestCardRequest::query()
                    ->where('guest_id', $message->context_id)
                    ->update(['whatsapp_sent_at' => null]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $value
     */
    protected function handleInbound(array $value): void
    {
        $messages = data_get($value, 'messages', []);
        if (! is_array($messages)) {
            return;
        }

        foreach ($messages as $inbound) {
            if (! is_array($inbound)) {
                continue;
            }

            $from = $this->phones->normalize((string) ($inbound['from'] ?? ''))
                ?? (string) ($inbound['from'] ?? '');
            $body = $this->extractInboundBody($inbound);
            $sid = (string) ($inbound['id'] ?? '');

            $message = WhatsAppMessage::create([
                'direction' => WhatsAppMessage::DIRECTION_INBOUND,
                'phone' => $from,
                'body' => $body,
                'status' => WhatsAppMessage::STATUS_RECEIVED,
                'provider' => WhatsAppMessage::PROVIDER_META,
                'twilio_sid' => $sid !== '' ? $sid : null,
                'payload' => $inbound,
            ]);

            $handled = $this->quickReplies->handle($from, $body);
            if ($handled['guest_id']) {
                $message->update([
                    'context_type' => Guest::class,
                    'context_id' => $handled['guest_id'],
                    'event_id' => $handled['event_id'],
                ]);
            }

            $reply = $handled['reply']
                ?? (config('whatsapp.meta.inbound_reply_enabled')
                    ? (string) config('whatsapp.meta.inbound_reply')
                    : '');

            if (is_string($reply) && trim($reply) !== '') {
                $this->meta->sendText($from, trim($reply));
            }
        }
    }

    /**
     * @param  array<string, mixed>  $inbound
     */
    protected function extractInboundBody(array $inbound): string
    {
        $type = (string) ($inbound['type'] ?? '');

        return match ($type) {
            'text' => (string) data_get($inbound, 'text.body', ''),
            'button' => (string) data_get($inbound, 'button.text', data_get($inbound, 'button.payload', '')),
            'interactive' => (string) (
                data_get($inbound, 'interactive.button_reply.title')
                ?? data_get($inbound, 'interactive.list_reply.title')
                ?? ''
            ),
            default => '',
        };
    }
}
