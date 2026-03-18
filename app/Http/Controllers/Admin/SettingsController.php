<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\User;
use App\Mail\LegalUpdatedMail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\Request;
use Throwable;

class SettingsController extends Controller
{
    public function index()
    {
        $version = AppSetting::where('key', 'platform.version')->value('value') ?? '';

        return view('admin.settings.index', compact('version'));
    }

    public function editLegal()
    {
        $privacy = AppSetting::where('key', 'legal.privacy')->value('value') ?? '';
        $terms = AppSetting::where('key', 'legal.terms')->value('value') ?? '';

        return view('admin.settings.legal', compact('privacy', 'terms'));
    }

    public function updateGeneral(Request $request)
    {
        $data = $request->validate([
            'platform_version' => ['nullable', 'string', 'max:50'],
        ]);

        $userId = Auth::id();

        AppSetting::updateOrCreate(
            ['key' => 'platform.version'],
            ['value' => $data['platform_version'] ?? '', 'updated_by' => $userId]
        );

        return back()->with('success', 'General settings updated successfully.');
    }

    public function updateLegal(Request $request)
    {
        $data = $request->validate([
            'privacy' => ['required', 'string'],
            'terms' => ['required', 'string'],
            'notify_users' => ['sometimes', 'boolean'],
            'dry_run' => ['sometimes', 'boolean'],
        ]);

        $userId = Auth::id();

        AppSetting::updateOrCreate(
            ['key' => 'legal.privacy'],
            ['value' => $data['privacy'], 'updated_by' => $userId]
        );

        AppSetting::updateOrCreate(
            ['key' => 'legal.terms'],
            ['value' => $data['terms'], 'updated_by' => $userId]
        );

        $notifyUsers = $request->boolean('notify_users');
        $dryRun = $request->boolean('dry_run');

        $recipientQuery = User::query()
            ->role('client')
            ->whereNotNull('email')
            ->select(['id', 'email']);

        $recipientCount = $recipientQuery->count();

        if ($notifyUsers) {
            if ($dryRun) {
                return back()->with(
                    'success',
                    "Legal documents updated successfully. Preview only: {$recipientCount} client users would receive an email."
                );
            }

            $results = $this->sendLegalUpdateEmailsToClients($recipientCount, $userId);

            if ($results['sent'] > 0 || $results['failed'] > 0) {
                $msg = "Legal documents updated successfully. Email notification: sent to {$results['sent']} users.";
                if ($results['failed'] > 0) {
                    $msg .= " Failed for {$results['failed']} users. Check logs for details.";
                }
                return back()->with('success', $msg);
            }

            return back()->with(
                'success',
                "Legal documents updated successfully. No emails were sent (0 client recipients)."
            );
        }

        return back()->with('success', 'Legal documents updated successfully.');
    }

    private function sendLegalUpdateEmailsToClients(int $recipientCount, int $adminUserId): array
    {
        $sent = 0;
        $failed = 0;

        Log::info('Starting legal update email batch', [
            'admin_user_id' => $adminUserId,
            'recipient_count' => $recipientCount,
        ]);

        User::query()
            ->role('client')
            ->whereNotNull('email')
            ->select(['id', 'name', 'email'])
            ->orderBy('id')
            ->chunkById(100, function ($users) use (&$sent, &$failed) {
                foreach ($users as $user) {
                    try {
                        Mail::mailer('info')
                            ->to($user->email)
                            ->send(new LegalUpdatedMail($user));

                        $sent++;
                    } catch (Throwable $exception) {
                        $failed++;
                        Log::error('Failed to send legal update email', [
                            'user_id' => $user->id,
                            'email' => $user->email,
                            'error' => $exception->getMessage(),
                        ]);
                    }
                }
            });

        Log::info('Finished legal update email batch', [
            'admin_user_id' => $adminUserId,
            'sent' => $sent,
            'failed' => $failed,
        ]);

        return ['sent' => $sent, 'failed' => $failed];
    }
}
