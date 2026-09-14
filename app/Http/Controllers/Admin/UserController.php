<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\User;
use App\Rules\ValidPhoneNumber;
use App\Services\CustomerAuthService;
use App\Services\PhoneNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Display a listing of admin and moderator users.
     */
    public function adminsIndex(Request $request)
    {
        $this->authorize('viewAny', User::class);

        $query = User::with('roles')->whereHas('roles', function ($q) {
            $q->whereIn('name', ['admin', 'moderator']);
        });

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by role
        if ($request->has('role') && $request->role && in_array($request->role, ['admin', 'moderator'])) {
            $query->role($request->role);
        }

        $admins = $query->latest()->paginate(15)->withQueryString();
        $roles = Role::whereIn('name', ['admin', 'moderator'])->get();
        $emailOtpEnabled = AppSetting::isAdminEmailOtpEnabled();
        $canManageEmailOtp = $request->user()?->hasRole('admin') ?? false;

        return view('admin.admins.index', compact('admins', 'roles', 'emailOtpEnabled', 'canManageEmailOtp'));
    }

    public function updateEmailOtp(Request $request)
    {
        abort_unless($request->user()?->hasRole('admin'), 403);

        $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $enabled = $request->boolean('enabled');
        $previouslyEnabled = AppSetting::isAdminEmailOtpEnabled();

        AppSetting::setAdminEmailOtpEnabled($enabled, $request->user()->id);

        AuditLog::log(
            'admin.email_otp.updated',
            null,
            ['enabled' => $previouslyEnabled],
            ['enabled' => $enabled],
            $enabled
                ? 'Admin email OTP verification turned on'
                : 'Admin email OTP verification turned off'
        );

        return redirect()->route('admin.admins.index')
            ->with('success', $enabled
                ? 'Email OTP verification is on. Admins must enter a code from email after signing in.'
                : 'Email OTP verification is off. Admins can sign in with email and password only.');
    }

    /**
     * Display a listing of client users.
     */
    public function clientsIndex(Request $request)
    {
        $this->authorize('viewAny', User::class);

        $query = User::with('roles')->where(function ($q) {
            $q->whereHas('roles', function ($roleQ) {
                $roleQ->where('name', 'client');
            })->orWhereDoesntHave('roles');
        });

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $clients = $query->latest()->paginate(15)->withQueryString();
        $clientRole = Role::where('name', 'client')->first();

        return view('admin.clients.index', compact('clients', 'clientRole'));
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);

        // Separate queries for admin/moderator and clients
        $adminModeratorQuery = User::with('roles')->whereHas('roles', function ($q) {
            $q->whereIn('name', ['admin', 'moderator']);
        });

        $clientQuery = User::with('roles')->where(function ($q) {
            $q->whereHas('roles', function ($roleQ) {
                $roleQ->where('name', 'client');
            })->orWhereDoesntHave('roles');
        });

        // Search functionality for admin/moderator
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $adminModeratorQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Search functionality for clients
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $clientQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by role for admin/moderator
        if ($request->has('role') && $request->role && in_array($request->role, ['admin', 'moderator'])) {
            $adminModeratorQuery->role($request->role);
        }

        // Filter by role for clients
        if ($request->has('role') && $request->role && $request->role === 'client') {
            $clientQuery->whereHas('roles', function ($q) {
                $q->where('name', 'client');
            });
        }

        $adminModerators = $adminModeratorQuery->latest()->paginate(15, ['*'], 'admin_page')->withQueryString();
        $clients = $clientQuery->latest()->paginate(15, ['*'], 'client_page')->withQueryString();
        $roles = Role::all();

        return view('admin.users.index', compact('adminModerators', 'clients', 'roles'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->authorize('create', User::class);

        $roles = Role::all();

        return view('admin.users.create', compact('roles'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->authorize('create', User::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['exists:roles,id'],
            'redirect_to' => ['nullable', 'string', 'max:2048'],
        ]);

        $oldValues = [];
        $newValues = $validated;
        unset($newValues['password']); // Don't log password
        $newValues['password'] = '[HIDDEN]';

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        // Assign roles
        if ($request->has('roles')) {
            $roleIds = $request->input('roles');
            $roles = Role::whereIn('id', $roleIds)->pluck('name')->toArray();
            $user->assignRole($roles);
            $newValues['roles'] = $roles;
        }

        // Audit log
        AuditLog::log('user.created', $user, $oldValues, $newValues, 'User created by admin');

        $redirectTo = $request->input('redirect_to');
        $appUrl = rtrim(config('app.url'), '/');
        if ($redirectTo && is_string($redirectTo) && ! str_contains($redirectTo, "\n")) {
            if (str_starts_with($redirectTo, '/') || str_starts_with($redirectTo, $appUrl)) {
                return redirect()->to($redirectTo)->with('success', 'User created successfully.');
            }
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'User created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        $this->authorize('view', $user);

        $user->load(['roles', 'profile', 'profile.socialLinks']);
        $auditLogs = AuditLog::where('model_type', User::class)
            ->where('model_id', $user->id)
            ->with('user')
            ->latest()
            ->take(20)
            ->get();

        return view('admin.users.show', compact('user', 'auditLogs'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user)
    {
        $this->authorize('update', $user);

        $user->load('roles');

        if ($this->isClientOnlyUser($user)) {
            return redirect()->route('admin.clients.index', ['edit' => $user->id]);
        }

        $roles = Role::whereIn('name', ['admin', 'moderator'])->get();

        return view('admin.users.edit', compact('user', 'roles'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user, PhoneNumberService $phones, CustomerAuthService $customers)
    {
        $this->authorize('update', $user);

        $oldValues = $user->only(['name', 'email', 'phone']);
        $oldRoles = $user->roles->pluck('name')->toArray();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20', new ValidPhoneNumber],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['exists:roles,id'],
            'redirect_to' => ['nullable', 'string', 'max:2048'],
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if ($request->filled('phone')) {
            $normalized = $phones->normalize($validated['phone']);

            if ($customers->phoneIsTaken((string) $normalized, $user->id)) {
                return back()
                    ->withErrors(['phone' => 'This phone number is already associated with another account.'])
                    ->withInput();
            }

            $user->phone = $normalized;
            $user->phone_verified_at = now();
        }

        if ($request->filled('password')) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        // Update roles
        if ($this->isClientOnlyUser($user)) {
            $user->syncRoles(['client']);
        } elseif ($request->has('roles')) {
            $roleIds = $request->input('roles');
            $roles = Role::whereIn('id', $roleIds)->pluck('name')->toArray();
            $user->syncRoles($roles);
        } else {
            $user->syncRoles([]);
        }

        $newValues = $user->only(['name', 'email', 'phone']);
        $newRoles = $user->fresh()->roles->pluck('name')->toArray();
        $newValues['roles'] = $newRoles;
        $oldValues['roles'] = $oldRoles;

        // Audit log
        AuditLog::log('user.updated', $user, $oldValues, $newValues, 'User updated by admin');

        $redirectTo = $request->input('redirect_to');
        $appUrl = rtrim(config('app.url'), '/');
        if ($redirectTo && is_string($redirectTo) && ! str_contains($redirectTo, "\n")) {
            if (str_starts_with($redirectTo, '/') || str_starts_with($redirectTo, $appUrl)) {
                return redirect()->to($redirectTo)->with('success', 'User updated successfully.');
            }
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'User updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        $this->authorize('delete', $user);

        // Prevent self-deletion
        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'You cannot delete your own account.');
        }

        $oldValues = $user->only(['name', 'email', 'id']);
        $oldRoles = $user->roles->pluck('name')->toArray();
        $oldValues['roles'] = $oldRoles;

        $userEmail = $user->email;
        $user->delete();

        // Audit log
        AuditLog::log('user.deleted', null, $oldValues, [], "User {$userEmail} deleted by admin");

        return redirect()->route('admin.users.index')
            ->with('success', 'User deleted successfully.');
    }

    private function isClientOnlyUser(User $user): bool
    {
        return ! $user->hasAnyRole(['admin', 'moderator']);
    }
}
