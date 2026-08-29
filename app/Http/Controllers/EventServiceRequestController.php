<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventServiceRequest;
use App\Mail\EventServiceRequestMail;
use App\Models\EventServiceRequest;
use App\Services\BeemSmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EventServiceRequestController extends Controller
{
    public function store(StoreEventServiceRequest $request, BeemSmsService $beem): JsonResponse
    {
        $validated = $request->validated();

        $serviceRequest = EventServiceRequest::query()->create([
            'name' => $validated['name'],
            'phone' => $beem->normalizePhone($validated['phone']),
            'email' => $validated['email'] ?? null,
            'package_name' => $validated['package'],
            'ip_address' => $request->ip(),
        ]);

        $adminEmail = config('mail.admin_order_notification_email', 'info@linkadi.co.tz');

        try {
            Mail::mailer('info')
                ->to($adminEmail)
                ->send(new EventServiceRequestMail($serviceRequest));
        } catch (\Throwable $e) {
            Log::error('Failed to send event service request email', [
                'request_id' => $serviceRequest->id,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'ok' => true,
            'message' => 'We will get back to you soon.',
        ]);
    }
}
