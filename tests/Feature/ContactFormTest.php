<?php

namespace Tests\Feature;

use App\Enums\ContactService;
use App\Mail\ContactMessageMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_page_shows_service_options(): void
    {
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('I\'m contacting about', false)
            ->assertSee('Digital Cards')
            ->assertSee('Events');
    }

    public function test_contact_form_requires_a_service(): void
    {
        Mail::fake();

        $this->from(route('contact'))
            ->post(route('contact.store'), [
                'email' => 'visitor@example.com',
                'message' => 'Please get in touch about pricing.',
            ])
            ->assertRedirect(route('contact'))
            ->assertSessionHasErrors('service');

        Mail::assertNothingSent();
    }

    public function test_contact_form_sends_email_with_selected_service(): void
    {
        Mail::fake();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        User::factory()->create(['email' => 'boss@example.com'])->assignRole('admin');

        $this->from(route('contact'))
            ->post(route('contact.store'), [
                'email' => 'visitor@example.com',
                'service' => ContactService::DigitalCards->value,
                'message' => 'Please get in touch about NFC cards.',
            ])
            ->assertRedirect(route('contact'))
            ->assertSessionHas('success');

        Mail::assertSent(ContactMessageMail::class, function (ContactMessageMail $mail) {
            return $mail->email === 'visitor@example.com'
                && $mail->service === ContactService::DigitalCards
                && $mail->messageBody === 'Please get in touch about NFC cards.'
                && $mail->hasTo(config('mail.admin_order_notification_email'))
                && $mail->hasTo('boss@example.com')
                && $mail->assertHasSubject('Contact Form [Digital Cards]')
                && $mail->assertSeeInHtml('Digital Cards');
        });
    }
}
