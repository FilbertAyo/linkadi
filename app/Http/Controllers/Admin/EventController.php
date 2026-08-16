<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Event;
use App\Services\EventReportService;
use App\Services\EventStatusLifecycleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Event::class);

        $query = Event::with('creator')->forUser($request->user())->latest();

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
        $validated['user_id'] = $request->user()->id;
        $validated['status'] = EventStatus::Draft;

        if ($request->hasFile('poster')) {
            $validated['poster_path'] = $this->storePoster($request->file('poster'));
        }

        $validated['contact_phones'] = $this->parseContactPhones((string) $request->input('contact_phones', ''));
        $validated['settings'] = ['rsvp_enabled' => $request->boolean('rsvp_enabled', true)];
        unset($validated['poster']);

        $event = DB::transaction(function () use ($validated) {
            $event = Event::create($validated);

            if (! $event->story()->exists()) {
                $event->story()->create([]);
            }

            return $event;
        });

        AuditLog::log('event.created', $event, [], $event->toArray(), "Event {$event->title} created.");

        return redirect()->route('admin.events.show', $event)
            ->with('success', 'Event created successfully.');
    }

    public function show(Event $event, EventReportService $reportService, EventStatusLifecycleService $lifecycle)
    {
        $this->authorize('view', $event);

        $lifecycle->sync($event);
        $event->refresh();

        $stats = $reportService->getOverviewAnalytics($event);

        return view('admin.events.show', compact('event', 'stats'));
    }

    public function edit(Event $event)
    {
        $this->authorize('update', $event);

        return view('admin.events.edit', compact('event'));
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
        }

        $validated['contact_phones'] = $this->parseContactPhones((string) $request->input('contact_phones', ''));
        unset($validated['poster']);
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

        return redirect()->route('admin.events.show', $event)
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
        $type = EventType::tryFrom((string) $request->input('event_type'));
        $isCouple = $type?->requiresCouple() ?? false;
        $requiresPerson = $type?->requiresPerson() ?? false;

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
            'poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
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

    protected function parseContactPhones(string $input): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\n,;]+/', $input))));
    }
}
