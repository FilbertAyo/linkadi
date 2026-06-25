<x-admin-layout>
    <div class="pt-6">
        @include('admin.events.partials.nav', ['event' => $event, 'active' => 'qr'])

        <div class="mb-6 flex justify-between items-center flex-wrap gap-3">
            <h1 class="text-2xl font-bold text-gray-900">QR Codes & Invitations</h1>
            <form method="POST" action="{{ route('admin.events.qr.generate-all', $event) }}" class="flex gap-2">
                @csrf
                <button type="submit" class="px-4 py-2 bg-brand-600 text-white rounded-lg">Generate Missing QR</button>
                <button type="submit" name="regenerate" value="1" class="px-4 py-2 bg-gray-600 text-white rounded-lg">Regenerate All</button>
            </form>
        </div>

        <div class="bg-white shadow rounded-lg border overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Guest</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">QR</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach($guests as $guest)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="text-sm font-medium">{{ $guest->full_name }}</div>
                            <div class="text-xs text-gray-500">{{ $guest->guest_code }}</div>
                        </td>
                        <td class="px-4 py-3">
                            @if($guest->qrCode?->qr_image_path)
                                <img src="{{ asset('storage/' . $guest->qrCode->qr_image_path) }}" alt="QR" class="h-16 w-16">
                            @else
                                <span class="text-gray-400 text-sm">Not generated</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right text-sm space-x-2">
                            @if($guest->qrCode)
                                <a href="{{ route('admin.events.qr.download', [$event, $guest]) }}" class="text-brand-600">Download</a>
                            @endif
                            <button type="button" onclick="shareInvitation('{{ route('admin.events.qr.share', [$event, $guest]) }}')" class="text-green-600">Share</button>
                            <form method="POST" action="{{ route('admin.events.qr.generate', [$event, $guest]) }}" class="inline">@csrf<button type="submit" class="text-gray-600">Regenerate</button></form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="p-4">{{ $guests->links() }}</div>
        </div>
    </div>

    <script>
    async function shareInvitation(url) {
        const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }});
        const data = await res.json();
        if (data.invitation_url) {
            await navigator.clipboard.writeText(data.invitation_url);
            alert('Invitation link copied! WhatsApp: ' + (data.whatsapp || 'N/A'));
        }
    }
    </script>
</x-admin-layout>
