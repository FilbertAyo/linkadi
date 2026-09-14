<x-admin-layout>
    <div class="pt-6">
        <div class="mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Profile Details</h1>
                <p class="text-gray-600 dark:text-gray-400 mt-2">View profile information and activity</p>
            </div>

            <div class="flex gap-2 flex-wrap">
                @can('update', $profile)
                    <a href="{{ route('admin.profiles.edit', $profile) }}" class="landing-btn-primary px-4 py-2">
                        Edit Profile
                    </a>
                @endcan

                @if($profile->user?->email && $profile->isPendingPayment())
                    <form method="POST" action="{{ route('admin.profiles.remind-payment', $profile) }}" class="m-0">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-amber-600 text-white rounded-lg hover:bg-amber-700 whitespace-nowrap">
                        Payment Reminder
                        </button>
                    </form>
                @endif

                @if($profile->user?->email && $profile->isExpiringSoon())
                    <form method="POST" action="{{ route('admin.profiles.remind-expiry', $profile) }}" class="m-0">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 whitespace-nowrap">
                        Expiry Reminder
                        </button>
                    </form>
                @endif

                @if($profile->user?->email && $profile->isDraft())
                    <form method="POST" action="{{ route('admin.profiles.remind-draft', $profile) }}" class="m-0">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-amber-600 text-white rounded-lg hover:bg-sky-700 whitespace-nowrap">
                         Draft Reminder
                        </button>
                    </form>
                @endif

                <a href="{{ route('admin.profiles.index') }}" class="landing-btn-secondary px-4 py-2">
                    Back to List
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Profile Information -->
            <div class="lg:col-span-2 space-y-6">
                <div class="landing-card p-6">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-4">Profile Information</h2>

                    <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Display type</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $profile->display_mode_label }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Title</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $profile->title ?? 'N/A' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">URL name</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $profile->slug }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">{{ $profile->displaysCompanyOnly() ? 'Company name' : 'Company' }}</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $profile->displaysCompanyOnly() ? ($profile->business_name ?? 'N/A') : ($profile->company ?? 'N/A') }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Email</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $profile->email ?? 'N/A' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Phone</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $profile->phone ?? 'N/A' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Website</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                @if($profile->website)
                                    <a href="{{ $profile->website }}" target="_blank" class="text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300">
                                        {{ $profile->website }}
                                    </a>
                                @else
                                    N/A
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Status</dt>
                            <dd class="mt-1">
                                <span class="px-2 py-1 text-xs font-medium rounded-full {{ $profile->is_public ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                                    {{ $profile->is_public ? 'Public' : 'Private' }}
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Public URL</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                <a href="{{ $profile->public_url }}" target="_blank" class="text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300">
                                    {{ $profile->public_url }}
                                </a>
                            </dd>
                        </div>

                        @if($profile->bio)
                            <div class="sm:col-span-2">
                                <dt class="text-sm font-medium text-gray-500">Bio</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ $profile->bio }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>

                @if($profile->socialLinks->count() > 0)
                    <div class="landing-card p-6">
                        <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-4">
                            Social Links ({{ $profile->socialLinks->count() }})
                        </h2>

                        <div class="space-y-2">
                            @foreach($profile->socialLinks as $link)
                                <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-neutral-900 rounded-lg">
                                    <div>
                                        <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $link->platform }}</p>
                                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $link->url }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- User Info & Audit Logs -->
            <div class="space-y-6">
                @include('admin.profiles.partials.nfc-write-card', [
                    'profileUrl' => url(route('admin.profiles.show', $profile))
                ])

                <div class="landing-card p-6">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-4">User Information</h2>
                    <dl class="space-y-3">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Name</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $profile->user->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Email</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $profile->user->email }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Created</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $profile->created_at->format('M d, Y') }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="landing-card p-6">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-4">Recent Activity</h2>

                    <div class="space-y-4">
                        @forelse($auditLogs as $log)
                            <div class="border-l-4 border-indigo-500 pl-4">
                                <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $log->action }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $log->created_at->diffForHumans() }}</p>
                                @if($log->description)
                                    <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">{{ $log->description }}</p>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-gray-500 dark:text-gray-400">No activity recorded</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>

