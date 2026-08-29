<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Models\AuditLog;
use App\Models\Event;

class EventStatusLifecycleService
{
    public function sync(Event $event): Event
    {
        if ($event->isSample()) {
            return $event;
        }

        $target = $this->targetStatus($event);

        if ($target === null || $target === $event->status) {
            return $event;
        }

        $previous = $event->status;
        $event->update(['status' => $target]);

        AuditLog::log(
            'event.status.synced',
            $event,
            ['status' => $previous->value],
            ['status' => $target->value],
            "Event {$event->title} status changed from {$previous->label()} to {$target->label()}."
        );

        return $event->fresh();
    }

    public function syncDueEvents(): int
    {
        $updated = 0;

        Event::query()
            ->notSample()
            ->whereIn('status', [EventStatus::Published, EventStatus::Active])
            ->where('event_date', '<=', now())
            ->orderBy('id')
            ->each(function (Event $event) use (&$updated) {
                $before = $event->status;
                $synced = $this->sync($event);

                if ($synced->status !== $before) {
                    $updated++;
                }
            });

        return $updated;
    }

    public function targetStatus(Event $event): ?EventStatus
    {
        if (! in_array($event->status, [EventStatus::Published, EventStatus::Active], true)) {
            return null;
        }

        $timezone = config('app.timezone');
        $now = now($timezone);
        $eventDate = $event->event_date->timezone($timezone);

        if ($now->toDateString() > $eventDate->toDateString()) {
            return EventStatus::Completed;
        }

        if ($event->status === EventStatus::Published && $now->greaterThanOrEqualTo($eventDate)) {
            return EventStatus::Active;
        }

        return null;
    }
}
