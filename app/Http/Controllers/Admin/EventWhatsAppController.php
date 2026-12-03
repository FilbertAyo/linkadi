<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Guest;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;
use App\Services\EventInvitationService;
use App\Services\EventWhatsAppInvitationService;
use App\Services\GuestQrCodeService;
use App\Services\GuestSharePosterService;
use App\Services\MetaWhatsAppService;
use App\Services\WhatsAppGateway;
use App\Services\WhatsAppGuestListPdf;
use App\Support\EventWorkspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EventWhatsAppController extends Controller
{
    public function index(
        Request $request,
        Event $event,
        EventInvitationService $invitationService,
        EventWhatsAppInvitationService $whatsappInvites,
        WhatsAppGateway $whatsapp,
        MetaWhatsAppService $metaWhatsapp,
    ): View {
        $this->authorize('manageGuests', $event);

        $templates = WhatsAppTemplate::query()->active()->orderBy('label')->get();
        $selectedTemplate = $whatsappInvites->resolveTemplate($event);

        $query = $event->guests()->with([
            'qrCode',
            'invitations' => fn ($q) => $q->where('channel', 'whatsapp')->latest()->limit(1),
        ]);

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%')
                    ->orWhere('guest_code', 'like', '%'.$search.'%');
            });
        }

        $filter = $request->get('filter');
        if ($filter === 'with_phone') {
            $query->whereNotNull('phone')->where('phone', '!=', '');
        } elseif ($filter === 'no_phone') {
            $query->where(fn ($q) => $q->whereNull('phone')->orWhere('phone', ''));
        } elseif ($filter === 'not_sent') {
            $query->whereDoesntHave('invitations', fn ($q) => $q->where('channel', 'whatsapp'));
        } elseif ($filter === 'sent') {
            $query->whereHas('invitations', fn ($q) => $q->where('channel', 'whatsapp'));
        } elseif ($filter === 'failed') {
            $query->whereDoesntHave('invitations', fn ($q) => $q->where('channel', 'whatsapp'))
                ->whereHas('whatsappMessages', fn ($q) => $q->where('status', WhatsAppMessage::STATUS_FAILED));
        }

        $guests = $query->latest()->paginate(15)->onEachSide(1)->withQueryString();
        $this->attachLatestOutboundWhatsapp($guests->getCollection());

        $stats = [
            'total' => $event->guests()->count(),
            'with_phone' => $event->guests()->whereNotNull('phone')->where('phone', '!=', '')->count(),
            'sent' => $event->guests()->whereHas('invitations', fn ($q) => $q->where('channel', 'whatsapp'))->count(),
            'failed' => $event->guests()
                ->whereDoesntHave('invitations', fn ($q) => $q->where('channel', 'whatsapp'))
                ->whereHas('whatsappMessages', fn ($q) => $q->where('status', WhatsAppMessage::STATUS_FAILED))
                ->count(),
            'pending' => $event->guests()
                ->whereNotNull('phone')
                ->where('phone', '!=', '')
                ->whereDoesntHave('invitations', fn ($q) => $q->where('channel', 'whatsapp'))
                ->count(),
        ];

        $providerOptions = $whatsapp->providerOptions();
        $defaultProvider = $whatsapp->eventProvider($event->id) ?? $whatsapp->provider();
        if (! $whatsapp->isConfigured($defaultProvider)) {
            $defaultProvider = collect($providerOptions)->firstWhere('configured', true)['id']
                ?? $defaultProvider;
        }

        $metaWebhookConfigured = $metaWhatsapp->isWebhookConfigured();
        $metaLastStatusWebhookAt = $metaWhatsapp->lastStatusWebhookAt();
        $metaHasUnconfirmedSends = $metaLastStatusWebhookAt === null
            && WhatsAppMessage::query()
                ->outbound()
                ->where('event_id', $event->id)
                ->where('provider', WhatsAppMessage::PROVIDER_META)
                ->whereIn('status', [WhatsAppMessage::STATUS_QUEUED, WhatsAppMessage::STATUS_SENT])
                ->exists();

        return view('admin.events.whatsapp.index', [
            'event' => $event,
            'guests' => $guests,
            'templates' => $templates,
            'selectedTemplate' => $selectedTemplate,
            'stats' => $stats,
            'configured' => $whatsapp->anyConfigured(),
            'usingSandbox' => $whatsapp->isSandboxFrom($defaultProvider),
            'provider' => $defaultProvider,
            'providerOptions' => $providerOptions,
            'batchSize' => EventWhatsAppInvitationService::BATCH_SIZE,
            'linkWarning' => $invitationService->localWhatsAppUrlError(),
            'sandboxJoin' => (string) config('twilio.whatsapp.sandbox_join'),
            'sandboxNumber' => (string) config('twilio.whatsapp.sandbox_number'),
            'metaWebhookConfigured' => $metaWebhookConfigured,
            'metaWebhookUrl' => route('webhooks.meta.whatsapp.handle'),
            'metaLastStatusWebhookAt' => $metaLastStatusWebhookAt,
            'metaHasUnconfirmedSends' => $metaHasUnconfirmedSends,
        ]);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Guest>  $guests
     */
    protected function attachLatestOutboundWhatsapp($guests): void
    {
        $ids = $guests->pluck('id')->filter()->all();
        if ($ids === []) {
            return;
        }

        $latestIds = WhatsAppMessage::query()
            ->selectRaw('MAX(id) as id')
            ->where('context_type', Guest::class)
            ->where('direction', WhatsAppMessage::DIRECTION_OUTBOUND)
            ->whereIn('context_id', $ids)
            ->groupBy('context_id')
            ->pluck('id');

        $messages = WhatsAppMessage::query()->whereIn('id', $latestIds)->get()->keyBy('context_id');

        $guests->each(function (Guest $guest) use ($messages) {
            $guest->setRelation('latestOutboundWhatsapp', $messages->get($guest->id));
        });
    }

    public function updateTemplate(Request $request, Event $event): RedirectResponse
    {
        $this->authorize('manageGuests', $event);

        $validated = $request->validate([
            'whatsapp_template_id' => ['required', 'integer', 'exists:whatsapp_templates,id'],
        ]);

        abort_unless(WhatsAppTemplate::query()->active()->whereKey($validated['whatsapp_template_id'])->exists(), 422);

        $event->update(['whatsapp_template_id' => $validated['whatsapp_template_id']]);

        return back()->with('success', 'WhatsApp template selected.');
    }

    public function preview(
        Request $request,
        Event $event,
        Guest $guest,
        EventWhatsAppInvitationService $whatsappInvites,
        GuestSharePosterService $sharePoster,
    ): JsonResponse {
        $this->authorize('manageGuests', $event);
        abort_unless($guest->event_id === $event->id, 404);

        $preview = $whatsappInvites->preview(
            $event,
            $guest,
            $request->integer('whatsapp_template_id') ?: null,
        );
        $canSharePoster = $sharePoster->canSharePoster($event);
        $guest->loadMissing('qrCode');
        $posterVersion = implode('-', [
            $event->updated_at?->timestamp ?? 0,
            $guest->qrCode?->generated_at?->timestamp ?? 0,
        ]);

        return response()->json(array_merge($preview, [
            'has_qr' => $guest->qrCode !== null,
            'can_share_poster' => $canSharePoster,
            'poster_share_url' => $canSharePoster
                ? EventWorkspace::route('whatsapp.share-poster', [$event, $guest]).'?v='.$posterVersion
                : null,
        ]));
    }

    public function send(
        Request $request,
        Event $event,
        Guest $guest,
        EventWhatsAppInvitationService $whatsappInvites,
        WhatsAppGateway $whatsapp,
    ): JsonResponse {
        $this->authorize('manageGuests', $event);
        abort_unless($guest->event_id === $event->id, 404);

        $validated = $request->validate([
            'force' => ['sometimes', 'boolean'],
            'whatsapp_template_id' => ['nullable', 'integer', 'exists:whatsapp_templates,id'],
            'provider' => ['nullable', 'in:meta,twilio'],
        ]);

        if (! empty($validated['provider'])) {
            $whatsapp->setEventProvider($event->id, $validated['provider'], $request->user()?->id);
        }

        try {
            $result = $whatsappInvites->sendToGuest(
                $event,
                $guest,
                isset($validated['whatsapp_template_id']) ? (int) $validated['whatsapp_template_id'] : null,
                $request->boolean('force'),
                $request->user()?->id,
                $validated['provider'] ?? null,
            );
        } catch (\Throwable $e) {
            report($e);

            $result = [
                'status' => 'failed',
                'reason' => $e->getMessage(),
                'guest_id' => $guest->uuid,
            ];
        }

        $status = $result['status'] === 'sent' ? 200 : ($result['status'] === 'skipped' ? 409 : 422);

        return response()->json($result, $status);
    }

    public function updateProvider(Request $request, Event $event, WhatsAppGateway $whatsapp): JsonResponse
    {
        $this->authorize('manageGuests', $event);

        $validated = $request->validate([
            'provider' => ['required', 'in:meta,twilio'],
        ]);

        $whatsapp->setEventProvider($event->id, $validated['provider'], $request->user()?->id);

        return response()->json(['provider' => $validated['provider']]);
    }

    public function sendBatch(
        Request $request,
        Event $event,
        EventWhatsAppInvitationService $whatsappInvites,
        WhatsAppGateway $whatsapp,
    ): JsonResponse {
        $this->authorize('manageGuests', $event);

        $validated = $request->validate([
            'scope' => ['nullable', 'in:pending,selected,failed'],
            'force' => ['sometimes', 'boolean'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:25'],
            'after_id' => ['sometimes', 'integer', 'min:0'],
            'guest_ids' => ['sometimes', 'array'],
            'guest_ids.*' => ['string'],
            'whatsapp_template_id' => ['nullable', 'integer', 'exists:whatsapp_templates,id'],
            'provider' => ['nullable', 'in:meta,twilio'],
        ]);

        if (! empty($validated['provider'])) {
            $whatsapp->setEventProvider($event->id, $validated['provider'], $request->user()?->id);
        }

        $guestIds = $validated['guest_ids'] ?? [];
        $scope = $validated['scope'] ?? 'pending';

        if ($scope === 'selected' && $guestIds === []) {
            return response()->json([
                'message' => 'Select at least one guest.',
                'sent' => 0,
                'skipped' => 0,
                'failed' => 0,
                'remaining' => 0,
                'after_id' => (int) ($validated['after_id'] ?? 0),
                'results' => [],
            ], 422);
        }

        $result = $whatsappInvites->sendBatch(
            $event,
            $guestIds,
            $scope,
            $request->boolean('force'),
            (int) ($validated['limit'] ?? EventWhatsAppInvitationService::BATCH_SIZE),
            (int) ($validated['after_id'] ?? 0),
            $request->user()?->id,
            isset($validated['whatsapp_template_id']) ? (int) $validated['whatsapp_template_id'] : null,
            $validated['provider'] ?? null,
        );

        return response()->json($result);
    }

    public function download(Request $request, Event $event, WhatsAppGuestListPdf $pdf): Response
    {
        $this->authorize('manageGuests', $event);

        $validated = $request->validate([
            'scope' => ['required', 'in:selected,failed'],
            'guest_ids' => ['required_if:scope,selected', 'array', 'min:1', 'max:500'],
            'guest_ids.*' => ['string', 'max:40'],
        ]);

        $failedOnly = $validated['scope'] === 'failed';
        $guests = $this->guestsForWhatsAppDownload($event, $failedOnly, $validated['guest_ids'] ?? []);
        $heading = $failedOnly ? 'Failed WhatsApp numbers' : 'Selected WhatsApp contacts';
        $binary = $pdf->render($event, $this->whatsappDownloadRows($guests), $heading);
        $filename = $failedOnly ? 'linkadi-failed-whatsapp-numbers.pdf' : 'linkadi-whatsapp-contacts.pdf';

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * @param  list<string>  $guestIds
     * @return Collection<int, Guest>
     */
    protected function guestsForWhatsAppDownload(Event $event, bool $failedOnly, array $guestIds): Collection
    {
        $query = $event->guests()->with([
            'invitations' => fn ($q) => $q->where('channel', 'whatsapp'),
        ]);

        if ($failedOnly) {
            $query->whereNotNull('phone')
                ->where('phone', '!=', '')
                ->whereDoesntHave('invitations', fn ($q) => $q->where('channel', 'whatsapp'))
                ->whereHas('whatsappMessages', fn ($q) => $q->where('status', WhatsAppMessage::STATUS_FAILED));
        } else {
            $query->whereIn('uuid', $guestIds);
        }

        $guests = $query->orderBy('full_name')->get();
        $this->attachLatestOutboundWhatsapp($guests);

        return $guests;
    }

    /**
     * @param  Collection<int, Guest>  $guests
     * @return list<array{name: string, phone: string, status: string, reason: string}>
     */
    protected function whatsappDownloadRows(Collection $guests): array
    {
        return $guests->map(function (Guest $guest) {
            $sent = $guest->invitations->isNotEmpty();
            $message = $guest->latestOutboundWhatsapp;
            $failed = ! $sent && $message?->isFailed();
            $reason = $failed ? trim((string) ($message->error_message ?: 'WhatsApp failed.')) : '';

            return [
                'name' => (string) $guest->full_name,
                'phone' => (string) ($guest->phone ?? ''),
                'status' => $sent ? 'Sent' : ($failed ? 'Failed' : 'Not sent'),
                'reason' => $reason,
            ];
        })->all();
    }

    public function test(Request $request, Event $event, EventWhatsAppInvitationService $whatsappInvites): JsonResponse
    {
        $this->authorize('manageGuests', $event);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
            'guest_id' => ['nullable', 'string'],
            'whatsapp_template_id' => ['nullable', 'integer', 'exists:whatsapp_templates,id'],
            'provider' => ['nullable', 'in:meta,twilio'],
        ]);

        $guest = null;
        if (! empty($validated['guest_id'])) {
            $guest = $event->guests()->where('uuid', $validated['guest_id'])->first();
            abort_unless($guest !== null, 404);
        }

        $result = $whatsappInvites->sendTest(
            $event,
            $validated['phone'],
            $guest,
            isset($validated['whatsapp_template_id']) ? (int) $validated['whatsapp_template_id'] : null,
            $request->user()?->id,
            $validated['provider'] ?? null,
        );

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function sharePoster(Event $event, Guest $guest, GuestSharePosterService $sharePoster)
    {
        $this->authorize('manageGuests', $event);
        abort_unless($guest->event_id === $event->id, 404);

        $path = $sharePoster->ensureForGuest($guest);
        abort_unless($path && Storage::disk('public')->exists($path), 404);

        $contents = Storage::disk('public')->get($path);
        abort_unless(is_string($contents) && $contents !== '', 404);

        return response($contents, 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Disposition' => 'inline; filename="invite-'.$guest->guest_code.'.jpg"',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function markSent(Request $request, Event $event, Guest $guest, EventInvitationService $invitationService, GuestQrCodeService $qrService): JsonResponse
    {
        $this->authorize('manageGuests', $event);
        abort_unless($guest->event_id === $event->id, 404);

        $url = $qrService->getInvitationUrlForGuest($guest) ?? '';

        $invitationService->recordInvitationSent($guest, 'whatsapp', $url, $request->user()->id);

        return response()->json(['success' => true]);
    }

    public function revokeSent(Request $request, Event $event, Guest $guest): JsonResponse
    {
        $this->authorize('manageGuests', $event);
        abort_unless($guest->event_id === $event->id, 404);

        $revoked = $guest->invitations()->where('channel', 'whatsapp')->delete();

        if ($revoked > 0) {
            AuditLog::log('event.guest.invitation_revoked', $guest, [], [
                'channel' => 'whatsapp',
                'event_id' => $guest->event_id,
                'revoked_count' => $revoked,
                'revoked_by' => $request->user()?->id,
            ], "WhatsApp send record revoked for {$guest->full_name}.");
        }

        return response()->json([
            'success' => true,
            'revoked' => $revoked,
        ]);
    }
}
