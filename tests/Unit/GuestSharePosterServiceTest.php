<?php

namespace Tests\Unit;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Event;
use App\Models\Guest;
use App\Models\User;
use App\Services\EventGuestDeletionService;
use App\Services\GuestQrCodeService;
use App\Services\GuestSharePosterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GuestSharePosterServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD extension is required to compose share posters.');
        }
    }

    public function test_composites_qr_onto_still_poster_as_jpeg(): void
    {
        [$event, $guest, $service] = $this->makeShareContext();

        $path = $service->ensureForGuest($guest);

        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
        $contents = Storage::disk('public')->get($path);
        $this->assertIsString($contents);
        $this->assertStringStartsWith("\xFF\xD8", $contents);

        $image = imagecreatefromstring($contents);
        $this->assertNotFalse($image);
        $this->assertGreaterThan(100, imagesx($image));
        $this->assertGreaterThan(100, imagesy($image));
        imagedestroy($image);
    }

    public function test_brand_label_is_s_for_single_and_d_for_double(): void
    {
        [$event, $single] = $this->makeShareContext();

        $this->assertSame('Linkadi S', GuestSharePosterService::brandLabel($single));
        $this->assertNotSame($single->guest_code, GuestSharePosterService::brandLabel($single));

        $double = Guest::create([
            'event_id' => $event->id,
            'full_name' => 'Bob Guest',
            'guest_category' => 'Double',
        ]);

        $this->assertSame('Linkadi D', GuestSharePosterService::brandLabel($double));
    }

    public function test_returns_null_for_video_or_missing_poster(): void
    {
        $service = app(GuestSharePosterService::class);
        $user = User::factory()->create();
        $event = Event::create([
            'user_id' => $user->id,
            'event_type' => EventType::Wedding,
            'bride_name' => 'Jane',
            'groom_name' => 'John',
            'title' => 'Jane & John Wedding',
            'event_date' => now()->addMonth(),
            'venue' => 'Dar es Salaam',
            'status' => EventStatus::Active,
        ]);
        $guest = Guest::create([
            'event_id' => $event->id,
            'full_name' => 'Alice Guest',
        ]);

        $this->assertFalse($service->canSharePoster($event));
        $this->assertNull($service->ensureForGuest($guest));

        Storage::fake('public');
        Storage::disk('public')->put('event-posters/clip.mp4', 'fake-video');
        $event->update(['poster_path' => 'event-posters/clip.mp4']);

        $this->assertTrue($event->fresh()->posterIsVideo());
        $this->assertFalse($service->canSharePoster($event->fresh()));
        $this->assertNull($service->ensureForGuest($guest->fresh()));
    }

    public function test_deletes_share_poster_when_guest_is_deleted(): void
    {
        [$event, $guest, $service] = $this->makeShareContext();
        $path = $service->ensureForGuest($guest);
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);

        app(EventGuestDeletionService::class)->deleteGuests($event, [$guest->id]);

        Storage::disk('public')->assertMissing($path);
    }

    public function test_rebuilds_when_source_qr_is_newer(): void
    {
        [$event, $guest, $service] = $this->makeShareContext();
        $path = $service->ensureForGuest($guest);
        $this->assertNotNull($path);
        $first = Storage::disk('public')->get($path);

        app(GuestQrCodeService::class)->generateForGuest($guest, true);
        $rebuilt = $service->ensureForGuest($guest->fresh());

        $this->assertNotNull($rebuilt);
        Storage::disk('public')->assertExists($rebuilt);
        $this->assertNotSame('', Storage::disk('public')->get($rebuilt));
        $this->assertIsString($first);
    }

    /**
     * @return array{0: Event, 1: Guest, 2: GuestSharePosterService}
     */
    protected function makeShareContext(): array
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $event = Event::create([
            'user_id' => $user->id,
            'event_type' => EventType::Wedding,
            'bride_name' => 'Jane',
            'groom_name' => 'John',
            'title' => 'Jane & John Wedding',
            'event_date' => now()->addMonth(),
            'venue' => 'Dar es Salaam',
            'status' => EventStatus::Active,
        ]);
        $file = UploadedFile::fake()->image('poster.png', 400, 320);
        $posterPath = $file->store('event-posters', 'public');
        $event->update(['poster_path' => $posterPath]);

        $guest = Guest::create([
            'event_id' => $event->id,
            'full_name' => 'Alice Guest',
            'phone' => '+255700000001',
        ]);

        return [$event->fresh(), $guest->fresh(), app(GuestSharePosterService::class)];
    }
}
