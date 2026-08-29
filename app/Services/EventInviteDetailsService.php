<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventCommitteeMember;
use App\Models\EventMc;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class EventInviteDetailsService
{
    public function syncFromRequest(Event $event, Request $request): void
    {
        $this->syncCommittee($event, $request->input('committee', []));
        $this->syncMcs($event, $request->input('mcs', []), $request);
        $this->syncDressCode($event, $request);
    }

    /**
     * @param  array<int, array<string, mixed>>  $members
     */
    public function syncCommittee(Event $event, array $members): void
    {
        $keepIds = [];
        $order = 0;

        foreach ($members as $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            $phone = trim((string) ($row['phone'] ?? ''));

            if ($name === '' && $phone === '') {
                continue;
            }

            $payload = [
                'name' => $name !== '' ? $name : 'Contact',
                'phone' => $phone !== '' ? $phone : null,
                'is_head' => $this->toBoolean($row['is_head'] ?? false),
                'sort_order' => $order++,
            ];

            $member = $this->existingCommitteeMember($event, $row['id'] ?? null);

            if ($member) {
                $member->update($payload);
                $keepIds[] = $member->id;
            } else {
                $keepIds[] = $event->committeeMembers()->create($payload)->id;
            }
        }

        $query = EventCommitteeMember::query()->where('event_id', $event->id);
        if ($keepIds !== []) {
            $query->whereNotIn('id', $keepIds);
        }
        $query->delete();
    }

    /**
     * @param  array<int, array<string, mixed>>  $mcs
     */
    public function syncMcs(Event $event, array $mcs, Request $request): void
    {
        $keepIds = [];
        $order = 0;
        $files = $request->file('mcs') ?? [];

        foreach ($mcs as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            $tag = trim((string) ($row['tag'] ?? ''));
            $description = trim((string) ($row['description'] ?? ''));
            $instagram = trim((string) ($row['instagram'] ?? ''));
            $facebook = trim((string) ($row['facebook'] ?? ''));
            $whatsapp = trim((string) ($row['whatsapp'] ?? ''));
            $photo = $files[$index]['photo'] ?? null;
            $photo = $photo instanceof UploadedFile ? $photo : null;

            if ($name === '' && $tag === '' && $description === '' && $instagram === '' && $facebook === '' && $whatsapp === '' && $photo === null) {
                continue;
            }

            if ($name === '') {
                continue;
            }

            $mc = $this->existingMc($event, $row['id'] ?? null);
            $photoPath = $mc?->photo_path;

            if ($photo) {
                if ($photoPath) {
                    Storage::disk('public')->delete($photoPath);
                }
                $photoPath = $photo->store('event-mcs', 'public');
            } elseif ($this->toBoolean($row['remove_photo'] ?? false) && $photoPath) {
                Storage::disk('public')->delete($photoPath);
                $photoPath = null;
            }

            $payload = [
                'name' => $name,
                'tag' => $tag !== '' ? $tag : null,
                'description' => $description !== '' ? $description : null,
                'instagram' => $instagram !== '' ? $instagram : null,
                'facebook' => $facebook !== '' ? $facebook : null,
                'whatsapp' => $whatsapp !== '' ? $whatsapp : null,
                'photo_path' => $photoPath,
                'sort_order' => $order++,
            ];

            if ($mc) {
                $mc->update($payload);
                $keepIds[] = $mc->id;
            } else {
                $keepIds[] = $event->mcs()->create($payload)->id;
            }
        }

        $obsolete = EventMc::query()->where('event_id', $event->id);
        if ($keepIds !== []) {
            $obsolete->whereNotIn('id', $keepIds);
        }

        $obsolete->get()->each(function (EventMc $mc) {
            if ($mc->photo_path) {
                Storage::disk('public')->delete($mc->photo_path);
            }
            $mc->delete();
        });
    }

    public function syncDressCode(Event $event, Request $request): void
    {
        $description = trim((string) $request->input('dress_code_description', ''));
        $path = $event->dress_code_poster_path;

        if ($request->hasFile('dress_code_poster')) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            $path = $request->file('dress_code_poster')->store('event-dress-codes', 'public');
        } elseif ($request->boolean('remove_dress_code_poster') && $path) {
            Storage::disk('public')->delete($path);
            $path = null;
        }

        $event->forceFill([
            'dress_code_description' => $description !== '' ? $description : null,
            'dress_code_poster_path' => $path,
        ])->save();
    }

    protected function existingCommitteeMember(Event $event, mixed $id): ?EventCommitteeMember
    {
        $id = (int) $id;

        if ($id <= 0) {
            return null;
        }

        return $event->committeeMembers()->whereKey($id)->first();
    }

    protected function existingMc(Event $event, mixed $id): ?EventMc
    {
        $id = (int) $id;

        if ($id <= 0) {
            return null;
        }

        return $event->mcs()->whereKey($id)->first();
    }

    protected function toBoolean(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
