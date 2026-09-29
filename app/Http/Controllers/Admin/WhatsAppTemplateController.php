<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WhatsAppTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WhatsAppTemplateController extends Controller
{
    public function index(): View
    {
        $this->ensurePlatformStaff();

        $templates = WhatsAppTemplate::query()->orderBy('label')->get();

        return view('admin.event-settings.whatsapp-templates.index', compact('templates'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensurePlatformStaff();

        $validated = $this->validated($request);
        $validated['variable_map'] = WhatsAppTemplate::variableMapForKind($validated['kind']);
        $validated['buttons'] = WhatsAppTemplate::defaultButtonsForKind($validated['kind']);
        $validated['is_active'] = $request->boolean('is_active');

        WhatsAppTemplate::query()->create($validated);

        return back()->with('success', 'WhatsApp template added.');
    }

    public function update(Request $request, WhatsAppTemplate $whatsappTemplate): RedirectResponse
    {
        $this->ensurePlatformStaff();

        $validated = $this->validated($request, $whatsappTemplate);
        $validated['is_active'] = $request->boolean('is_active');

        $whatsappTemplate->update($validated);

        return back()->with('success', 'WhatsApp template updated.');
    }

    public function destroy(WhatsAppTemplate $whatsappTemplate): RedirectResponse
    {
        $this->ensurePlatformStaff();

        $whatsappTemplate->delete();

        return back()->with('success', 'WhatsApp template removed.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, ?WhatsAppTemplate $template = null): array
    {
        return $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'kind' => [$template ? 'nullable' : 'required', 'in:invite_link,invite_rsvp,contribution'],
            'name' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9_]+$/', Rule::unique('whatsapp_templates', 'name')->ignore($template)],
            'content_sid' => ['required', 'string', 'max:64', 'regex:/^HX[A-Za-z0-9]+$/', Rule::unique('whatsapp_templates', 'content_sid')->ignore($template)],
            'language' => ['required', 'string', 'max:16'],
            'category' => ['required', 'in:marketing,utility,authentication'],
            'body' => ['required', 'string', 'max:2000'],
            'media_url' => ['nullable', 'string', 'max:500'],
            'button_text' => ['nullable', 'string', 'max:25'],
        ]);
    }

    protected function ensurePlatformStaff(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->isPlatformStaff(), 403);
    }
}
