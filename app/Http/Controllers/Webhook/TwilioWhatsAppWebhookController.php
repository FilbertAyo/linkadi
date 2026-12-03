<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\TestCardRequest;
use App\Models\WhatsAppMessage;
use App\Services\PhoneNumberService;
use App\Services\TwilioWhatsAppService;
use App\Services\WhatsAppQuickReplyService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class TwilioWhatsAppWebhookController extends Controller
{
    public function __construct(
        protected TwilioWhatsAppService $twilio,
        protected PhoneNumberService $phones,
        protected WhatsAppQuickReplyService $quickReplies,
    ) {}

    public function inbound(Request $request): Response
    {
        if (! $this->twilio->signatureIsValid($request)) {
            Log::warning('Twilio WhatsApp inbound signature invalid');

            return response('Invalid signature', 403);
        }

        $from = $this->phones->fromWhatsAppAddress((string) $request->input('From', ''))
            ?? (string) $request->input('From', '');
        $body = (string) $request->input('Body', '');
        $sid = (string) ($request->input('MessageSid') ?: $request->input('SmsSid', ''));

        $message = WhatsAppMessage::create([
            'direction' => WhatsAppMessage::DIRECTION_INBOUND,
            'phone' => $from,
            'body' => $body,
            'status' => WhatsAppMessage::STATUS_RECEIVED,
            'twilio_sid' => $sid !== '' ? $sid : null,
            'payload' => $request->except(['MediaUrl0']),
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
            ?? (config('twilio.whatsapp.inbound_reply_enabled')
                ? (string) config('twilio.whatsapp.inbound_reply')
                : '');

        return $this->twimlReply($reply);
    }

    public function status(Request $request): Response
    {
        if (! $this->twilio->signatureIsValid($request)) {
            Log::warning('Twilio WhatsApp status signature invalid');

            return response('Invalid signature', 403);
        }

        $sid = (string) ($request->input('MessageSid') ?: $request->input('SmsSid', ''));
        if ($sid === '') {
            return response('OK', 200);
        }

        $message = WhatsAppMessage::query()->where('twilio_sid', $sid)->first();
        if ($message === null) {
            return response('OK', 200);
        }

        $mapped = $this->twilio->mapOutboundStatus((string) $request->input('MessageStatus', ''));
        if ($mapped === null || ! $message->canTransitionStatusTo($mapped)) {
            return response('OK', 200);
        }

        $wasFailed = $message->isFailed();
        $error = $request->input('ErrorMessage') ?: $request->input('ErrorCode');
        $payload = $message->payload ?? [];
        if (! is_array($payload)) {
            $payload = [];
        }

        $errorMessage = $mapped === WhatsAppMessage::STATUS_FAILED
            ? $this->twilio->describeError($request->input('ErrorCode'), is_scalar($error) ? (string) $error : $message->error_message)
            : (in_array($mapped, [WhatsAppMessage::STATUS_DELIVERED, WhatsAppMessage::STATUS_READ], true) ? null : $message->error_message);

        $message->update([
            'status' => $mapped,
            'error_message' => $errorMessage,
            'payload' => array_merge($payload, $request->all()),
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

        return response('OK', 200);
    }

    protected function twimlReply(string $reply): Response
    {
        $reply = trim($reply);
        $xml = '<?xml version="1.0" encoding="UTF-8"?><Response></Response>';

        if ($reply !== '') {
            $xml = '<?xml version="1.0" encoding="UTF-8"?><Response><Message>'
                .htmlspecialchars($reply, ENT_XML1 | ENT_QUOTES, 'UTF-8')
                .'</Message></Response>';
        }

        return response($xml, 200, ['Content-Type' => 'text/xml; charset=UTF-8']);
    }
}
