<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VipCategory;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Guest;
use App\Services\EventGuestDeletionService;
use App\Services\GuestQrCodeService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EventGuestController extends Controller
{
    public function index(Request $request, Event $event)
    {
        $this->authorize('manageGuests', $event);

        $query = $event->guests()->with(['contribution', 'rsvp', 'checkIn', 'qrCode', 'latestInvitation']);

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
            match ($request->checked_in) {
                'yes' => $query->whereHas('checkIn', fn ($q) => $q
                    ->whereColumn('check_ins.arrived_count', '>=', 'guests.party_size')),
                'partial' => $query->whereHas('checkIn', fn ($q) => $q
                    ->where('check_ins.arrived_count', '>', 0)
                    ->whereColumn('check_ins.arrived_count', '<', 'guests.party_size')),
                'no' => $query->whereDoesntHave('checkIn'),
                default => null,
            };
        }

        if ($request->filled('invite')) {
            $inviteChannels = ['whatsapp', 'sms'];
            if ($request->invite === 'sent') {
                $query->whereHas('invitations', fn ($q) => $q->whereIn('channel', $inviteChannels));
            } elseif ($request->invite === 'not_sent') {
                $query->whereDoesntHave('invitations', fn ($q) => $q->whereIn('channel', $inviteChannels));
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

    public function store(Request $request, Event $event, GuestQrCodeService $qrCodeService)
    {
        $this->authorize('manageGuests', $event);

        $validated = $this->guestAttributes($this->validateGuest($request, $event));

        $guest = $event->guests()->create($validated);

        if ($request->filled('amount')) {
            $guest->contribution()->create([
                'event_id' => $event->id,
                'amount' => $request->amount,
                'payment_date' => $request->payment_date,
                'category' => $validated['guest_category'],
            ]);
        }

        $qrCodeService->generateForGuest($guest);

        AuditLog::log('event.guest.created', $guest, [], $guest->toArray(), "Guest {$guest->full_name} added.");

        return \App\Support\EventWorkspace::redirect('guests.index', $event)
            ->with('success', 'Guest added successfully with QR invitation.');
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
        $validated = $this->guestAttributes($this->validateGuest($request, $event, $guest));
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

        return \App\Support\EventWorkspace::redirect('guests.index', $event)
            ->with('success', 'Guest updated successfully.');
    }

    public function destroy(Event $event, Guest $guest, EventGuestDeletionService $deletionService)
    {
        $this->authorize('manageGuests', $event);
        abort_unless($guest->event_id === $event->id, 404);

        $deletionService->deleteGuests($event, [$guest->id], auth()->user());

        return \App\Support\EventWorkspace::redirect('guests.index', $event)
            ->with('success', 'Guest deleted successfully.');
    }

    public function bulkDestroy(Request $request, Event $event, EventGuestDeletionService $deletionService)
    {
        $this->authorize('manageGuests', $event);

        $validated = $request->validate([
            'guest_ids' => ['required', 'array', 'min:1'],
            'guest_ids.*' => ['required', 'integer'],
        ]);

        $guestIds = Guest::where('event_id', $event->id)
            ->whereIn('id', $validated['guest_ids'])
            ->pluck('id')
            ->all();

        if (empty($guestIds)) {
            return back()->with('error', 'No valid guests selected.');
        }

        $count = $deletionService->deleteGuests($event, $guestIds, $request->user());

        return \App\Support\EventWorkspace::redirect('guests.index', $event)
            ->with('success', "{$count} guest(s) deleted successfully.");
    }

    protected function validateGuest(Request $request, Event $event, ?Guest $except = null): array
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'guest_category' => ['nullable', 'string', 'max:100'],
            'vip_category' => ['nullable', Rule::enum(VipCategory::class)],
            'party_size' => [
                'nullable',
                'integer',
                'min:1',
                'max:50',
                Rule::requiredIf(fn () => $request->input('vip_category') === VipCategory::Family->value),
            ],
            'event_table_id' => [
                'nullable',
                Rule::exists('event_tables', 'id')->where('event_id', $event->id),
            ],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'payment_date' => ['nullable', 'date'],
        ]);

        $phone = trim((string) ($validated['phone'] ?? ''));
        $validated['phone'] = $phone !== '' ? $phone : null;

        if ($validated['phone'] !== null) {
            $duplicate = Guest::findPhoneDuplicate($event->id, $validated['phone'], $except?->id);

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'phone' => 'This phone number is already used by '.$duplicate->full_name.'.',
                ]);
            }
        }

        return $validated;
    }

    /**
     * A family card is not Single or Double. The expected headcount is stored on the card.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    protected function guestAttributes(array $validated): array
    {
        $vip = $validated['vip_category'] ?? null;
        $isFamily = $vip === VipCategory::Family || $vip === VipCategory::Family->value;

        if ($isFamily) {
            $validated['guest_category'] = null;
            $validated['party_size'] = max(1, min(50, (int) ($validated['party_size'] ?? 1)));
        } else {
            unset($validated['party_size']);
        }

        return $validated;
    }
}
