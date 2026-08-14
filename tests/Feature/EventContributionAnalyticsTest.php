<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\Contribution;
use App\Models\Event;
use App\Models\User;
use App\Services\EventGuestImportService;
use App\Services\EventReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EventContributionAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->event = Event::create([
            'user_id' => $this->admin->id,
            'event_type' => \App\Enums\EventType::Wedding,
            'bride_name' => 'Jane',
            'groom_name' => 'John',
            'title' => 'Jane & John Wedding',
            'event_date' => now()->addMonth(),
            'venue' => 'Dar es Salaam',
            'status' => EventStatus::Active,
        ]);
    }

    public function test_analytics_excludes_contributions_from_soft_deleted_guests(): void
    {
        $activeGuest = $this->event->guests()->create(['full_name' => 'Active Guest']);
        Contribution::create(['guest_id' => $activeGuest->id, 'event_id' => $this->event->id, 'amount' => 100000]);

        $deletedGuest = $this->event->guests()->create(['full_name' => 'Deleted Guest']);
        Contribution::create(['guest_id' => $deletedGuest->id, 'event_id' => $this->event->id, 'amount' => 50000]);
        $deletedGuest->delete();

        $analytics = app(EventReportService::class)->getContributionAnalytics($this->event);

        $this->assertEquals(100000, $analytics['total']);
    }

    public function test_guest_delete_removes_contribution(): void
    {
        $guest = $this->event->guests()->create(['full_name' => 'Guest One']);
        Contribution::create(['guest_id' => $guest->id, 'event_id' => $this->event->id, 'amount' => 75000]);

        $guest->delete();

        $this->assertDatabaseMissing('contributions', ['guest_id' => $guest->id]);
    }

    public function test_import_matches_duplicate_guests_by_name_when_phone_missing(): void
    {
        Storage::fake('local');

        $this->event->guests()->create(['full_name' => 'John Doe']);
        Contribution::create([
            'guest_id' => $this->event->guests()->first()->id,
            'event_id' => $this->event->id,
            'amount' => 50000,
        ]);

        $csv = "Full Name,Phone Number,Amount Contributed\nJohn Doe,,80000\n";
        $path = Storage::disk('local')->path('guest-imports/test.csv');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }
        file_put_contents($path, $csv);

        $import = $this->event->guestImports()->create([
            'file_path' => 'guest-imports/test.csv',
            'status' => 'pending',
            'imported_by' => $this->admin->id,
            'options' => ['duplicate_action' => 'merge'],
        ]);

        app(EventGuestImportService::class)->processImport($import);

        $this->assertEquals(1, $this->event->guests()->count());
        $this->assertEquals(80000, $this->event->activeContributions()->sum('amount'));
    }

    public function test_reimport_without_phones_does_not_double_total_when_merging_by_name(): void
    {
        Storage::fake('local');

        $csv = "Full Name,Phone Number,Amount Contributed\nJane Smith,,30000\nBob Jones,,20000\n";
        $path = Storage::disk('local')->path('guest-imports/test.csv');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }
        file_put_contents($path, $csv);

        $import = $this->event->guestImports()->create([
            'file_path' => 'guest-imports/test.csv',
            'status' => 'pending',
            'imported_by' => $this->admin->id,
            'options' => ['duplicate_action' => 'merge'],
        ]);

        $service = app(EventGuestImportService::class);
        $service->processImport($import);

        $secondImport = $this->event->guestImports()->create([
            'file_path' => 'guest-imports/test.csv',
            'status' => 'pending',
            'imported_by' => $this->admin->id,
            'options' => ['duplicate_action' => 'merge'],
        ]);
        $service->processImport($secondImport);

        $this->assertEquals(2, $this->event->guests()->count());
        $this->assertEquals(50000, $this->event->activeContributions()->sum('amount'));
    }
}
