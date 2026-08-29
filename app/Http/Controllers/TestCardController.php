<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTestCardRequest;
use App\Services\TestCardService;
use Illuminate\Http\JsonResponse;

class TestCardController extends Controller
{
    public function store(StoreTestCardRequest $request, TestCardService $testCards): JsonResponse
    {
        $result = $testCards->request(
            name: $request->validated('name'),
            phone: $request->validated('phone'),
            ipAddress: $request->ip(),
        );

        if ($result['ok']) {
            return response()->json([
                'ok' => true,
                'message' => $result['message'],
            ]);
        }

        $status = $result['code'] === 'unavailable' ? 503 : 422;
        $field = in_array($result['code'], ['already_sent', 'invalid_phone', 'sms_failed'], true)
            ? 'phone'
            : 'name';

        return response()->json([
            'ok' => false,
            'code' => $result['code'],
            'message' => $result['message'],
            'errors' => [
                $field => [$result['message']],
            ],
        ], $status);
    }
}
