<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VipCategory;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Guest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventGuestController extends Controller
{
    public function index(Request $request, Event $event)
    {
        $this->authorize('manageGuests', $event);

        $query = $event->guests()->with(['contribution', 'rsvp', 'checkIn', 'qrCode']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('guest_code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('guest_category', $request->category);
        }

        if ($request->filled('rsvp')) {
            $query->whereHas('rsvp', fn ($q) => $q->where('status', $request->rsvp));
        }

        if ($request->filled('checked_in')) {
            if ($request->checked_in === 'yes') {
                $query->whereHas('checkIn');
            } else {
                $query->whereDoesntHave('checkIn');
            }
        }

        $guests = $query->latest()->paginate(20)->withQueryString();

        return view('admin.events.guests.index', compact('event', 'guests'));
    }

    public function create(Event $event)
    {
        $this->authorize('manageGuests', $event);

        $tables = $event->tables()->get();
        $vipCategories = VipCategory::cases();

        return view('admin.events.guests.create', compact('event', 'tables', 'vipCategories'));
    }

    public function store(Request $request, Event $event)
    {
        $this->authorize('manageGuests', $event);

        $validated = $this->validateGuest($request);

        $guest = $event->guests()->create($validated);

        if ($request->filled('amount')) {
            $guest->contribution()->create([
                'event_id' => $event->id,
                'amount' => $request->amount,
                'payment_date' => $request->payment_date,
                'category' => $validated['guest_category'],
            ]);
        }

        AuditLog::log('event.guest.created', $guest, [], $guest->toArray(), "Guest {$guest->full_name} added.");

        return redirect()->route('admin.events.guests.index', $event)
            ->with('success', 'Guest added successfully.');
    }

    public function edit(Event $event, Guest $guest)
    {
        $this->authorize('manageGuests', $event);
        abort_unless($guest->event_id === $event->id, 404);

        $tables = $event->tables()->get();
        $vipCategories = VipCategory::cases();
        $guest->load('contribution');

        return view('admin.events.guests.edit', compact('event', 'guest', 'tables', 'vipCategories'));
    }

    public function update(Request $request, Event $event, Guest $guest)
    {
        $this->authorize('manageGuests', $event);
        abort_unless($guest->event_id === $event->id, 404);

        $old = $guest->toArray();
        $validated = $this->validateGuest($request);
        $guest->update($validated);

        if ($request->has('amount')) {
            $guest->contribution()->updateOrCreate(
                ['guest_id' => $guest->id],
                [
                    'event_id' => $event->id,
                    'amount' => $request->amount ?? 0,
                    'payment_date' => $request->payment_date,
                    'category' => $validated['guest_category'],
                ]
            );
        }

        AuditLog::log('event.guest.updated', $guest, $old, $guest->fresh()->toArray(), "Guest {$guest->full_name} updated.");

        return redirect()->route('admin.events.guests.index', $event)
            ->with('success', 'Guest updated successfully.');
    }

    public function destroy(Event $event, Guest $guest)
    {
        $this->authorize('manageGuests', $event);
        abort_unless($guest->event_id === $event->id, 404);

        AuditLog::log('event.guest.deleted', $guest, $guest->toArray(), [], "Guest {$guest->full_name} deleted.");
        $guest->delete();

        return redirect()->route('admin.events.guests.index', $event)
            ->with('success', 'Guest deleted successfully.');
    }

    protected function validateGuest(Request $request): array
    {
        return $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'guest_category' => ['nullable', 'string', 'max:100'],
            'vip_category' => ['nullable', Rule::enum(VipCategory::class)],
            'notes' => ['nullable', 'string'],
            'event_table_id' => ['nullable', 'exists:event_tables,id'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'payment_date' => ['nullable', 'date'],
        ]);
    }
}
