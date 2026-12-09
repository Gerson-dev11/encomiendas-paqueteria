<?php

declare(strict_types=1);

namespace App\Shared\Support;

use Illuminate\Http\JsonResponse;

final class ApiResponse
{
    public static function ok(mixed $data = null, string $message = 'OK', int $status = 200): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    public static function created(mixed $data = null, string $message = 'Created'): JsonResponse
    {
        return self::ok($data, $message, 201);
    }

    public static function error(
        string $message,
        int $status = 400,
        string $errorCode = 'ERROR',
        mixed $errors = null,
    ): JsonResponse {
        $payload = [
            'status' => 'error',
            'code' => $errorCode,
            'message' => $message,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }
}
