<?php

namespace App\Http\Responses;

use App\Support\ErrorCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

/**
 * The standard envelope shared with the app:
 * `{ success, data, meta{requestId,timestamp}, error{code,message,details[]} }`.
 */
class ApiResponse
{
    public static function ok(mixed $data = null, int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => self::meta(),
        ], $status);
    }

    /**
     * @param  array<int, array{field: string, message: string}>  $details
     */
    public static function error(ErrorCode $code, int $status, string $message = '', array $details = []): JsonResponse
    {
        return response()->json([
            'success' => false,
            'data' => null,
            'meta' => self::meta(),
            'error' => [
                'code' => $code->value,
                'message' => $message ?: $code->value,
                'details' => $details,
            ],
        ], $status);
    }

    /**
     * @return array{requestId: string, timestamp: string}
     */
    private static function meta(): array
    {
        return [
            'requestId' => request()->header('X-Request-Id') ?: (string) Str::uuid(),
            'timestamp' => now()->toIso8601ZuluString(),
        ];
    }
}
