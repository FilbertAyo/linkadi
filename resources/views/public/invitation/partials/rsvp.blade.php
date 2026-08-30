@if($event->isRsvpEnabled())
    <section class="invite-section" data-invite-reveal data-delay="2">
        @if($guest->rsvp && $guest->rsvp->responded_at)
            <p class="invite-kicker text-center">Your RSVP</p>
            <div class="mt-4 text-center">
                <span class="inline-block px-4 py-2 text-sm font-medium rounded-full {{ $guest->rsvp->status->badgeColor() }}">
                    {{ $guest->rsvp->status->label() }}
                </span>
                @if($guest->rsvp->message)
                    <p class="mt-3 text-sm text-gray-600 italic">"{{ $guest->rsvp->message }}"</p>
                @endif
                <p class="mt-3 text-xs text-gray-400">Thank you — your response has been recorded.</p>
            </div>
        @else
            @php
                $rsvpAction = isset($inviteCode)
                    ? route('invitation.short.rsvp', $inviteCode)
                    : URL::signedRoute('invitation.rsvp', ['event' => $event->slug, 'guest' => $guest->uuid, 'token' => $token], now()->addYear());
            @endphp

            <form method="POST" action="{{ $rsvpAction }}">
                @csrf
                @if(!isset($inviteCode))
                    <input type="hidden" name="guest" value="{{ $guest->uuid }}">
                    <input type="hidden" name="token" value="{{ $token }}">
                @endif
                <p class="text-sm font-medium text-gray-700 mb-3 text-center">Will you attend?</p>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 mb-4">
                    @foreach(App\Enums\RsvpStatus::cases() as $status)
                    <label class="rsvp-option cursor-pointer block relative">
                        <input type="radio" name="status" value="{{ $status->value }}" @checked(old('status') === $status->value) required>
                        <span class="rsvp-label">{{ $status->label() }}</span>
                    </label>
                    @endforeach
                </div>
                @error('status')<p class="text-red-500 text-xs mb-2 text-center">{{ $message }}</p>@enderror
                <textarea name="message" rows="2" placeholder="Optional message..." class="w-full px-3 py-2 border rounded-lg text-sm mb-3">{{ old('message') }}</textarea>
                <button type="submit" class="invite-btn w-full min-h-12 py-3 rounded-xl font-medium">
                    Submit RSVP
                </button>
            </form>
        @endif
    </section>
@endif
