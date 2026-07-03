<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $event->title }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-gray-50">
    <header class="bg-gradient-to-br from-brand-600 to-brand-800 text-white py-16 px-4 text-center">
        @if($event->poster_url)
            <img src="{{ $event->poster_url }}" alt="" class="w-32 h-32 rounded-full object-cover mx-auto mb-4 border-4 border-white">
        @endif
        <h1 class="text-3xl font-bold">{{ $event->display_name }}</h1>
        <p class="mt-2 opacity-90">{{ $event->event_date->format('F d, Y') }} · {{ $event->venue }}</p>
    </header>

    <main class="max-w-3xl mx-auto px-4 py-8 space-y-8">
        @if($event->story?->couple_story)
        <section class="bg-white rounded-xl shadow p-6">
            <h2 class="text-xl font-bold mb-4">Our Story</h2>
            <p class="text-gray-700 whitespace-pre-line">{{ $event->story->couple_story }}</p>
        </section>
        @endif

        @if($event->story?->timeline)
        <section class="bg-white rounded-xl shadow p-6">
            <h2 class="text-xl font-bold mb-4">Timeline</h2>
            <div class="space-y-4">
                @foreach($event->story->timeline as $item)
                <div class="border-l-4 border-brand-600 pl-4">
                    <p class="text-sm text-brand-600 font-medium">{{ $item['year'] ?? '' }}</p>
                    <p class="font-semibold">{{ $item['title'] ?? '' }}</p>
                    <p class="text-gray-600 text-sm">{{ $item['description'] ?? '' }}</p>
                </div>
                @endforeach
            </div>
        </section>
        @endif

        @if($event->story?->program_schedule)
        <section class="bg-white rounded-xl shadow p-6">
            <h2 class="text-xl font-bold mb-4">Program</h2>
            @foreach($event->story->program_schedule as $item)
            <div class="flex justify-between py-2 border-b border-gray-100 text-sm">
                <span class="font-medium">{{ $item['time'] ?? '' }}</span>
                <span class="text-gray-600">{{ $item['activity'] ?? '' }}</span>
            </div>
            @endforeach
        </section>
        @endif

        @if($event->galleries->isNotEmpty())
        <section class="bg-white rounded-xl shadow p-6">
            <h2 class="text-xl font-bold mb-4">Gallery</h2>
            <div class="grid grid-cols-2 gap-2">
                @foreach($event->galleries as $photo)
                    <img src="{{ $photo->image_url }}" alt="{{ $photo->caption }}" class="rounded-lg h-32 w-full object-cover">
                @endforeach
            </div>
        </section>
        @endif

        @if($event->giftRegistryItems->isNotEmpty())
        <section class="bg-white rounded-xl shadow p-6">
            <h2 class="text-xl font-bold mb-4">Gift Registry</h2>
            <div class="space-y-3">
                @foreach($event->giftRegistryItems as $item)
                <div class="flex justify-between items-center py-2 border-b border-gray-100">
                    <div>
                        <p class="font-medium">{{ $item->name }}</p>
                        @if($item->description)<p class="text-sm text-gray-500">{{ $item->description }}</p>@endif
                    </div>
                    <div class="text-right">
                        @if($item->price)<p class="text-sm font-medium">TZS {{ number_format($item->price, 0) }}</p>@endif
                        @if($item->is_purchased)
                            <span class="text-xs text-green-600">Reserved</span>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </section>
        @endif

        @if($event->location_map_url)
        <a href="{{ $event->location_map_url }}" target="_blank" class="block text-center py-4 bg-brand-600 text-white rounded-xl font-medium">Get Directions</a>
        @endif
    </main>
</body>
</html>
