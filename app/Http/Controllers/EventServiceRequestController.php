<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventServiceRequest;
use App\Mail\EventServiceRequestMail;
use App\Models\EventServiceRequest;
use App\Services\AdminNotifier;
use App\Services\BeemSmsService;
use Illuminate\Http\JsonResponse;

class EventServiceRequestController extends Controller
{
    public function store(StoreEventServiceRequest $request, BeemSmsService $beem, AdminNotifier $admins): JsonResponse
    {
        $validated = $request->validated();

        $serviceRequest = EventServiceRequest::query()->create([
            'name' => $validated['name'],
            'phone' => $beem->normalizePhone($validated['phone']),
            'email' => $validated['email'] ?? null,
            'package_name' => $validated['package'],
            'ip_address' => $request->ip(),
        ]);

        $admins->send(new EventServiceRequestMail($serviceRequest));

        return response()->json([
            'ok' => true,
            'message' => 'We will get back to you soon.',
        ]);
    }
}
