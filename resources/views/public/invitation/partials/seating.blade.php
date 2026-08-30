@if($guest->hasAssignedTable())
    <section class="invite-section text-center" data-invite-reveal data-delay="2">
        <p class="invite-kicker">Your place</p>
        <h2 class="mt-2 font-serif text-2xl text-gray-900 sm:text-3xl">Seating</h2>
        <p class="mt-4 text-base font-medium text-gray-800 sm:text-lg">
            You are seated at {{ $guest->table->name }}@if(filled($guest->seat?->seat_number)), seat {{ $guest->seat->seat_number }}@endif
        </p>
    </section>
@endif
