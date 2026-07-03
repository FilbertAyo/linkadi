<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $event->title }}</title>
    <meta name="description" content="{{ $event->description ?: $event->title }}">
    @vite(['resources/css/app.css'])
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="max-w-3xl mx-auto pb-8">
        @if($event->poster_url)
            <img src="{{ $event->poster_url }}" alt="{{ $event->title }}" class="w-full max-h-80 object-cover">
        @else
            <div class="h-48 bg-brand-600 flex items-center justify-center px-4">
                <h1 class="text-white text-2xl font-serif text-center">{{ $event->display_name }}</h1>
            </div>
        @endif

        <main class="bg-white -mt-6 mx-4 rounded-xl shadow-lg p-6 relative space-y-6">
            <div class="text-center">
                <p class="text-brand-600 text-sm uppercase tracking-widest mb-2">Event Details</p>
                <h1 class="text-2xl font-bold text-gray-900">{{ $event->display_name }}</h1>
                @if($event->title && $event->title !== $event->display_name)
                    <p class="mt-1 text-gray-600">{{ $event->title }}</p>
                @endif
            </div>

            <div class="space-y-3 text-sm border-t border-b border-gray-100 py-4">
                <div class="flex justify-between gap-4">
                    <span class="text-gray-500 shrink-0">Date</span>
                    <span class="font-medium text-gray-900 text-right">{{ $event->event_date->format('l, F d, Y') }}</span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-gray-500 shrink-0">Time</span>
                    <span class="font-medium text-gray-900 text-right">{{ $event->event_date->format('h:i A') }}</span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-gray-500 shrink-0">Venue</span>
                    <span class="font-medium text-gray-900 text-right">{{ $event->venue }}</span>
                </div>
                @if($event->organizer_name)
                <div class="flex justify-between gap-4">
                    <span class="text-gray-500 shrink-0">Organizer</span>
                    <span class="font-medium text-gray-900 text-right">{{ $event->organizer_name }}</span>
                </div>
                @endif
            </div>

            @if($event->description)
            <section class="text-center">
                <p class="text-gray-700 whitespace-pre-line inline-block text-left">{{ $event->description }}</p>
            </section>
       
            @endif

            @if($event->location_map_url)
                <a href="{{ $event->location_map_url }}" target="_blank" class="block w-full text-center py-3 bg-brand-600 text-white rounded-lg font-medium hover:bg-brand-700 transition-colors">Get Directions</a>
            @endif

            @if($event->contact_phones && count($event->contact_phones) > 0)
            <div class="flex flex-wrap gap-2 justify-center">
                @foreach($event->contact_phones as $phone)
                <a href="tel:{{ $phone }}" class="inline-flex items-center px-3 py-1.5 text-sm font-medium text-brand-600 bg-brand-50 rounded-lg hover:bg-brand-100 transition-colors">{{ $phone }}</a>
                @endforeach
            </div>
            @endif

            @if($event->story?->couple_story)
            <section class="border-t border-gray-100 pt-6">
                <h2 class="text-lg font-bold text-gray-900 mb-3">Our Story</h2>
                <p class="text-gray-700 whitespace-pre-line">{{ $event->story->couple_story }}</p>
            </section>
            @endif

            @if($event->story?->timeline)
            <section class="border-t border-gray-100 pt-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Timeline</h2>
                <div class="space-y-4">
                    @foreach($event->story->timeline as $item)
                    @if(!empty($item['title']) || !empty($item['description']))
                    <div class="border-l-4 border-brand-600 pl-4">
                        @if(!empty($item['year']))
                        <p class="text-sm text-brand-600 font-medium">{{ $item['year'] }}</p>
                        @endif
                        @if(!empty($item['title']))
                        <p class="font-semibold text-gray-900">{{ $item['title'] }}</p>
                        @endif
                        @if(!empty($item['description']))
                        <p class="text-gray-600 text-sm">{{ $item['description'] }}</p>
                        @endif
                    </div>
                    @endif
                    @endforeach
                </div>
            </section>
            @endif

            @if($event->story?->program_schedule)
            <section class="border-t border-gray-100 pt-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Program</h2>
                <div class="divide-y divide-gray-100">
                    @foreach($event->story->program_schedule as $item)
                    @if(!empty($item['time']) || !empty($item['activity']))
                    <div class="flex justify-between gap-4 py-2 text-sm">
                        <span class="font-medium text-gray-900 shrink-0">{{ $item['time'] ?? '' }}</span>
                        <span class="text-gray-600 text-right">{{ $item['activity'] ?? '' }}</span>
                    </div>
                    @endif
                    @endforeach
                </div>
            </section>
            @endif

            @if($event->galleries->isNotEmpty())
            <section class="border-t border-gray-100 pt-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Gallery</h2>
                <div class="grid grid-cols-2 gap-2">
                    @foreach($event->galleries as $photo)
                        <img src="{{ $photo->image_url }}" alt="{{ $photo->caption }}" class="rounded-lg h-32 w-full object-cover">
                    @endforeach
                </div>
            </section>
            @endif

            @if($event->giftRegistryItems->isNotEmpty())
            <section class="border-t border-gray-100 pt-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Gift Registry</h2>
                <div class="space-y-3">
                    @foreach($event->giftRegistryItems as $item)
                    <div class="flex justify-between items-center py-2 border-b border-gray-100 last:border-0">
                        <div>
                            <p class="font-medium text-gray-900">{{ $item->name }}</p>
                            @if($item->description)<p class="text-sm text-gray-500">{{ $item->description }}</p>@endif
                        </div>
                        <div class="text-right">
                            @if($item->price)<p class="text-sm font-medium text-gray-900">TZS {{ number_format($item->price, 0) }}</p>@endif
                            @if($item->is_purchased)
                                <span class="text-xs text-green-600">Reserved</span>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </section>
            @endif
        </main>

        <p class="text-center text-xs text-gray-400 py-6">Powered by <a href="https://linkadi.co.tz" target="_blank" class="underline text-brand-600 hover:text-brand-800">Linkadi</a></p>
    </div>
</body>
</html>
