<?php

namespace App\Http\Controllers;

use App\Http\Requests\XenditWebhookRequest;
use App\Services\XenditService;
use Illuminate\Http\JsonResponse;

class XenditWebhookController extends Controller
{
    public function handle(XenditWebhookRequest $request, XenditService $xenditService): JsonResponse
    {
        $result = $xenditService->handleWebhook($request->all());

        return response()->json([
            'message' => 'OK',
            'status' => $result['outcome'],
        ]);
    }
}
