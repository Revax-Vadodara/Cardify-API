<?php

namespace App\Helpers;

use Illuminate\Http\JsonResponse;

class ResponseHandler
{
    private static function buildResponse(bool $success, string $message, $payload, int $statusCode, array $meta = []): JsonResponse
    {
        $body = [
            'success' => $success,
            'message' => $message,
        ];

        if ($success) {
            $body['data'] = $payload;
        } else {
            $body['errors'] = $payload;
        }

        if (!empty($meta)) {
            $body['meta'] = $meta;
        }

        return new JsonResponse($body, $statusCode);
    }

    public static function success($message, $data = [], $statusCode = 200, array $meta = []): JsonResponse
    {
        return self::buildResponse(true, $message, $data, $statusCode, $meta);
    }

    public static function error($message, $errors = [], $statusCode = 400, array $meta = []): JsonResponse
    {
        return self::buildResponse(false, $message, $errors, $statusCode, $meta);
    }

    public static function validationError($errors): JsonResponse
    {
        return self::error('Validation Error', $errors, 422);
    }

    public static function unauthorized($message = "Unauthorized"): JsonResponse
    {
        return self::error($message, [], 401);
    }

    public static function forbidden($message = "Forbidden"): JsonResponse
    {
        return self::error($message, [], 403);
    }

    public static function notFound($message = "Resource not found"): JsonResponse
    {
        return self::error($message, [], 404);
    }

    public static function serverError($message = "Something went wrong", $errors = []): JsonResponse
    {
        return self::error($message, $errors, 500);
    }
}
