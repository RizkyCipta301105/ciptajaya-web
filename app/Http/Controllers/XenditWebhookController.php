<?php

namespace App\Http\Controllers;

use App\Http\Requests\XenditWebhookRequest;
use App\Services\XenditService;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;

class XenditWebhookController extends Controller
{
    public function handle(XenditWebhookRequest $request, XenditService $xenditService): JsonResponse
    {
        $result = $xenditService->handleWebhook($request->all());

        AuditLogger::record('webhook.xendit_processed', [
            'outcome' => $result['outcome'],
            'order_number' => $result['order']->order_number,
            'external_id' => $request->input('external_id'),
            'invoice_id' => $request->input('id'),
        ]);

        return response()->json([
            'message' => 'OK',
            'status' => $result['outcome'],
        ]);
    }
}
