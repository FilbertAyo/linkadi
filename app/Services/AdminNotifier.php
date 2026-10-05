<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class AdminNotifier
{
    /**
     * Every admin account with an email, plus the shared info@ inbox.
     *
     * @return list<string>
     */
    public function recipients(): array
    {
        try {
            $admins = User::query()
                ->whereHas('roles', fn ($query) => $query->where('name', 'admin'))
                ->whereNotNull('email')
                ->where('email', '!=', '')
                ->pluck('email')
                ->all();
        } catch (Throwable $e) {
            Log::warning('Could not load admin emails; notifying info@ only', ['error' => $e->getMessage()]);
            $admins = [];
        }

        return collect([...$admins, config('mail.admin_order_notification_email')])
            ->filter(fn ($email) => is_string($email) && filter_var(trim($email), FILTER_VALIDATE_EMAIL))
            ->map(fn (string $email) => strtolower(trim($email)))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Never throws: a mail failure must not break the request that triggered it.
     */
    public function send(Mailable $mail): bool
    {
        $recipients = [];

        try {
            $recipients = $this->recipients();

            if ($recipients === []) {
                return false;
            }

            Mail::mailer('info')->to($recipients)->send($mail);

            return true;
        } catch (Throwable $e) {
            Log::error('Admin notification email failed', [
                'mailable' => $mail::class,
                'recipients' => $recipients,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
