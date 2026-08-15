<?php

namespace Tests\Feature;

use App\Enums\ContactService;
use App\Mail\ContactMessageMail;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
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
                'subject' => 'Need a quote',
                'message' => 'Please get in touch about pricing.',
            ])
            ->assertRedirect(route('contact'))
            ->assertSessionHasErrors('service');

        Mail::assertNothingSent();
    }

    public function test_contact_form_sends_email_with_selected_service(): void
    {
        Mail::fake();

        $this->from(route('contact'))
            ->post(route('contact.store'), [
                'email' => 'visitor@example.com',
                'service' => ContactService::DigitalCards->value,
                'subject' => 'Need a quote',
                'message' => 'Please get in touch about NFC cards.',
            ])
            ->assertRedirect(route('contact'))
            ->assertSessionHas('success');

        Mail::assertSent(ContactMessageMail::class, function (ContactMessageMail $mail) {
            return $mail->email === 'visitor@example.com'
                && $mail->service === ContactService::DigitalCards
                && $mail->subjectLine === 'Need a quote'
                && $mail->messageBody === 'Please get in touch about NFC cards.'
                && $mail->hasTo(config('mail.admin_order_notification_email'))
                && $mail->assertHasSubject('Contact Form [Digital Cards]: Need a quote')
                && $mail->assertSeeInHtml('Digital Cards');
        });
    }
}
