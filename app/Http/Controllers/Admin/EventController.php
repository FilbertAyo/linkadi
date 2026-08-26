<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Http\Controllers\Controller;
use App\Mail\EventOwnerInviteMail;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\User;
use App\Services\EventAccessService;
use App\Services\EventReportService;
use App\Services\EventStatusLifecycleService;
use App\Support\EventWorkspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class EventController extends Controller
{
    public function __construct(protected EventAccessService $eventAccess) {}

    public function index(Request $request)
    {
        $user = $request->user();

        if ($request->routeIs('admin.events.*')) {
            $this->authorize('viewAny', Event::class);

            $query = Event::with(['owner', 'creator'])->forUser($user)->latest();

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('bride_name', 'like', "%{$search}%")
                        ->orWhere('groom_name', 'like', "%{$search}%")
                        ->orWhere('person_name', 'like', "%{$search}%");
                });
            }

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            if ($request->filled('event_type')) {
                $query->where('event_type', $request->event_type);
            }

            $events = $query->paginate(15)->withQueryString();

            return view('admin.events.index', compact('events'));
        }

        $events = Event::with(['owner', 'staff' => fn ($q) => $q->where('user_id', $user->id)])
            ->forUser($user)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('client.events.index', compact('events'));
    }

    public function create()
    {
        $this->authorize('create', Event::class);

        return view('admin.events.create');
    }

    public function store(Request $request)
    {
        $this->authorize('create', Event::class);

        $validated = $this->validateEvent($request);
        $validated = $this->normalizePeopleFields($validated);

        [$owner, $password, $created] = $this->eventAccess->findOrCreateClient(
            $validated['owner_name'],
            $validated['owner_email'],
            'owner_email',
        );

        $validated['user_id'] = $owner->id;
        $validated['created_by'] = $request->user()->id;
        $validated['status'] = EventStatus::Draft;
        unset($validated['owner_name'], $validated['owner_email']);

        if ($request->hasFile('poster')) {
            $validated['poster_path'] = $this->storePoster($request->file('poster'));
        }

        if ($request->hasFile('invite_icon')) {
            $validated['invite_icon_path'] = $this->storeInviteIcon($request->file('invite_icon'));
        }

        $validated['contact_phones'] = $this->parseContactPhones((string) $request->input('contact_phones', ''));
        $validated['settings'] = ['rsvp_enabled' => $request->boolean('rsvp_enabled', true)];
        unset($validated['poster'], $validated['invite_icon'], $validated['remove_invite_icon']);

        $event = DB::transaction(function () use ($validated) {
            $event = Event::create($validated);

            if (! $event->story()->exists()) {
                $event->story()->create([]);
            }

            return $event;
        });

        AuditLog::log('event.created', $event, [], $event->toArray(), "Event {$event->title} created.");

        $emailResult = $this->sendOwnerInvite($owner, $event, $password);

        $response = EventWorkspace::redirect('show', $event)
            ->with('success', $this->ownerInviteSuccessMessage($owner, $created, $emailResult));

        if ($password !== null) {
            $response = $response->with('invite_credentials', [
                'email' => $owner->email,
                'password' => $password,
                'note' => $emailResult['sent']
                    ? 'The email was sent, but a copy of the temporary password is shown here in case it does not arrive.'
                    : 'Share these credentials manually — the invite email could not be delivered.',
            ]);
        }

        if (! $emailResult['sent']) {
            $response = $response->with('warning', "Could not send email to {$owner->email}".($emailResult['error'] ? " ({$emailResult['error']})" : '').'.');
        }

        return $response;
    }

    public function show(Event $event, EventReportService $reportService, EventStatusLifecycleService $lifecycle)
    {
        $this->authorize('view', $event);

        $lifecycle->sync($event);
        $event->refresh();
        $event->loadMissing('owner');

        $stats = $reportService->getOverviewAnalytics($event);

        return view('admin.events.show', compact('event', 'stats'));
    }

    public function edit(Event $event)
    {
        $this->authorize('update', $event);

        $event->loadMissing('owner');

        return view('admin.events.edit', compact('event'));
    }

    public function update(Request $request, Event $event)
    {
        $this->authorize('update', $event);

        $old = $event->toArray();
        $validated = $this->validateEvent($request, $event);
        $validated = $this->normalizePeopleFields($validated);

        $ownerInvite = null;

        if ($request->user()->isPlatformStaff()) {
            $currentOwner = $event->owner;
            $sameOwner = $currentOwner && strcasecmp((string) $currentOwner->email, (string) $validated['owner_email']) === 0;

            if (! $sameOwner) {
                [$owner, $password, $created] = $this->eventAccess->findOrCreateClient(
                    $validated['owner_name'],
                    $validated['owner_email'],
                    'owner_email',
                );

                $validated['user_id'] = $owner->id;
                $ownerInvite = [$owner, $password, $created];
            }
        }

        unset($validated['owner_name'], $validated['owner_email']);

        if ($request->hasFile('poster')) {
            if ($event->poster_path) {
                Storage::disk('public')->delete($event->poster_path);
            }
            $validated['poster_path'] = $this->storePoster($request->file('poster'));
        }

        if ($request->hasFile('invite_icon')) {
            if ($event->invite_icon_path) {
                Storage::disk('public')->delete($event->invite_icon_path);
            }
            $validated['invite_icon_path'] = $this->storeInviteIcon($request->file('invite_icon'));
        } elseif ($request->boolean('remove_invite_icon') && $event->invite_icon_path) {
            Storage::disk('public')->delete($event->invite_icon_path);
            $validated['invite_icon_path'] = null;
        }

        $validated['contact_phones'] = $this->parseContactPhones((string) $request->input('contact_phones', ''));
        unset($validated['poster'], $validated['invite_icon'], $validated['remove_invite_icon']);
        $validated['settings'] = array_merge($event->settings ?? [], [
            'rsvp_enabled' => $request->boolean('rsvp_enabled', true),
        ]);

        if ($request->filled('status')) {
            $validated['status'] = $request->status;
            if ($request->status === EventStatus::Published->value && ! $event->published_at) {
                $validated['published_at'] = now();
            }
        }

        $event->update($validated);
        $event->clearStatsCache();

        AuditLog::log('event.updated', $event, $old, $event->fresh()->toArray(), "Event {$event->title} updated.");

        $response = EventWorkspace::redirect('show', $event)
            ->with('success', 'Event updated successfully.');

        if ($ownerInvite) {
            [$owner, $password, $created] = $ownerInvite;
            $emailResult = $this->sendOwnerInvite($owner, $event->fresh(), $password);
            $response = $response->with('success', $this->ownerInviteSuccessMessage($owner, $created, $emailResult, assigned: true));

            if ($password !== null) {
                $response = $response->with('invite_credentials', [
                    'email' => $owner->email,
                    'password' => $password,
                    'note' => $emailResult['sent']
                        ? 'The email was sent, but a copy of the temporary password is shown here in case it does not arrive.'
                        : 'Share these credentials manually — the invite email could not be delivered.',
                ]);
            }
        }

        return $response;
    }

    public function destroy(Event $event)
    {
        $this->authorize('delete', $event);

        AuditLog::log('event.deleted', $event, $event->toArray(), [], "Event {$event->title} deleted.");
        $event->delete();

        return redirect()->route('admin.events.index')
            ->with('success', 'Event deleted successfully.');
    }

    protected function validateEvent(Request $request, ?Event $event = null): array
    {
        $type = EventType::tryFrom((string) $request->input('event_type'));
        $isCouple = $type?->requiresCouple() ?? false;
        $requiresPerson = $type?->requiresPerson() ?? false;
        $requiresOwner = $event === null || $request->user()?->isPlatformStaff();

        return $request->validate([
            'event_type' => ['required', Rule::enum(EventType::class)],
            'bride_name' => [$isCouple ? 'required' : 'nullable', 'string', 'max:255'],
            'groom_name' => [$isCouple ? 'required' : 'nullable', 'string', 'max:255'],
            'person_name' => [$requiresPerson ? 'required' : 'nullable', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'event_date' => ['required', 'date'],
            'venue' => ['required', 'string', 'max:255'],
            'location_map_url' => ['nullable', 'url', 'max:500'],
            'contribution_deadline' => ['nullable', 'date'],
            'organizer_name' => ['nullable', 'string', 'max:255'],
            'owner_name' => [$requiresOwner ? 'required' : 'nullable', 'string', 'max:255'],
            'owner_email' => [$requiresOwner ? 'required' : 'nullable', 'email', 'max:255'],
            'poster' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,mp4,webm,mov', 'max:20480'],
            'invite_icon' => ['nullable', 'file', 'extensions:svg', 'max:512'],
            'remove_invite_icon' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::enum(EventStatus::class)],
        ]);
    }

    /**
     * Clear unused person fields based on event type so data stays consistent.
     */
    protected function normalizePeopleFields(array $validated): array
    {
        $type = EventType::tryFrom((string) ($validated['event_type'] ?? ''));

        if ($type?->requiresCouple()) {
            $validated['person_name'] = null;
        } else {
            $validated['bride_name'] = null;
            $validated['groom_name'] = null;
        }

        if (! $type?->requiresPerson()) {
            $validated['person_name'] = filled($validated['person_name'] ?? null)
                ? $validated['person_name']
                : null;
        }

        return $validated;
    }

    protected function storePoster($file): string
    {
        return $file->store('event-posters', 'public');
    }

    protected function storeInviteIcon($file): string
    {
        return $file->store('event-invite-icons', 'public');
    }

    protected function parseContactPhones(string $input): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\n,;]+/', $input))));
    }

    /**
     * @return array{sent: bool, error: ?string}
     */
    protected function sendOwnerInvite(User $user, Event $event, ?string $password): array
    {
        try {
            Mail::mailer('info')
                ->to($user->email)
                ->send(new EventOwnerInviteMail($user, $event, $password));

            return ['sent' => true, 'error' => null];
        } catch (\Throwable $exception) {
            Log::error('Failed to send event owner invite email', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'event_id' => $event->id,
                'error' => $exception->getMessage(),
            ]);

            return ['sent' => false, 'error' => $exception->getMessage()];
        }
    }

    /**
     * @param  array{sent: bool, error: ?string}  $emailResult
     */
    protected function ownerInviteSuccessMessage(User $owner, bool $created, array $emailResult, bool $assigned = false): string
    {
        $action = $assigned ? 'Owner assigned' : 'Event created';

        if ($created) {
            return $emailResult['sent']
                ? "{$action} — invite email sent to {$owner->email}."
                : "{$action}. Owner account created for {$owner->email}.";
        }

        return $emailResult['sent']
            ? "{$action}. Notification email sent to {$owner->email}."
            : "{$action}. Owner is {$owner->email}.";
    }
}
