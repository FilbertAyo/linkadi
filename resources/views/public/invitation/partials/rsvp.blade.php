@if($event->isRsvpEnabled())
    @php
        $rsvpAction = isset($inviteCode)
            ? route('invitation.short.rsvp', $inviteCode)
            : URL::signedRoute('invitation.rsvp', ['event' => $event->slug, 'guest' => $guest->uuid, 'token' => $token], now()->addYear());

        $currentStatus = $guest->rsvp?->status?->value;
        $justResponded = session('rsvp_success');
        $sampleNotice = session('rsvp_sample');
        $firstName = trim(explode(' ', trim($guest->full_name ?? ''))[0] ?? '');
    @endphp

    <section id="invite-rsvp" class="invite-section" data-invite-rsvp data-invite-reveal data-delay="2">
        <div class="text-center">
            <p class="invite-kicker">RSVP</p>
            <h2 class="mt-1 font-serif text-2xl text-gray-900 sm:text-3xl">Utakuja?</h2>
            <p class="mt-1 text-sm text-gray-500">Will you attend?</p>
        </div>

        {{-- Inline confirmation banner (in the same section, not the footer). --}}
        @if($justResponded || $sampleNotice)
            <div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-center" role="status" aria-live="polite" data-rsvp-flash>
                <p class="text-sm font-semibold text-emerald-800">
                    @if($sampleNotice)
                        {{ $sampleNotice }}
                    @else
                        {{ $firstName !== '' ? 'Asante, '.$firstName.'!' : 'Asante!' }}
                    @endif
                </p>
                @if(! $sampleNotice)
                    <p class="mt-0.5 text-xs text-emerald-700">Jibu lako limehifadhiwa · Your response has been saved.</p>
                @endif
            </div>
        @endif

        <form method="POST" action="{{ $rsvpAction }}#invite-rsvp" class="mt-5" data-rsvp-form>
            @csrf
            @if(!isset($inviteCode))
                <input type="hidden" name="guest" value="{{ $guest->uuid }}">
                <input type="hidden" name="token" value="{{ $token }}">
            @endif

            <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                @php
                    $rsvpLabels = [
                        'attending' => ['Ndio, nitakuja', 'Attending'],
                        'not_attending' => ['Hapana, siwezi', 'Not attending'],
                        'maybe' => ['Bado sijaamua', 'Maybe'],
                    ];
                @endphp
                @foreach(App\Enums\RsvpStatus::cases() as $status)
                    @php
                        $value = $status->value;
                        [$primary, $secondary] = $rsvpLabels[$value] ?? [$status->label(), $status->label()];
                        $checked = old('status') === $value || (! old('status') && $currentStatus === $value);
                    @endphp
                    <label class="rsvp-option">
                        <input type="radio" name="status" value="{{ $value }}" @checked($checked) required>
                        <span class="rsvp-label">
                            <span class="rsvp-label__primary">{{ $primary }}</span>
                            <span class="rsvp-label__secondary">{{ $secondary }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('status')<p class="mt-2 text-center text-xs text-red-500">{{ $message }}</p>@enderror

            <label for="rsvp-message" class="mt-4 block text-xs font-medium uppercase tracking-widest text-gray-500">Ujumbe (hiari) · Message (optional)</label>
            <textarea id="rsvp-message" name="message" rows="2" placeholder="Andika ujumbe mfupi kwa mwenyeji..." class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/30">{{ old('message', $guest->rsvp?->message) }}</textarea>

            <button type="submit" class="invite-btn mt-4 flex min-h-12 w-full items-center justify-center rounded-xl py-3 text-sm font-semibold">
                {{ $currentStatus ? 'Sasisha jibu · Update response' : 'Tuma jibu · Submit RSVP' }}
            </button>

            @if($currentStatus)
                <p class="mt-3 text-center text-xs text-gray-500">
                    Jibu lako la sasa: <strong class="text-gray-800">{{ $rsvpLabels[$currentStatus][0] ?? $currentStatus }}</strong>. Unaweza kubadilisha wakati wowote kabla ya siku ya tukio.
                </p>
            @endif
        </form>
    </section>
@endif
