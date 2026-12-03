<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Guest;
use App\Models\SmsLog;
use App\Services\EventInvitationService;
use App\Services\EventSmsInvitationService;
use App\Services\SmsGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventSmsController extends Controller
{
    public function index(
        Request $request,
        Event $event,
        EventInvitationService $invitationService,
        EventSmsInvitationService $smsInvites,
        SmsGateway $gateway,
    ): View {
        $this->authorize('sendEventSms', $event);

        $template = $invitationService->ensureSmsPlaceholders(
            $event->sms_template ?: $invitationService->defaultSmsTemplate()
        );

        $query = $event->guests()->with([
            'qrCode',
            'invitations' => fn ($q) => $q->where('channel', 'sms')->latest()->limit(1),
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
            $query->whereDoesntHave('invitations', fn ($q) => $q->where('channel', 'sms'));
        } elseif ($filter === 'sent') {
            $query->whereHas('invitations', fn ($q) => $q->where('channel', 'sms'));
        } elseif ($filter === 'failed') {
            $query->whereDoesntHave('invitations', fn ($q) => $q->where('channel', 'sms'))
                ->whereHas('smsLogs', fn ($q) => $q->where('status', SmsLog::STATUS_FAILED));
        }

        $guests = $query->latest()->paginate(15)->onEachSide(1)->withQueryString();
        $this->attachLatestSmsLogs($guests->getCollection());

        $stats = [
            'total' => $event->guests()->count(),
            'with_phone' => $event->guests()->whereNotNull('phone')->where('phone', '!=', '')->count(),
            'sent' => $event->guests()->whereHas('invitations', fn ($q) => $q->where('channel', 'sms'))->count(),
            'failed' => SmsLog::query()
                ->failed()
                ->where('event_id', $event->id)
                ->where('context_type', Guest::class)
                ->count(),
            'pending' => $event->guests()
                ->whereNotNull('phone')
                ->where('phone', '!=', '')
                ->whereDoesntHave('invitations', fn ($q) => $q->where('channel', 'sms'))
                ->count(),
        ];

        $provider = $gateway->providerForEvent($event->id);
        $providerOptions = $this->providerOptions($gateway);

        return view('admin.events.sms.index', [
            'event' => $event,
            'guests' => $guests,
            'template' => $template,
            'stats' => $stats,
            'configured' => $gateway->isConfigured(),
            'provider' => $provider,
            'providerOptions' => $providerOptions,
            'providerPinned' => $gateway->eventProvider($event->id) !== null,
            'defaultProvider' => $gateway->defaultProvider(),
            'maxLength' => EventInvitationService::SMS_TEMPLATE_MAX_LENGTH,
            'templateCredits' => $smsInvites->creditsForTemplate($event, $template),
            'batchSize' => EventSmsInvitationService::BATCH_SIZE,
            'linkWarning' => $invitationService->localSmsUrlError(),
        ]);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Guest>  $guests
     */
    protected function attachLatestSmsLogs($guests): void
    {
        $ids = $guests->pluck('id')->filter()->all();
        if ($ids === []) {
            return;
        }

        $latestIds = SmsLog::query()
            ->selectRaw('MAX(id) as id')
            ->where('context_type', Guest::class)
            ->whereIn('context_id', $ids)
            ->groupBy('context_id')
            ->pluck('id');

        $logs = SmsLog::query()->whereIn('id', $latestIds)->get()->keyBy('context_id');

        $guests->each(function (Guest $guest) use ($logs) {
            $guest->setRelation('latestSmsLog', $logs->get($guest->id));
        });
    }

    public function updateTemplate(
        Request $request,
        Event $event,
        EventInvitationService $invitationService,
        EventSmsInvitationService $smsInvites,
    ): RedirectResponse {
        $this->authorize('sendEventSms', $event);

        $validated = $request->validate([
            'template' => ['required', 'string', 'max:'.EventInvitationService::SMS_TEMPLATE_MAX_LENGTH],
        ]);

        $template = $validated['template'];

        if (! $invitationService->smsTemplateHasRequiredPlaceholders($template)) {
            return back()
                ->withErrors(['template' => 'Template must include {link} and {guest_code}.'])
                ->withInput();
        }

        $event->update(['sms_template' => $template]);

        $credits = $smsInvites->creditsForTemplate($event, $template)['credits'];

        return back()->with('success', 'SMS template saved. About '.$credits.' '.str('credit')->plural($credits).' per guest.');
    }

    public function preview(
        Request $request,
        Event $event,
        Guest $guest,
        EventSmsInvitationService $smsInvites,
    ): JsonResponse {
        $this->authorize('sendEventSms', $event);
        abort_unless($guest->event_id === $event->id, 404);

        return response()->json($smsInvites->preview(
            $event,
            $guest,
            $request->input('template'),
        ));
    }

    public function send(
        Request $request,
        Event $event,
        Guest $guest,
        EventSmsInvitationService $smsInvites,
        SmsGateway $gateway,
    ): JsonResponse {
        $this->authorize('sendEventSms', $event);
        abort_unless($guest->event_id === $event->id, 404);

        $validated = $request->validate([
            'force' => ['sometimes', 'boolean'],
            'template' => ['nullable', 'string', 'max:'.EventInvitationService::SMS_TEMPLATE_MAX_LENGTH],
            'provider' => ['nullable', 'in:soscom,beem'],
        ]);

        $provider = $this->rememberProvider($gateway, $event, $validated['provider'] ?? null, $request);

        $result = $smsInvites->sendToGuest(
            $event,
            $guest,
            $validated['template'] ?? null,
            $request->boolean('force'),
            $request->user()?->id,
            $provider,
        );

        $status = $result['status'] === 'sent' ? 200 : ($result['status'] === 'skipped' ? 409 : 422);

        return response()->json(array_merge($result, $this->providerState($gateway, $event, $provider)), $status);
    }

    public function updateProvider(Request $request, Event $event, SmsGateway $gateway): JsonResponse
    {
        $this->authorize('sendEventSms', $event);

        $validated = $request->validate([
            'provider' => ['required', 'in:soscom,beem,default'],
        ]);

        $gateway->setEventProvider(
            $event->id,
            $validated['provider'] === 'default' ? null : $validated['provider'],
            $request->user()?->id,
        );

        return response()->json(array_merge(
            ['pinned' => $gateway->eventProvider($event->id) !== null],
            $this->providerState($gateway, $event, null),
        ));
    }

    public function sendBatch(
        Request $request,
        Event $event,
        EventSmsInvitationService $smsInvites,
        SmsGateway $gateway,
    ): JsonResponse {
        $this->authorize('sendEventSms', $event);

        $validated = $request->validate([
            'provider' => ['nullable', 'in:soscom,beem'],
            'scope' => ['nullable', 'in:pending,selected,failed'],
            'force' => ['sometimes', 'boolean'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:25'],
            'after_id' => ['sometimes', 'integer', 'min:0'],
            'guest_ids' => ['sometimes', 'array'],
            'guest_ids.*' => ['string'],
            'template' => ['nullable', 'string', 'max:'.EventInvitationService::SMS_TEMPLATE_MAX_LENGTH],
        ]);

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

        $provider = $this->rememberProvider($gateway, $event, $validated['provider'] ?? null, $request);

        $result = $smsInvites->sendBatch(
            $event,
            $guestIds,
            $scope,
            $request->boolean('force'),
            (int) ($validated['limit'] ?? EventSmsInvitationService::BATCH_SIZE),
            (int) ($validated['after_id'] ?? 0),
            $request->user()?->id,
            $validated['template'] ?? null,
            $provider,
        );

        return response()->json(array_merge($result, $this->providerState($gateway, $event, $provider)));
    }

    public function test(
        Request $request,
        Event $event,
        EventSmsInvitationService $smsInvites,
        SmsGateway $gateway,
    ): JsonResponse {
        $this->authorize('sendEventSms', $event);

        $validated = $request->validate([
            'provider' => ['nullable', 'in:soscom,beem'],
            'phone' => ['required', 'string', 'max:20'],
            'guest_id' => ['nullable', 'string'],
            'template' => ['nullable', 'string', 'max:'.EventInvitationService::SMS_TEMPLATE_MAX_LENGTH],
        ]);

        $guest = null;
        if (! empty($validated['guest_id'])) {
            $guest = $event->guests()->where('uuid', $validated['guest_id'])->first();
            abort_unless($guest !== null, 404);
        }

        $provider = $this->rememberProvider($gateway, $event, $validated['provider'] ?? null, $request);

        $result = $smsInvites->sendTest(
            $event,
            $validated['phone'],
            $guest,
            $validated['template'] ?? null,
            $request->user()?->id,
            $provider,
        );

        return response()->json(
            array_merge($result, $this->providerState($gateway, $event, $provider)),
            $result['ok'] ? 200 : 422,
        );
    }

    /**
     * Keep the service the admin chose for this event so it survives a page refresh.
     */
    protected function rememberProvider(SmsGateway $gateway, Event $event, ?string $provider, Request $request): ?string
    {
        if ($provider !== null) {
            $gateway->setEventProvider($event->id, $provider, $request->user()?->id);
        }

        return $provider;
    }

    /**
     * Service used for this event and its credits right now.
     *
     * @return array{provider: string, provider_label: string, balance: float|null}
     */
    protected function providerState(SmsGateway $gateway, Event $event, ?string $provider): array
    {
        $provider ??= $gateway->providerForEvent($event->id);

        return [
            'provider' => $provider,
            'provider_label' => $gateway->label($provider),
            'balance' => $gateway->balance($provider),
        ];
    }

    /**
     * @return list<array{id: string, label: string, sender: string, configured: bool, balance: float|null}>
     */
    protected function providerOptions(SmsGateway $gateway): array
    {
        return collect([SmsGateway::PROVIDER_SOSCOM, SmsGateway::PROVIDER_BEEM])
            ->map(fn (string $id) => [
                'id' => $id,
                'label' => $gateway->label($id),
                'sender' => $gateway->senderId($id),
                'configured' => $gateway->isProviderConfigured($id),
                'balance' => $gateway->balance($id),
            ])
            ->all();
    }
}
