<?php

namespace App\Http\Controllers;

use App\Enums\ContactService;
use App\Mail\ContactMessageMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class ContactController extends Controller
{
    /**
     * Display the contact page.
     */
    public function index()
    {
        return view('contact');
    }

    /**
     * Handle contact form submission from the landing page.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'service' => ['required', Rule::enum(ContactService::class)],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $adminEmail = config('mail.admin_order_notification_email', 'info@linkadi.co.tz');

        Mail::mailer('info')
            ->to($adminEmail)
            ->send(new ContactMessageMail(
                email: $validated['email'],
                service: ContactService::from($validated['service']),
                subjectLine: $validated['subject'],
                messageBody: $validated['message'],
            ));

        return redirect()
            ->route('contact')
            ->with('success', 'Thank you for your message. We will get back to you soon.');
    }
}
