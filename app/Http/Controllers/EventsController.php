<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Guest;
use App\Models\SampleInvitation;
use App\Models\TestCardRequest;
use App\Support\LandingCache;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class EventsController extends Controller
{
    /**
     * Display the event services marketing page (public homepage).
     */
    public function index()
    {
        return view('events', [
            'sampleDemo' => $this->remember(LandingCache::SAMPLE_DEMO, fn () => $this->sampleDemo()),
            'showcaseEvents' => $this->remember(LandingCache::SHOWCASE_EVENTS, fn () => $this->showcaseEvents()),
            'stats' => $this->remember(LandingCache::STATS, fn () => $this->landingStats()),
        ]);
    }

    /**
     * Hero phone demo content, using the live sample wedding when it exists.
     *
     * @return array{names: string, type: string, honoreeLabel: string, date: string, time: string, venue: string, guest: string, category: string, guestCode: ?string, icon: string, poster: ?string, qr: ?string, description: string, sms: string, url: ?string}
     */
    protected function sampleDemo(): array
    {
        $fallback = [
            'names' => 'Mr. LINKADI & Mrs. LINKADI',
            'type' => 'Wedding',
            'honoreeLabel' => 'Couple',
            'date' => 'Sat, Jun 20, 2027',
            'time' => '4:00 PM',
            'venue' => 'Hyatt Regency, Dar es Salaam',
            'guest' => 'Honoured Guest',
            'category' => 'Double',
            'guestCode' => null,
            'icon' => asset('images/events/wedding.svg'),
            'poster' => null,
            'qr' => null,
            'description' => 'Join us for the ceremony and reception as we begin this new chapter together.',
            'sms' => 'Habari Amina, hii ni mfano wa invitation ya Linkadi.',
            'url' => null,
        ];

        if (! Schema::hasTable('sample_invitations')) {
            return $fallback;
        }

        $sample = SampleInvitation::query()
            ->active()
            ->where('slug', SampleInvitation::SLUG_WEDDING)
            ->with(['event.eventTypeSetting'])
            ->first();

        $event = $sample?->event;
        $guest = $sample?->sampleGuest();

        if (! $event) {
            return $fallback;
        }

        $qrPath = $guest?->qrCode?->qr_image_path;
        $inviteCode = $guest?->qrCode?->invite_code;

        return [
            'names' => $event->display_name ?: $fallback['names'],
            'type' => $event->typeLabel() ?: $fallback['type'],
            'honoreeLabel' => $event->typeHonoreeLabel() ?: $fallback['honoreeLabel'],
            'date' => $event->event_date?->format('D, M j, Y') ?: $fallback['date'],
            'time' => $event->event_date?->format('g:i A') ?: $fallback['time'],
            'venue' => $event->venue ?: $fallback['venue'],
            'guest' => $guest?->full_name ?: $fallback['guest'],
            'category' => $guest?->guest_category ?: $fallback['category'],
            'guestCode' => $guest?->guest_code,
            'icon' => $event->invite_icon_url ?: $fallback['icon'],
            'poster' => $event->poster_url,
            'qr' => $qrPath ? asset('storage/'.$qrPath) : null,
            'description' => $this->sampleDescription($event->description) ?: $fallback['description'],
            'sms' => $fallback['sms'],
            'url' => $inviteCode ? route('invitation.short', $inviteCode) : route('invitation.show', $event),
        ];
    }

    protected function sampleDescription(?string $description): ?string
    {
        $text = Str::of((string) $description)->replaceMatches('/[ \t]+/', ' ')->trim();

        if ($text->isEmpty()) {
            return null;
        }

        return $text->limit(220)->toString();
    }

    /**
     * @return list<array{value: string, label: string, description: string}>
     */
    protected function landingStats(): array
    {
        $eventCount = 0;
        $guestCount = 0;

        if (Schema::hasTable('events')) {
            $eventCount = Event::query()->notSample()->count();
        }

        if (Schema::hasTable('guests')) {
            $guestCount = Guest::invitedHeadcount(
                Guest::query()->whereHas('event', fn ($query) => $query->notSample())
            );
        }

        if (Schema::hasTable('test_card_requests')) {
            $guestCount += TestCardRequest::query()
                ->where('status', TestCardRequest::STATUS_SENT)
                ->count();
        }

        return [
            [
                'value' => $this->formatStatCount($eventCount),
                'label' => 'Events Hosted',
                'description' => 'Weddings, send-offs & celebrations',
            ],
            [
                'value' => $this->formatStatCount($guestCount),
                'label' => 'Invitations',
                'description' => 'Guests invited across all events',
            ],
            [
                'value' => '24/7',
                'label' => 'Active Support',
                'description' => 'Always here when you need us',
            ],
        ];
    }

    protected function formatStatCount(int $count): string
    {
        return number_format($count).'+';
    }

    /**
     * @return Collection<int, Event>
     */
    protected function showcaseEvents(): Collection
    {
        if (! Schema::hasColumn('events', 'show_on_website')) {
            return collect();
        }

        return Event::query()
            ->showOnWebsite()
            ->with('eventTypeSetting')
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->limit(12)
            ->get();
    }

    protected function remember(string $key, callable $callback): mixed
    {
        if (app()->runningUnitTests()) {
            return $callback();
        }

        return Cache::remember($key, 120, $callback);
    }
}
