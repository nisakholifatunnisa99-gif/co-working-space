<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MidtransPaymentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    public function __construct(
        private readonly MidtransPaymentService $midtransService
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $result = $this->midtransService->handleWebhook($request->all());

        if (($result['http_status'] ?? 200) >= 400) {
            return ApiResponse::error(
                code: $result['code'] ?? 'WEBHOOK_ERROR',
                message: $result['message'] ?? 'Webhook ditolak.',
                status: (int) $result['http_status']
            );
        }

        return ApiResponse::success(
            data: [
                'code' => $result['code'] ?? 'OK',
                'message' => $result['message'] ?? 'Webhook diproses.',
                'status_transaksi' => $result['status_transaksi'] ?? null,
                'nomor_invoice' => $result['nomor_invoice'] ?? null,
            ],
            status: 200
        );
    }
}
