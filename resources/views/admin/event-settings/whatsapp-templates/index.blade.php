<x-admin-layout>
    <div class="pt-6">
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">WhatsApp Templates</h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Approved Meta templates from Twilio. Event pages can only select from this list.
            </p>
        </div>

        @if(session('success'))
            <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                {{ session('success') }}
            </div>
        @endif

        <div class="mb-6 landing-card p-6">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Add approved template</h2>
            <p class="mt-1 text-xs text-gray-500">
                For a personalized guest poster, Media URL in Twilio must be
                <code class="text-xs">https://www.linkadi.co.tz/@{{8}}</code>
                with sample <code class="text-xs">images/og-image.png</code>. The current static logo template cannot change its image.
            </p>
            <form method="POST" action="{{ route('admin.event-settings.whatsapp-templates.store') }}" class="mt-4 grid gap-4 md:grid-cols-2">
                @csrf
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600">Label</label>
                    <input name="label" value="{{ old('label') }}" required class="w-full rounded-lg border px-3 py-2 text-sm" placeholder="Event invitation">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600">Twilio name</label>
                    <input name="name" value="{{ old('name') }}" required class="w-full rounded-lg border px-3 py-2 text-sm font-mono" placeholder="event_invite_v2">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600">Kind</label>
                    <select name="kind" class="w-full rounded-lg border px-3 py-2 text-sm">
                        <option value="invite_link" @selected(old('kind', 'invite_link') === 'invite_link')>Invite with link</option>
                        <option value="invite_rsvp" @selected(old('kind') === 'invite_rsvp')>Invite with RSVP replies</option>
                        <option value="contribution" @selected(old('kind') === 'contribution')>Contribution pledge</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600">Content SID</label>
                    <input name="content_sid" value="{{ old('content_sid') }}" required class="w-full rounded-lg border px-3 py-2 text-sm font-mono" placeholder="HXxxxxxxxx">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Language</label>
                        <input name="language" value="{{ old('language', 'sw') }}" required class="w-full rounded-lg border px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Category</label>
                        <select name="category" class="w-full rounded-lg border px-3 py-2 text-sm">
                            <option value="marketing" @selected(old('category', 'marketing') === 'marketing')>Marketing</option>
                            <option value="utility" @selected(old('category') === 'utility')>Utility</option>
                            <option value="authentication" @selected(old('category') === 'authentication')>Authentication</option>
                        </select>
                    </div>
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-gray-600">Approved body</label>
                    <textarea name="body" rows="6" required class="w-full rounded-lg border px-3 py-2 text-sm font-mono">{{ old('body') }}</textarea>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600">Header image URL</label>
                    <input name="media_url" value="{{ old('media_url') }}" class="w-full rounded-lg border px-3 py-2 text-sm font-mono" placeholder="https://www.linkadi.co.tz/@{{8}}">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600">Button text</label>
                    <input name="button_text" value="{{ old('button_text', 'Angalia mwaliko') }}" class="w-full rounded-lg border px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2 flex items-center justify-between">
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))>
                        Active — events can select this template
                    </label>
                    <button type="submit" class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">Save template</button>
                </div>
                @if($errors->any())
                    <div class="md:col-span-2 text-sm text-red-600">
                        {{ $errors->first() }}
                    </div>
                @endif
            </form>
        </div>

        <div class="landing-card overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-neutral-800">
                <thead class="bg-gray-50 dark:bg-neutral-900">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Template</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">SID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-neutral-800">
                    @forelse($templates as $template)
                        <tr>
                            <td class="px-6 py-4 align-top">
                                <form method="POST" action="{{ route('admin.event-settings.whatsapp-templates.update', $template) }}" class="space-y-2">
                                    @csrf
                                    @method('PUT')
                                    <input name="label" value="{{ old('label_'.$template->id, $template->label) }}" class="w-full rounded border px-2 py-1 text-sm font-medium">
                                    <input name="name" value="{{ $template->name }}" class="w-full rounded border px-2 py-1 font-mono text-xs text-gray-500">
                                    <p class="text-xs text-gray-400">{{ str_replace('_', ' ', $template->kind ?? 'invite_link') }}</p>
                                    <input name="content_sid" value="{{ $template->content_sid }}" required class="w-full rounded border px-2 py-1 font-mono text-xs" placeholder="HX Content SID">
                                    <input type="hidden" name="language" value="{{ $template->language }}">
                                    <input type="hidden" name="category" value="{{ $template->category }}">
                                    <textarea name="body" rows="5" class="w-full rounded border px-2 py-1 font-mono text-xs">{{ $template->body }}</textarea>
                                    <input name="media_url" value="{{ $template->media_url }}" class="w-full rounded border px-2 py-1 text-xs" placeholder="Header image URL">
                                    <input name="button_text" value="{{ $template->button_text }}" class="w-full rounded border px-2 py-1 text-xs" placeholder="Button text">
                                    <label class="flex items-center gap-2 text-xs text-gray-600">
                                        <input type="checkbox" name="is_active" value="1" @checked($template->is_active)>
                                        Active
                                    </label>
                                    <button type="submit" class="text-xs font-medium text-brand-600 hover:underline">Update</button>
                                </form>
                            </td>
                            <td class="px-6 py-4 align-top font-mono text-xs text-gray-500">{{ $template->content_sid ?: 'SID not set' }}</td>
                            <td class="px-6 py-4 align-top text-sm">
                                <span class="{{ $template->is_active ? 'text-emerald-700' : 'text-gray-400' }}">
                                    {{ $template->is_active ? 'Active' : 'Inactive' }}
                                </span>
                                <p class="mt-1 text-xs text-gray-400">{{ ucfirst($template->category) }} · {{ $template->language }}</p>
                            </td>
                            <td class="px-6 py-4 align-top text-right">
                                <form method="POST" action="{{ route('admin.event-settings.whatsapp-templates.destroy', $template) }}" onsubmit="return confirm('Remove this template? Events using it will need another selection.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-red-600 hover:underline">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-8 text-center text-sm text-gray-500">No templates yet. Add the approved Twilio Content SID above.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin-layout>
