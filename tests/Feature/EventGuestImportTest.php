<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Contribution;
use App\Models\Event;
use App\Models\Guest;
use App\Models\User;
use App\Services\EventGuestImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EventGuestImportTest extends TestCase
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
            'event_type' => EventType::Wedding,
            'bride_name' => 'Jane',
            'groom_name' => 'John',
            'title' => 'Jane & John Wedding',
            'event_date' => now()->addMonth(),
            'venue' => 'Dar es Salaam',
            'status' => EventStatus::Active,
        ]);
    }

    public function test_create_guest_page_renders_without_an_existing_guest(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.events.guests.create', $this->event))
            ->assertOk()
            ->assertSee('Add Guest')
            ->assertSee('Full Name');
    }

    public function test_template_is_excel_with_phone_column_formatted_as_text(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.events.import.template', $this->event));

        $response->assertOk();
        $this->assertStringContainsString(
            'spreadsheetml.sheet',
            $response->headers->get('content-type')
        );
        $this->assertStringContainsString(
            '.xlsx',
            $response->headers->get('content-disposition')
        );

        $spreadsheet = IOFactory::load($response->baseResponse->getFile()->getPathname());
        $sheet = $spreadsheet->getSheetByName('Guests');

        $this->assertNotNull($sheet);
        $this->assertSame('Phone Number', $sheet->getCell('B1')->getValue());
        $this->assertSame(NumberFormat::FORMAT_TEXT, $sheet->getStyle('B:B')->getNumberFormat()->getFormatCode());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B2')->getDataType());
        $this->assertSame('+255123456789', $sheet->getCell('B2')->getValue());
    }

    public function test_import_page_offers_excel_template_without_phone_help_copy(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.events.import.show', $this->event))
            ->assertOk()
            ->assertSee('Download Excel Template')
            ->assertDontSee('Phone numbers and Excel')
            ->assertDontSee('scientific notation')
            ->assertDontSee(', Notes');
    }

    public function test_import_keeps_plus_prefixed_phone_numbers(): void
    {
        $this->importCsv("Full Name,Phone Number,Amount Contributed\nAsha,+255715022228,10000\n");

        $this->assertSame('+255715022228', Guest::where('full_name', 'Asha')->value('phone'));
    }

    public function test_import_recovers_excel_scientific_notation_phones(): void
    {
        $this->importCsv("Full Name,Phone Number,Amount Contributed\nAsha,2.5575326633E+11,10000\n");

        $this->assertSame('+255753266330', Guest::where('full_name', 'Asha')->value('phone'));
    }

    public function test_import_recovers_numeric_phones_from_excel_file(): void
    {
        Storage::fake('local');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['Full Name', 'Phone Number', 'Amount Contributed'], null, 'A1');
        $sheet->setCellValue('A2', 'Asha');
        $sheet->setCellValue('B2', 255715022228.0);
        $sheet->setCellValue('C2', 10000);

        $relativePath = 'guest-imports/excel-phones.xlsx';
        $fullPath = Storage::disk('local')->path($relativePath);
        if (! is_dir(dirname($fullPath))) {
            mkdir(dirname($fullPath), 0777, true);
        }
        (new Xlsx($spreadsheet))->save($fullPath);

        $import = $this->event->guestImports()->create([
            'file_path' => $relativePath,
            'status' => 'pending',
            'imported_by' => $this->admin->id,
            'options' => ['duplicate_action' => 'skip'],
        ]);

        app(EventGuestImportService::class)->processImport($import);

        $this->assertSame('+255715022228', Guest::where('full_name', 'Asha')->value('phone'));
    }

    public function test_import_keeps_us_numbers_when_excel_strips_plus(): void
    {
        $this->importCsv("Full Name,Phone Number,Amount Contributed\nSam,13459292034,10000\n");

        $this->assertSame('+13459292034', Guest::where('full_name', 'Sam')->value('phone'));
    }

    public function test_delete_all_imported_data_clears_guests_contributions_and_imports(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $guest = $this->event->guests()->create([
            'full_name' => 'Asha',
            'phone' => '+255715022228',
        ]);
        Contribution::create([
            'guest_id' => $guest->id,
            'event_id' => $this->event->id,
            'amount' => 10000,
        ]);
        $this->event->guestImports()->create([
            'file_path' => 'guest-imports/test.csv',
            'status' => 'completed',
            'imported_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->from(route('admin.events.import.show', $this->event))
            ->delete(route('admin.events.import.destroy-all', $this->event), ['confirm' => 'DELETE'])
            ->assertRedirect(route('admin.events.import.show', $this->event))
            ->assertSessionHas('success');

        $this->assertSame(0, $this->event->guests()->count());
        $this->assertSame(0, Contribution::where('event_id', $this->event->id)->count());
        $this->assertSame(0, $this->event->guestImports()->count());
    }

    protected function importCsv(string $csv): void
    {
        Storage::fake('local');

        $relativePath = 'guest-imports/test.csv';
        $path = Storage::disk('local')->path($relativePath);
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }
        file_put_contents($path, $csv);

        $import = $this->event->guestImports()->create([
            'file_path' => $relativePath,
            'status' => 'pending',
            'imported_by' => $this->admin->id,
            'options' => ['duplicate_action' => 'skip'],
        ]);

        app(EventGuestImportService::class)->processImport($import);
    }
}
