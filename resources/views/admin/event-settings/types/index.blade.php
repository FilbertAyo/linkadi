<x-admin-layout>
    @php
        $editingSlug = old('event_type_slug');
        $editingType = $editingSlug ? $eventTypes->firstWhere('slug', $editingSlug) : null;
    @endphp

    <div class="pt-6">
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Event Types</h1>
          
        </div>

        <div class="landing-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-neutral-800">
                    <thead class="bg-gray-50 dark:bg-neutral-900">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Emblem</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Form</th>
                            <th class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-neutral-800">
                        @forelse($eventTypes as $type)
                            <tr
                                class="hover:bg-gray-50 dark:hover:bg-neutral-900"
                                data-slug="{{ $type->slug }}"
                                data-name="{{ e($type->name) }}"
                                data-committee-label="{{ e($type->committee_label) }}"
                                data-icon-url="{{ $type->invite_icon_url }}"
                                data-has-custom-icon="{{ $type->invite_icon_path ? '1' : '0' }}"
                            >
                                <td class="px-6 py-4">
                                    <img src="{{ $type->invite_icon_url }}" alt="" class="h-12 w-12 object-contain">
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900 dark:text-white">{{ $type->name }}</div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">
                                    @if($type->requires_couple)
                                        Couple names
                                    @elseif($type->requires_person)
                                        {{ $type->person_label }}
                                    @else
                                        {{ $type->person_label }} (optional)
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right text-sm">
                                    <button type="button" class="edit-event-type text-brand-600 hover:text-brand-800">Edit</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-gray-500">No event types found. Run the event type seeder.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <x-modal name="edit-event-type" maxWidth="lg" :show="$errors->any() && old('event_type_slug')">
        <div class="p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 id="edit-event-type-title" class="text-xl font-bold text-gray-900 dark:text-white">
                    {{ $editingType ? 'Edit '.$editingType->name : 'Edit event type' }}
                </h2>
                <button type="button" x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: 'edit-event-type' }))" class="text-gray-400 hover:text-gray-600">
                    <span class="sr-only">Close</span>
                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                </button>
            </div>
            <form
                id="edit-event-type-form"
                method="POST"
                action="{{ $editingType ? route('admin.event-settings.types.update', $editingType) : '#' }}"
                enctype="multipart/form-data"
            >
                @csrf
                @method('PUT')
                <input type="hidden" name="event_type_slug" id="event_type_slug" value="{{ old('event_type_slug') }}">
                <div class="space-y-4">
                    <div>
                        <label for="event-type-name" class="mb-1 block text-sm font-medium text-gray-700">Name</label>
                        <input
                            type="text"
                            id="event-type-name"
                            name="name"
                            value="{{ old('name') }}"
                            required
                            class="w-full rounded-lg border border-gray-200 bg-white px-4 py-2 text-gray-900 focus:ring-2 focus:ring-brand-500"
                        >
                        @error('name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="event-type-committee-label" class="mb-1 block text-sm font-medium text-gray-700">Committee label</label>
                        <input
                            type="text"
                            id="event-type-committee-label"
                            name="committee_label"
                            value="{{ old('committee_label', $editingType?->committee_label) }}"
                            required
                            class="w-full rounded-lg border border-gray-200 bg-white px-4 py-2 text-gray-900 focus:ring-2 focus:ring-brand-500"
                        >
                        <p class="mt-1 text-xs text-gray-500">Shown on invitations, for example Wedding Committee or Send-Off Committee.</p>
                        @error('committee_label')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">Invitation emblem</label>
                        <p class="mb-2 text-xs text-gray-500">SVG with a transparent background. Shown on invitations for this event type.</p>
                        <img
                            id="event-type-emblem-preview"
                            src="{{ $editingType?->invite_icon_url }}"
                            alt=""
                            class="mb-2 h-16 w-16 object-contain {{ $editingType ? '' : 'hidden' }}"
                        >
                        <input type="file" name="invite_icon" id="event-type-invite-icon" accept=".svg,image/svg+xml" class="w-full text-sm">
                        @error('invite_icon')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <label id="remove-emblem-wrap" class="mt-2 {{ $editingType?->invite_icon_path ? 'flex' : 'hidden' }} items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="remove_invite_icon" id="remove_invite_icon" value="1" {{ old('remove_invite_icon') ? 'checked' : '' }}>
                            Remove custom emblem (use default)
                        </label>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: 'edit-event-type' }))" class="rounded-lg bg-gray-200 px-4 py-2 text-gray-800 hover:bg-gray-300">
                        Cancel
                    </button>
                    <button type="submit" class="landing-btn-primary px-4 py-2">
                        Save
                    </button>
                </div>
            </form>
        </div>
    </x-modal>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var updateUrlBase = "{{ url('admin/event-settings/types') }}";
        var form = document.getElementById('edit-event-type-form');
        var title = document.getElementById('edit-event-type-title');
        var slugInput = document.getElementById('event_type_slug');
        var nameInput = document.getElementById('event-type-name');
        var committeeLabelInput = document.getElementById('event-type-committee-label');
        var preview = document.getElementById('event-type-emblem-preview');
        var fileInput = document.getElementById('event-type-invite-icon');
        var removeWrap = document.getElementById('remove-emblem-wrap');
        var removeInput = document.getElementById('remove_invite_icon');

        document.querySelectorAll('.edit-event-type').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var tr = this.closest('tr');
                if (!tr || !form) return;

                var slug = tr.getAttribute('data-slug');
                var name = tr.getAttribute('data-name') || '';
                var committeeLabel = tr.getAttribute('data-committee-label') || '';
                var iconUrl = tr.getAttribute('data-icon-url') || '';
                var hasCustom = tr.getAttribute('data-has-custom-icon') === '1';
                if (!slug) return;

                form.action = updateUrlBase + '/' + slug;
                slugInput.value = slug;
                nameInput.value = name;
                if (committeeLabelInput) committeeLabelInput.value = committeeLabel;
                title.textContent = 'Edit ' + name;
                fileInput.value = '';
                if (removeInput) removeInput.checked = false;

                if (iconUrl) {
                    preview.src = iconUrl;
                    preview.classList.remove('hidden');
                } else {
                    preview.removeAttribute('src');
                    preview.classList.add('hidden');
                }

                if (hasCustom) {
                    removeWrap.classList.remove('hidden');
                    removeWrap.classList.add('flex');
                } else {
                    removeWrap.classList.add('hidden');
                    removeWrap.classList.remove('flex');
                }

                window.dispatchEvent(new CustomEvent('open-modal', { detail: 'edit-event-type' }));
            });
        });
    });
    </script>
</x-admin-layout>
