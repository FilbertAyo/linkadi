<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RsvpStatus;
use App\Models\CheckIn;
use App\Models\Contribution;
use App\Models\Event;
use App\Models\EventExpense;
use App\Models\Guest;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Display the user dashboard.
     */
    public function index()
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            abort(403);
        }

        if ($user->isPlatformStaff()) {
            return redirect()->route('admin.dashboard');
        }

        $profiles = $user->profiles()->get();

        $expiringProfiles = $profiles
            ->filter(function ($profile) {
                return $profile->status === 'published'
                    && $profile->expires_at
                    && $profile->expires_at->isFuture()
                    && $profile->expires_at->lte(now()->addDays(30));
            })
            ->sortBy('expires_at')
            ->values();

        $pendingOrders = $user->orders()
            ->where('payment_status', 'pending')
            ->latest()
            ->take(5)
            ->get();

        $userEvents = Event::forUser($user)
            ->notSample()
            ->current()
            ->with(['eventTypeSetting', 'staff'])
            ->orderBy('event_date')
            ->take(6)
            ->get();

        $staffPayments = EventExpense::with('event')
            ->where('staff_id', $user->id)
            ->orderByDesc('expense_date')
            ->get();
        $totalStaffEarnings = (float) $staffPayments->sum('amount');

        $stats = $this->accountStats($user, $profiles);

        return view('dashboard', compact(
            'expiringProfiles',
            'pendingOrders',
            'userEvents',
            'staffPayments',
            'totalStaffEarnings',
            'profiles',
            'stats',
        ));
    }

    /**
     * Simple account totals for the dashboard analytics cards.
     *
     * @param  Collection<int, Profile>  $profiles
     */
    private function accountStats(User $user, Collection $profiles): array
    {
        $eventsQuery = Event::forUser($user)->notSample();
        $eventIds = (clone $eventsQuery)->pluck('id');

        $guestsCount = 0;
        $rsvpAttending = 0;
        $arrivedCount = 0;
        $contributionsTotal = 0.0;

        if ($eventIds->isNotEmpty()) {
            $guestsCount = Guest::query()->whereIn('event_id', $eventIds)->count();
            $rsvpAttending = Guest::query()
                ->whereIn('event_id', $eventIds)
                ->whereHas('rsvp', fn ($q) => $q->where('status', RsvpStatus::Attending))
                ->count();
            $arrivedCount = (int) CheckIn::query()->whereIn('event_id', $eventIds)->sum('arrived_count');
            $contributionsTotal = (float) Contribution::query()
                ->whereIn('event_id', $eventIds)
                ->whereHas('guest')
                ->sum('amount');
        }

        return [
            'events' => $eventIds->count(),
            'upcoming_events' => (clone $eventsQuery)
                ->where('event_date', '>=', now())
                ->whereIn('status', [EventStatus::Published, EventStatus::Active])
                ->count(),
            'guests' => $guestsCount,
            'rsvp_attending' => $rsvpAttending,
            'arrived' => $arrivedCount,
            'contributions' => $contributionsTotal,
            'profiles' => $profiles->count(),
            'published_profiles' => $profiles->where('status', 'published')->count(),
        ];
    }
}
