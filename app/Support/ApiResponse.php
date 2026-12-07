<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class ApiResponse
{
    public static function success(
        mixed $data = null,
        array $meta = [],
        int $status = 200
    ): JsonResponse {
        return response()->json([
            'data' => $data,
            'meta' => (object) $meta,
        ], $status);
    }

    public static function error(
        string $code,
        string $message,
        int $status = 400,
        array $fields = [],
        ?string $requestId = null
    ): JsonResponse {
        $resolvedRequestId = $requestId
            ?? request()?->headers?->get('X-Request-Id')
            ?? (string) Str::uuid();

        return response()->json([
            'error' => [
                'code' => $code,
                'message' => $message,
                'fields' => (object) $fields,
                'request_id' => $resolvedRequestId,
            ],
        ], $status);
    }
}
