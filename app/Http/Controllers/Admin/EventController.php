<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventStatus;
use App\Enums\InviteTheme;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventType;
use App\Services\EventInviteDetailsService;
use App\Services\EventReportService;
use App\Services\EventStatusLifecycleService;
use App\Services\GuestSharePosterService;
use App\Support\EventWorkspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class EventController extends Controller
{
    public function __construct(
        protected EventInviteDetailsService $inviteDetails,
        protected GuestSharePosterService $sharePosterService,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();

        if ($request->routeIs('admin.events.*')) {
            $this->authorize('viewAny', Event::class);

            $query = Event::with(['owner', 'creator', 'eventTypeSetting'])->forUser($user)->notSample()->latest();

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

            $events = $query->paginate(16)->withQueryString();
            $eventTypes = EventType::query()->ordered()->get();

            return view('admin.events.index', compact('events', 'eventTypes'));
        }

        return $this->clientEventList($request, 'owned');
    }

    public function managed(Request $request)
    {
        abort_unless($request->routeIs('dashboard.events.managed'), 404);

        return $this->clientEventList($request, 'managed');
    }

    public function create()
    {
        $this->authorize('create', Event::class);

        return view('admin.events.create', [
            'eventTypes' => EventType::query()->active()->ordered()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Event::class);

        $validated = $this->validateEvent($request);
        $validated = $this->normalizePeopleFields($validated);

        $validated['user_id'] = $request->user()->id;
        $validated['created_by'] = $request->user()->id;
        $validated['status'] = EventStatus::Draft;

        if ($request->hasFile('poster')) {
            $validated['poster_path'] = $this->storePoster($request->file('poster'));
        }

        if ($request->hasFile('invite_icon')) {
            $validated['invite_icon_path'] = $this->storeInviteIcon($request->file('invite_icon'));
        }

        $validated['settings'] = $this->eventSettings($request);
        $validated['show_on_website'] = $request->user()->isPlatformStaff() && $request->boolean('show_on_website');
        unset(
            $validated['poster'],
            $validated['invite_icon'],
            $validated['remove_invite_icon'],
            $validated['committee'],
            $validated['mcs'],
            $validated['dress_code_poster'],
            $validated['dress_code_description'],
            $validated['remove_dress_code_poster'],
            $validated['invite_theme'],
            $validated['message_title'],
            $validated['poster_guest_name_enabled'],
            $validated['poster_guest_name_x'],
            $validated['poster_guest_name_y'],
            $validated['poster_guest_name_size'],
            $validated['poster_guest_name_color'],
        );

        $event = DB::transaction(function () use ($validated, $request) {
            $event = Event::create($validated);

            if (! $event->story()->exists()) {
                $event->story()->create([]);
            }

            $this->inviteDetails->syncFromRequest($event, $request);

            return $event;
        });

        AuditLog::log('event.created', $event, [], $event->toArray(), "Event {$event->title} created.");

        if ($request->user()->isPlatformStaff()) {
            return EventWorkspace::redirect('staff.index', $event)
                ->with('success', 'Event created. Now assign the event owner below (choose "Event Owner" as the permission).');
        }

        return EventWorkspace::redirect('show', $event)
            ->with('success', 'Event created successfully.');
    }

    public function show(Event $event, EventReportService $reportService, EventStatusLifecycleService $lifecycle)
    {
        $this->authorize('view', $event);

        $lifecycle->sync($event);
        $event->refresh();
        $event->loadMissing(['owner', 'committeeMembers', 'mcs']);

        $stats = $reportService->getOverviewAnalytics($event);

        return view('admin.events.show', compact('event', 'stats'));
    }

    public function edit(Event $event)
    {
        $this->authorize('update', $event);

        $event->loadMissing(['owner', 'eventTypeSetting', 'committeeMembers', 'mcs']);

        return view('admin.events.edit', [
            'event' => $event,
            'eventTypes' => $this->eventTypesForForm($event),
        ]);
    }

    public function update(Request $request, Event $event)
    {
        $this->authorize('update', $event);

        $old = $event->toArray();
        $validated = $this->validateEvent($request, $event);
        $validated = $this->normalizePeopleFields($validated);

        if ($request->hasFile('poster')) {
            if ($event->poster_path) {
                Storage::disk('public')->delete($event->poster_path);
            }
            $validated['poster_path'] = $this->storePoster($request->file('poster'));
            $this->sharePosterService->deleteForEvent($event);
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

        unset(
            $validated['poster'],
            $validated['invite_icon'],
            $validated['remove_invite_icon'],
            $validated['committee'],
            $validated['mcs'],
            $validated['dress_code_poster'],
            $validated['dress_code_description'],
            $validated['remove_dress_code_poster'],
            $validated['invite_theme'],
            $validated['message_title'],
            $validated['poster_guest_name_enabled'],
            $validated['poster_guest_name_x'],
            $validated['poster_guest_name_y'],
            $validated['poster_guest_name_size'],
            $validated['poster_guest_name_color'],
        );
        $beforeNameToken = $event->posterGuestNameToken();
        $validated['settings'] = $this->eventSettings($request, $event->settings ?? []);
        $event->settings = $validated['settings'];
        $namePlacementChanged = $beforeNameToken !== $event->posterGuestNameToken();

        if ($request->user()->isPlatformStaff()) {
            $validated['show_on_website'] = $request->boolean('show_on_website');
        } else {
            unset($validated['show_on_website']);
        }

        if ($request->filled('status')) {
            $validated['status'] = $request->status;
            if ($request->status === EventStatus::Published->value && ! $event->published_at) {
                $validated['published_at'] = now();
            }
        }

        $event->update($validated);

        if ($namePlacementChanged) {
            $this->sharePosterService->deleteForEvent($event);
        }

        $this->inviteDetails->syncFromRequest($event->fresh(), $request);
        $event->clearStatsCache();

        AuditLog::log('event.updated', $event, $old, $event->fresh()->toArray(), "Event {$event->title} updated.");

        return EventWorkspace::redirect('show', $event)
            ->with('success', 'Event updated successfully.');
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
        $type = $this->resolveEventType((string) $request->input('event_type'));
        $isCouple = $type?->requires_couple ?? false;
        $requiresPerson = $type?->requires_person ?? false;

        $allowedTypeSlugs = EventType::query()->active()->pluck('slug')->all();
        if ($event?->event_type) {
            $allowedTypeSlugs[] = $event->event_type->value;
        }

        $validated = $request->validate([
            'event_type' => ['required', 'string', Rule::in(array_values(array_unique($allowedTypeSlugs)))],
            'bride_name' => [$isCouple ? 'required' : 'nullable', 'string', 'max:255'],
            'groom_name' => [$isCouple ? 'required' : 'nullable', 'string', 'max:255'],
            'person_name' => [$requiresPerson ? 'required' : 'nullable', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'family_name' => ['nullable', 'string', 'max:255'],
            'message_title' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'host_note' => ['nullable', 'string', 'max:1000'],
            'event_date' => ['required', 'date'],
            'venue' => ['required', 'string', 'max:255'],
            'location_map_url' => ['nullable', 'url', 'max:500'],
            'contribution_deadline' => ['nullable', 'date'],
            'poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
            'invite_icon' => ['nullable', 'file', 'extensions:svg,png,jpg,jpeg,webp', 'max:2048'],
            'remove_invite_icon' => ['nullable', 'boolean'],
            'committee' => ['nullable', 'array', 'max:30'],
            'committee.*.id' => ['nullable', 'integer'],
            'committee.*.name' => ['nullable', 'string', 'max:255'],
            'committee.*.phone' => ['nullable', 'string', 'max:40'],
            'committee.*.is_head' => ['nullable'],
            'mcs' => ['nullable', 'array', 'max:12'],
            'mcs.*.id' => ['nullable', 'integer'],
            'mcs.*.name' => ['nullable', 'string', 'max:255'],
            'mcs.*.tag' => ['nullable', 'string', 'max:60'],
            'mcs.*.description' => ['nullable', 'string', 'max:1000'],
            'mcs.*.instagram' => ['nullable', 'string', 'max:255'],
            'mcs.*.facebook' => ['nullable', 'string', 'max:255'],
            'mcs.*.whatsapp' => ['nullable', 'string', 'max:40'],
            'mcs.*.photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'mcs.*.remove_photo' => ['nullable'],
            'dress_code_description' => ['nullable', 'string', 'max:2000'],
            'dress_code_poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_dress_code_poster' => ['nullable', 'boolean'],
            'show_on_website' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::enum(EventStatus::class)],
            'invite_theme' => ['nullable', Rule::enum(InviteTheme::class)],
            'poster_guest_name_enabled' => ['nullable', 'boolean'],
            'poster_guest_name_x' => ['nullable', 'numeric', 'between:0,100'],
            'poster_guest_name_y' => ['nullable', 'numeric', 'between:0,100'],
            'poster_guest_name_size' => ['nullable', 'numeric', 'between:2,14'],
            'poster_guest_name_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $validated['family_name'] = trim((string) ($validated['family_name'] ?? '')) ?: null;

        return $validated;
    }

    /**
     * Clear unused person fields based on event type so data stays consistent.
     */
    protected function normalizePeopleFields(array $validated): array
    {
        $type = $this->resolveEventType((string) ($validated['event_type'] ?? ''));

        if ($type?->requires_couple) {
            $validated['person_name'] = null;
        } else {
            $validated['bride_name'] = null;
            $validated['groom_name'] = null;
        }

        if (! $type?->requires_person) {
            $validated['person_name'] = filled($validated['person_name'] ?? null)
                ? $validated['person_name']
                : null;
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $existing
     * @return array<string, mixed>
     */
    protected function eventSettings(Request $request, array $existing = []): array
    {
        $theme = InviteTheme::tryFrom((string) $request->input('invite_theme'))
            ?? InviteTheme::default();

        return array_merge($existing, [
            'rsvp_enabled' => $request->boolean('rsvp_enabled', true),
            'invite_theme' => $theme->value,
            'message_title' => trim((string) $request->input('message_title')) ?: null,
            'poster_guest_name' => $this->posterGuestNameFromRequest($request),
        ]);
    }

    /**
     * @return array{enabled: bool, x: float, y: float, size: float, color: string}
     */
    protected function posterGuestNameFromRequest(Request $request): array
    {
        $color = strtoupper((string) $request->input('poster_guest_name_color', '#5C4033'));
        if (! preg_match('/^#[0-9A-F]{6}$/', $color)) {
            $color = '#5C4033';
        }

        return [
            'enabled' => $request->boolean('poster_guest_name_enabled'),
            'x' => round(min(100, max(0, (float) $request->input('poster_guest_name_x', 50))), 2),
            'y' => round(min(100, max(0, (float) $request->input('poster_guest_name_y', 50))), 2),
            'size' => round(min(14, max(2, (float) $request->input('poster_guest_name_size', 5))), 2),
            'color' => $color,
        ];
    }

    protected function storePoster($file): string
    {
        return $file->store('event-posters', 'public');
    }

    protected function storeInviteIcon($file): string
    {
        return $file->store('event-invite-icons', 'public');
    }

    protected function resolveEventType(string $slug): ?EventType
    {
        return EventType::query()->where('slug', $slug)->first();
    }

    protected function eventTypesForForm(Event $event)
    {
        $types = EventType::query()->active()->ordered()->get();
        $currentSlug = $event->event_type?->value;

        if ($currentSlug && ! $types->contains(fn (EventType $type) => $type->slug === $currentSlug)) {
            $current = EventType::query()->where('slug', $currentSlug)->first();
            if ($current) {
                $types = $types->prepend($current)->unique('id')->values();
            }
        }

        return $types;
    }

    /**
     * @param  'owned'|'managed'  $list
     */
    private function clientEventList(Request $request, string $list)
    {
        $user = $request->user();
        $query = Event::with([
            'owner',
            'eventTypeSetting',
            'staff' => fn ($q) => $q->where('user_id', $user->id),
        ])->notSample();

        if ($list === 'managed') {
            $events = $query->managedBy($user)->latest()->paginate(15)->withQueryString();

            return view('client.events.index', [
                'events' => $events,
                'heading' => 'Invited to manage',
                'description' => 'Events an owner has shared with you to help manage.',
                'emptyMessage' => 'You have not been invited to manage any events.',
                'emptyHint' => 'When an owner shares an event with you, it will appear here.',
                'showRole' => true,
            ]);
        }

        $events = $query->ownedBy($user)->latest()->paginate(15)->withQueryString();

        return view('client.events.index', [
            'events' => $events,
            'heading' => 'My Events',
            'description' => 'Events you own.',
            'emptyMessage' => 'You do not have any events yet.',
            'emptyHint' => 'When Linkadi sets up an event for you, it will appear here.',
            'showRole' => false,
        ]);
    }
}
