<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ProfileDraftReminderMail;
use App\Mail\ProfileExpiryReminderMail;
use App\Mail\ProfilePaymentReminderMail;
use App\Models\AuditLog;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class ProfileController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Profile::class);

        $query = Profile::with(['user', 'socialLinks'])->latest();

        // Filter to only show profiles of clients (not admin or moderator)
        $query->whereHas('user', function ($userQuery) {
            $userQuery->where(function ($q) {
                $q->whereHas('roles', function ($roleQ) {
                    $roleQ->where('name', 'client');
                })->orWhereDoesntHave('roles');
            });
        });

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by public/private
        if ($request->has('visibility') && $request->visibility !== '') {
            $query->where('is_public', $request->visibility === 'public');
        }

        $profiles = $query->paginate(15)->withQueryString();

        return view('admin.profiles.index', compact('profiles'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Profile $profile)
    {
        $this->authorize('view', $profile);

        $profile->load(['user', 'socialLinks']);
        $auditLogs = AuditLog::where('model_type', Profile::class)
            ->where('model_id', $profile->id)
            ->with('user')
            ->latest()
            ->take(20)
            ->get();

        return view('admin.profiles.show', compact('profile', 'auditLogs'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Profile $profile)
    {
        $this->authorize('update', $profile);

        $profile->load(['user', 'socialLinks']);

        return view('admin.profiles.edit', compact('profile'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Profile $profile)
    {
        $this->authorize('update', $profile);

        $oldValues = $profile->only([
            'title', 'company', 'bio', 'phone', 'email',
            'website', 'address', 'is_public', 'status', 'display_mode', 'profile_type', 'slug',
        ]);

        $request->merge([
            'slug' => Str::slug((string) $request->input('slug', '')),
        ]);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'display_mode' => ['nullable', 'in:personal_only,company_only'],
            'is_public' => ['boolean'],
            'status' => ['nullable', 'string', 'in:draft,ready,pending_payment,paid,published,expired,suspended'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('profiles', 'slug')->ignore($profile->id),
            ],
        ], [
            'slug.required' => 'Please enter a URL name for this profile.',
            'slug.regex' => 'The URL name may only contain lowercase letters, numbers, and hyphens.',
            'slug.unique' => 'This URL name is already taken by another profile.',
        ]);

        if (isset($validated['display_mode'])) {
            $validated['profile_type'] = $validated['display_mode'] === 'company_only' ? 'business' : 'individual';
        }

        // Handle status change to published
        if (isset($validated['status']) && $validated['status'] === 'published' && $profile->status !== 'published') {
            $validated['published_at'] = $validated['published_at'] ?? now();

            // Set expiration date if not already set (default 12 months)
            if (! $profile->expires_at) {
                $validated['expires_at'] = now()->addMonths(12);
            }
        }

        $profile->update($validated);

        $newValues = $profile->fresh()->only([
            'title', 'company', 'bio', 'phone', 'email',
            'website', 'address', 'is_public', 'status', 'display_mode', 'profile_type', 'slug',
        ]);

        // Audit log
        AuditLog::log('profile.updated', $profile, $oldValues, $newValues, 'Profile updated by admin');

        return redirect()->route('admin.profiles.index')
            ->with('success', 'Profile updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Profile $profile)
    {
        $this->authorize('delete', $profile);

        $oldValues = $profile->only(['id', 'slug', 'title', 'user_id']);
        $profileSlug = $profile->slug;

        $profile->delete();

        // Audit log
        AuditLog::log('profile.deleted', null, $oldValues, [], "Profile {$profileSlug} deleted by admin");

        return redirect()->route('admin.profiles.index')
            ->with('success', 'Profile deleted successfully.');
    }

    public function remindPayment(Profile $profile)
    {
        $this->authorize('view', $profile);

        $profile->loadMissing(['user', 'order']);

        if (! $profile->isPendingPayment()) {
            return back()->withErrors(['profile' => 'This profile is not pending payment.']);
        }

        $email = $profile->user?->email;
        if (! $email) {
            return back()->withErrors(['email' => 'This client does not have an email address.']);
        }

        try {
            Mail::mailer('info')->to($email)->send(new ProfilePaymentReminderMail($profile));
            AuditLog::log(
                'profile.payment_reminder_sent',
                $profile,
                [],
                [],
                'Sent payment reminder email to client.'
            );
        } catch (Throwable $e) {
            AuditLog::log(
                'profile.payment_reminder_failed',
                $profile,
                [],
                [],
                'Failed to send payment reminder email: '.$e->getMessage()
            );

            return back()->withErrors(['mail' => 'Failed to send reminder email.']);
        }

        return back()->with('success', 'Payment reminder email sent/queued successfully.');
    }

    public function remindExpiry(Profile $profile)
    {
        $this->authorize('view', $profile);

        $profile->loadMissing(['user']);

        if (! $profile->isExpiringSoon()) {
            return back()->withErrors(['profile' => 'This profile is not expiring soon.']);
        }

        $email = $profile->user?->email;
        if (! $email) {
            return back()->withErrors(['email' => 'This client does not have an email address.']);
        }

        try {
            Mail::mailer('info')->to($email)->send(new ProfileExpiryReminderMail($profile));
            AuditLog::log(
                'profile.expiry_reminder_sent',
                $profile,
                [],
                [],
                'Sent expiry reminder email to client.'
            );
        } catch (Throwable $e) {
            AuditLog::log(
                'profile.expiry_reminder_failed',
                $profile,
                [],
                [],
                'Failed to send expiry reminder email: '.$e->getMessage()
            );

            return back()->withErrors(['mail' => 'Failed to send reminder email.']);
        }

        return back()->with('success', 'Expiry reminder email sent/queued successfully.');
    }

    public function remindDraft(Profile $profile)
    {
        $this->authorize('view', $profile);

        $profile->loadMissing(['user']);

        if (! $profile->isDraft()) {
            return back()->withErrors(['profile' => 'This profile is not in draft status.']);
        }

        $email = $profile->user?->email;
        if (! $email) {
            return back()->withErrors(['email' => 'This client does not have an email address.']);
        }

        try {
            Mail::mailer('info')->to($email)->send(new ProfileDraftReminderMail($profile));
            AuditLog::log(
                'profile.draft_reminder_sent',
                $profile,
                [],
                [],
                'Sent draft reminder email to client.'
            );
        } catch (Throwable $e) {
            AuditLog::log(
                'profile.draft_reminder_failed',
                $profile,
                [],
                [],
                'Failed to send draft reminder email: '.$e->getMessage()
            );

            return back()->withErrors(['mail' => 'Failed to send reminder email.']);
        }

        return back()->with('success', 'Draft reminder email sent/queued successfully.');
    }
}
