<?php

use App\Enums\EventType as EventTypeEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('event_types', 'committee_label')) {
            Schema::table('event_types', function (Blueprint $table) {
                $table->string('committee_label')->nullable();
            });
        }

        Schema::table('events', function (Blueprint $table) {
            if (! Schema::hasColumn('events', 'dress_code_poster_path')) {
                $table->string('dress_code_poster_path')->nullable();
            }
            if (! Schema::hasColumn('events', 'dress_code_description')) {
                $table->text('dress_code_description')->nullable();
            }
        });

        if (! Schema::hasTable('event_committee_members')) {
            Schema::create('event_committee_members', function (Blueprint $table) {
                $table->id();
                $table->foreignId('event_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->string('phone', 40)->nullable();
                $table->boolean('is_head')->default(false);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['event_id', 'is_head', 'sort_order']);
            });
        }

        if (! Schema::hasTable('event_mcs')) {
            Schema::create('event_mcs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('event_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->string('tag', 60)->nullable();
                $table->text('description')->nullable();
                $table->string('photo_path')->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['event_id', 'sort_order']);
            });
        }

        $this->backfillCommitteeLabels();
        $this->backfillCommitteeMembers();
    }

    public function down(): void
    {
        Schema::dropIfExists('event_mcs');
        Schema::dropIfExists('event_committee_members');

        if (Schema::hasColumn('events', 'dress_code_poster_path')) {
            Schema::table('events', function (Blueprint $table) {
                $table->dropColumn('dress_code_poster_path');
            });
        }
        if (Schema::hasColumn('events', 'dress_code_description')) {
            Schema::table('events', function (Blueprint $table) {
                $table->dropColumn('dress_code_description');
            });
        }

        if (Schema::hasColumn('event_types', 'committee_label')) {
            Schema::table('event_types', function (Blueprint $table) {
                $table->dropColumn('committee_label');
            });
        }
    }

    protected function backfillCommitteeLabels(): void
    {
        if (! Schema::hasTable('event_types')) {
            return;
        }

        foreach (DB::table('event_types')->select('id', 'slug')->get() as $type) {
            $enum = EventTypeEnum::tryFrom($type->slug);
            DB::table('event_types')->where('id', $type->id)->update([
                'committee_label' => $enum?->committeeLabel() ?? 'Committee',
            ]);
        }
    }

    protected function backfillCommitteeMembers(): void
    {
        $now = now();

        DB::table('events')->orderBy('id')->get()->each(function (object $event) use ($now) {
            $alreadyMigrated = DB::table('event_committee_members')
                ->where('event_id', $event->id)
                ->exists();

            if ($alreadyMigrated) {
                return;
            }

            $name = trim((string) ($event->organizer_name ?? ''));
            $phones = $this->decodePhones($event->contact_phones ?? null);

            if ($name === '' && $phones === []) {
                return;
            }

            $rows = [];

            if ($name !== '') {
                $rows[] = $this->committeeRow($event->id, $name, $phones[0] ?? null, 0, $now);

                foreach (array_slice($phones, 1) as $index => $phone) {
                    $rows[] = $this->committeeRow($event->id, $name, $phone, $index + 1, $now);
                }
            } else {
                foreach ($phones as $index => $phone) {
                    $rows[] = $this->committeeRow($event->id, 'Contact', $phone, $index, $now);
                }
            }

            DB::table('event_committee_members')->insert($rows);
        });
    }

    /**
     * @return list<string>
     */
    protected function decodePhones(mixed $raw): array
    {
        if (is_array($raw)) {
            $phones = $raw;
        } elseif (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            $phones = is_array($decoded) ? $decoded : [];
        } else {
            $phones = [];
        }

        return array_values(array_filter(array_map(
            static fn ($phone) => trim((string) $phone),
            $phones
        )));
    }

    /**
     * @return array<string, mixed>
     */
    protected function committeeRow(int $eventId, string $name, ?string $phone, int $order, $now): array
    {
        return [
            'event_id' => $eventId,
            'name' => $name,
            'phone' => $phone,
            'is_head' => true,
            'sort_order' => $order,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
};
