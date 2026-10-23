<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Guest;
use App\Models\SmsLog;
use App\Services\BeemSmsService;
use App\Services\EventInvitationService;
use App\Services\EventSmsInvitationService;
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
        BeemSmsService $beem,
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
            'remaining_credits' => $beem->getSmsBalance(),
            'pending' => $event->guests()
                ->whereNotNull('phone')
                ->where('phone', '!=', '')
                ->whereDoesntHave('invitations', fn ($q) => $q->where('channel', 'sms'))
                ->count(),
        ];

        return view('admin.events.sms.index', [
            'event' => $event,
            'guests' => $guests,
            'template' => $template,
            'stats' => $stats,
            'configured' => $beem->isConfigured(),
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
    ): JsonResponse {
        $this->authorize('sendEventSms', $event);
        abort_unless($guest->event_id === $event->id, 404);

        $validated = $request->validate([
            'force' => ['sometimes', 'boolean'],
            'template' => ['nullable', 'string', 'max:'.EventInvitationService::SMS_TEMPLATE_MAX_LENGTH],
        ]);

        $result = $smsInvites->sendToGuest(
            $event,
            $guest,
            $validated['template'] ?? null,
            $request->boolean('force'),
            $request->user()?->id,
        );

        $status = $result['status'] === 'sent' ? 200 : ($result['status'] === 'skipped' ? 409 : 422);

        return response()->json($result, $status);
    }

    public function sendBatch(Request $request, Event $event, EventSmsInvitationService $smsInvites): JsonResponse
    {
        $this->authorize('sendEventSms', $event);

        $validated = $request->validate([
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

        $result = $smsInvites->sendBatch(
            $event,
            $guestIds,
            $scope,
            $request->boolean('force'),
            (int) ($validated['limit'] ?? EventSmsInvitationService::BATCH_SIZE),
            (int) ($validated['after_id'] ?? 0),
            $request->user()?->id,
            $validated['template'] ?? null,
        );

        return response()->json($result);
    }

    public function test(Request $request, Event $event, EventSmsInvitationService $smsInvites): JsonResponse
    {
        $this->authorize('sendEventSms', $event);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'guest_id' => ['nullable', 'string'],
            'template' => ['nullable', 'string', 'max:'.EventInvitationService::SMS_TEMPLATE_MAX_LENGTH],
        ]);

        $guest = null;
        if (! empty($validated['guest_id'])) {
            $guest = $event->guests()->where('uuid', $validated['guest_id'])->first();
            abort_unless($guest !== null, 404);
        }

        $result = $smsInvites->sendTest(
            $event,
            $validated['phone'],
            $guest,
            $validated['template'] ?? null,
            $request->user()?->id,
        );

        return response()->json($result, $result['ok'] ? 200 : 422);
    }
}
