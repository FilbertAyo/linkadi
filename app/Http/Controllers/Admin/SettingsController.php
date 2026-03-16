<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\Request;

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

        if ($request->boolean('notify_users')) {
            $to = config('mail.admin_order_notification_email', config('mail.from.address'));

            if ($to) {
                Mail::raw(
                    "Legal documents (Privacy Policy / Terms of Service) were updated by admin ID {$userId}.",
                    function ($message) use ($to) {
                        $message->to($to)->subject('Linkadi legal documents updated');
                    }
                );
            }
        }

        return back()->with('success', 'Legal documents updated successfully.');
    }
}
